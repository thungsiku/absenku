<?php
/**
 * karyawan/module/absen/ajukan_spesial.php
 *
 * Off day  → kalender: pilih SATU tanggal (mis. Jumat 4) → semua hari yang
 *            sama (semua Jumat) di periode langsung Offday, tanpa approve.
 *            Jumlah 4 atau 5 tergantung berapa banyak hari itu di bulan tsb.
 * On day   → pilih dari daftar Off day → butuh approve admin.
 */

wajib_masuk(['Karyawan']);

$nip     = nip();
$jenis   = ambil('key') === 'on' ? 'Onday' : 'Offday';
$periode = periode_sah(ambil('periode') ?: null);

$nama_hari = [
    0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu',
    4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu',
];

/** Semua tanggal di periode (MM-YYYY) dengan hari yang sama dengan $contoh (Y-m-d). */
function semua_hari_sama(string $periode, string $contoh, bool $hanya_mendatang = true): array
{
    $w = (int) date('w', strtotime($contoh));
    [$bln, $thn] = explode('-', $periode);
    $akhir = (int) cal_days_in_month(CAL_GREGORIAN, (int) $bln, (int) $thn);
    $hari_ini = date('Y-m-d');
    $out = [];
    for ($d = 1; $d <= $akhir; $d++) {
        $tgl = sprintf('%s-%s-%02d', $thn, $bln, $d);
        if ((int) date('w', strtotime($tgl)) !== $w) continue;
        if ($hanya_mendatang && $tgl < $hari_ini) continue;
        $out[] = $tgl;
    }
    return $out;
}

// ---------------------------------------------------------------------------
// POST
// ---------------------------------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();
    $jenis   = kirim('jenis') === 'Onday' ? 'Onday' : 'Offday';
    $periode = periode_sah(kirim('periode'));

    $terpakai = (int) qval(
        "SELECT COUNT(*) FROM absen_log
          WHERE id_karyawan = ? AND periode = ? AND keterangan IN ('Onday','Offday')",
        [$nip, $periode], 0
    );
    $tertunda = (int) qval(
        "SELECT COUNT(*) FROM onday_temp
          WHERE id_karyawan = ? AND periode = ? AND status = 'Pending'",
        [$nip, $periode], 0
    );
    $sisa = max(0, MAKS_ONDAY - $terpakai - $tertunda);

    // ===== OFFDAY: pilih 1 tanggal di kalender → semua hari sama =====
    if ($jenis === 'Offday') {
        // Satu bulan = satu paket off day saja (satu jenis hari).
        $sudah_paket = (int) qval(
            "SELECT COUNT(*) FROM absen_log
              WHERE id_karyawan = ? AND periode = ? AND keterangan IN ('Offday','Onday')",
            [$nip, $periode], 0
        );
        if ($sudah_paket > 0) {
            kabar(
                'Off day bulan ' . nama_periode($periode) . ' sudah dipilih. '
                . 'Tidak bisa menambah hari lain. Pilih lagi di bulan berikutnya.',
                'gagal'
            );
            pergi('?module=ajukan_spesial&key=off&periode=' . urlencode($periode));
        }

        $tanggal = kirim('tanggal');

        if (!strtotime($tanggal)) {
            kabar('Pilih tanggal di kalender.', 'gagal');
            pergi('?module=ajukan_spesial&key=off&periode=' . urlencode($periode));
        }
        if (date('m-Y', strtotime($tanggal)) !== $periode) {
            kabar('Tanggal harus di dalam periode ' . nama_periode($periode) . '.', 'gagal');
            pergi('?module=ajukan_spesial&key=off&periode=' . urlencode($periode));
        }

        $hari_nama = $nama_hari[(int) date('w', strtotime($tanggal))];
        // Semua tanggal hari yang sama di periode (termasuk yang sudah lewat,
        // supaya "semua Jumat bulan ini" lengkap; yang sudah absen dilewati)
        $semua = semua_hari_sama($periode, $tanggal, false);

        $akan = [];
        foreach ($semua as $tgl) {
            $log = q1(
                'SELECT absen_masuk, keterangan FROM absen_log
                  WHERE id_karyawan = ? AND tanggal = ? LIMIT 1',
                [$nip, $tgl]
            );
            if ($log && $log['absen_masuk'] !== '') continue;
            if ($log && in_array($log['keterangan'], ['Offday', 'Onday', 'Cuti', 'Izin', 'Sakit', 'LN'], true)) {
                continue;
            }
            $akan[] = $tgl;
        }

        if (!$akan) {
            kabar('Semua ' . $hari_nama . ' di ' . nama_periode($periode) . ' sudah tercatat.', 'awas');
            pergi('?module=ajukan_spesial&key=off&periode=' . urlencode($periode));
        }

        // Jatah = jumlah hari itu di kalender bulan ini (bisa 4 atau 5).
        // Tidak dibatasi angka tetap MAKS_ONDAY.

        $ok = 0;
        foreach ($akan as $tgl) {
            $log = q1('SELECT id FROM absen_log WHERE id_karyawan = ? AND tanggal = ? LIMIT 1', [$nip, $tgl]);
            if ($log) {
                qubah("UPDATE absen_log SET keterangan = 'Offday' WHERE id = ?", [(int) $log['id']]);
            } else {
                qubah(
                    "INSERT INTO absen_log
                       (id_karyawan, periode, tanggal, absen_masuk, absen_keluar, terlambat,
                        pulang_cepat, lembur, keterangan, lembur_libur, foto_masuk, foto_keluar,
                        lokasi_masuk, lokasi_keluar, nominal_terlambat, nominal_cepat, nominal_lembur)
                     VALUES (?,?,?, '','','0','0','0', 'Offday', '0','','','','', '0','0','0')",
                    [$nip, $periode, $tgl]
                );
            }
            $ok++;
        }

        catat_jejak('offday_pilih', $nip, $ok . ' hari ' . $hari_nama . ' periode=' . $periode);
        // Off day aktif otomatis — tidak ada WA ke pimpinan maupun karyawan.
        kabar(
            'Off day aktif: ' . $ok . ' hari ' . $hari_nama
            . ' di ' . nama_periode($periode) . ' (semua ' . $hari_nama . ').',
            'sukses'
        );
        pergi('?module=ajukan_spesial&key=off&periode=' . urlencode($periode));
    }

    // ===== ONDAY =====
    if ($jenis === 'Onday') {
        $tanggal = kirim('tanggal');
        $galat = '';

        if (!strtotime($tanggal) || date('m-Y', strtotime($tanggal)) !== $periode) {
            $galat = 'Tanggal tidak sah.';
        } elseif ($tanggal < date('Y-m-d')) {
            $galat = 'Hanya untuk hari ini atau mendatang.';
        }

        $log = q1('SELECT * FROM absen_log WHERE id_karyawan = ? AND tanggal = ? LIMIT 1', [$nip, $tanggal]);
        if (!$galat && (!$log || $log['keterangan'] !== 'Offday')) {
            $galat = 'On day hanya di hari yang sudah Off day.';
        }
        if (!$galat && q1(
            "SELECT id FROM onday_temp WHERE id_karyawan = ? AND tanggal = ? AND status = 'Pending'",
            [$nip, $tanggal]
        )) {
            $galat = 'Pengajuan on day tanggal itu sudah menunggu.';
        }

        if ($galat) {
            kabar($galat, 'gagal');
        } else {
            qubah(
                "INSERT INTO onday_temp (id_karyawan, tanggal, periode, status, modif)
                 VALUES (?, ?, ?, 'Pending', 'Onday')",
                [$nip, $tanggal, $periode]
            );
            $id_ajuan = id_terakhir();
            catat_jejak('onday_ajukan', $nip, 'tanggal=' . $tanggal . ' periode=' . $periode);
            $nama = (string) (q1('SELECT nama FROM karyawan WHERE nip = ?', [$nip])['nama'] ?? $nip);
            wa_kirim_ajuan('O', $id_ajuan);   // WA ke pimpinan + tanda terima ke karyawan
            kabar('Pengajuan on day ' . tgl($tanggal, 'sedang') . ' terkirim. Menunggu persetujuan pimpinan.', 'sukses');
        }
        pergi('?module=ajukan_spesial&key=on&periode=' . urlencode($periode));
    }
}

// ---------------------------------------------------------------------------
// Tampilan
// ---------------------------------------------------------------------------

$terpakai_off = (int) qval(
    "SELECT COUNT(*) FROM absen_log WHERE id_karyawan = ? AND periode = ? AND keterangan = 'Offday'",
    [$nip, $periode], 0
);
$terpakai_on = (int) qval(
    "SELECT COUNT(*) FROM absen_log WHERE id_karyawan = ? AND periode = ? AND keterangan = 'Onday'",
    [$nip, $periode], 0
);
$tertunda = (int) qval(
    "SELECT COUNT(*) FROM onday_temp WHERE id_karyawan = ? AND periode = ? AND status = 'Pending'",
    [$nip, $periode], 0
);

[$bln, $thn] = explode('-', $periode);
$min_tgl = sprintf('%s-%s-01', $thn, $bln);
$max_tgl = sprintf('%s-%s-%02d', $thn, $bln, cal_days_in_month(CAL_GREGORIAN, (int) $bln, (int) $thn));

$riwayat_off = qall(
    "SELECT tanggal, keterangan FROM absen_log
      WHERE id_karyawan = ? AND periode = ? AND keterangan = 'Offday'
      ORDER BY tanggal",
    [$nip, $periode]
);
$riwayat_on = qall(
    "SELECT tanggal, keterangan FROM absen_log
      WHERE id_karyawan = ? AND periode = ? AND keterangan = 'Onday'
      ORDER BY tanggal",
    [$nip, $periode]
);
$pending = qall(
    "SELECT * FROM onday_temp WHERE id_karyawan = ? AND periode = ? ORDER BY tanggal DESC",
    [$nip, $periode]
);

$offday_tersedia = [];
if ($jenis === 'Onday') {
    $offday_tersedia = qall(
        "SELECT a.tanggal FROM absen_log a
          WHERE a.id_karyawan = ? AND a.periode = ? AND a.keterangan = 'Offday'
            AND a.tanggal >= ?
            AND NOT EXISTS (
                SELECT 1 FROM onday_temp o
                 WHERE o.id_karyawan = a.id_karyawan AND o.tanggal = a.tanggal AND o.status = 'Pending'
            )
          ORDER BY a.tanggal",
        [$nip, $periode, date('Y-m-d')]
    );
}

$judul = $jenis === 'Onday' ? 'On day' : 'Off day';
$balik = '?module=home';
require __DIR__ . '/../../../layout/kepala.php';
?>

<?php if ($jenis === 'Offday'): ?>
  <!-- ===================== HALAMAN OFF DAY SAJA ===================== -->

  <div class="panel">
    <div class="panel-isi">
      <p class="kecil redup" style="margin:0">
        Pilih <strong>satu tanggal</strong> di kalender. Semua hari yang sama di bulan itu
        langsung jadi Off day (4 atau 5 hari, tergantung kalender).
        Satu bulan hanya boleh satu paket. Tanpa menunggu admin.
      </p>
    </div>
  </div>

  <div class="deret-stat" style="grid-template-columns:1fr 1fr">
    <div class="stat"><div class="stat-label">Off day bulan ini</div>
      <div class="stat-nilai"><?= $terpakai_off ?></div></div>
    <div class="stat">
      <div class="stat-label">Periode</div>
      <div class="stat-nilai" style="font-size:14px"><?= e(nama_periode($periode)) ?></div>
    </div>
  </div>

  <?php if ($terpakai_off + $terpakai_on > 0): ?>
    <div class="pesan pesan--awas">
      <?= ikon('info') ?>
      <span>
        Off day <strong><?= e(nama_periode($periode)) ?></strong> sudah dipilih
        (<?= $terpakai_off ?> off<?php if ($terpakai_on): ?>, <?= $terpakai_on ?> sudah on day<?php endif; ?>).
        Tidak bisa menambah hari lain. Pilih lagi di bulan berikutnya.
      </span>
    </div>
  <?php else: ?>
    <form method="post" id="form-offday">
      <?= csrf_field() ?>
      <input type="hidden" name="jenis" value="Offday">
      <input type="hidden" name="periode" value="<?= e($periode) ?>">

      <div class="panel">
        <div class="panel-kepala"><h3>Kalender — pilih satu tanggal</h3></div>
        <div class="panel-isi">
          <label class="label" for="tanggal">Tanggal</label>
          <input type="date" id="tanggal" name="tanggal" required
                 min="<?= e($min_tgl) ?>" max="<?= e($max_tgl) ?>">
          <p class="kecil redup" id="pratinjau" style="margin-top:var(--s3)">
            Semua hari yang sama di bulan ini akan ditandai Off day.
          </p>
        </div>
      </div>

      <button type="submit" class="btn btn--utama btn--lebar" id="btn-simpan" disabled>
        <?= ikon('centang') ?> Simpan off day
      </button>
    </form>

    <script>
    (function () {
      var input = document.getElementById('tanggal');
      var teks  = document.getElementById('pratinjau');
      var btn   = document.getElementById('btn-simpan');
      var form  = document.getElementById('form-offday');
      var hari  = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];

      function hitung() {
        if (!input.value) {
          teks.textContent = 'Semua hari yang sama di bulan ini akan ditandai Off day.';
          btn.disabled = true;
          return;
        }
        var d = new Date(input.value + 'T12:00:00');
        var nama = hari[d.getDay()];
        var y = d.getFullYear(), m = d.getMonth();
        var akhir = new Date(y, m + 1, 0).getDate();
        var n = 0, daftar = [];
        for (var i = 1; i <= akhir; i++) {
          var t = new Date(y, m, i, 12);
          if (t.getDay() === d.getDay()) {
            n++;
            daftar.push(('0' + i).slice(-2));
          }
        }
        teks.innerHTML = 'Anda memilih <strong>' + nama + '</strong>. '
          + 'Semua <strong>' + nama + '</strong> (' + n + ' hari: tgl '
          + daftar.join(', ') + ') langsung jadi Off day.';
        btn.disabled = false;
        btn.textContent = 'Simpan ' + n + ' hari ' + nama;
      }

      input.addEventListener('change', hitung);
      form.addEventListener('submit', function (e) {
        if (!input.value) { e.preventDefault(); return; }
        var d = new Date(input.value + 'T12:00:00');
        var nama = hari[d.getDay()];
        if (!confirm('Tandai SEMUA ' + nama + ' di periode ini sebagai Off day?\nSetelah disimpan tidak bisa pilih hari lain bulan ini.')) {
          e.preventDefault();
        }
      });
    })();
    </script>
  <?php endif; ?>

  <div class="panel" style="margin-top:var(--s4)">
    <div class="panel-kepala">
      <h3>Riwayat Off day — <?= e(nama_periode($periode)) ?></h3>
      <?= html_pilih_periode($periode) ?>
    </div>
    <?php if (!$riwayat_off): ?>
      <div class="kosong"><p>Belum ada off day bulan ini.</p></div>
    <?php else: ?>
      <div class="panel-isi panel-isi--rapat">
        <?php foreach ($riwayat_off as $r): ?>
          <div class="baris" style="padding:var(--s3) var(--s4);border-bottom:1px solid var(--line)">
            <span style="flex:1">
              <span class="tebal"><?= e(tgl($r['tanggal'], 'sedang')) ?></span>
              <span class="mini redup" style="display:block"><?= e($nama_hari[(int) date('w', strtotime($r['tanggal']))] ?? '') ?></span>
            </span>
            <span class="status status--libur">Offday</span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

<?php else: ?>
  <!-- ===================== HALAMAN ON DAY SAJA ===================== -->

  <div class="panel">
    <div class="panel-isi">
      <p class="kecil redup" style="margin:0">
        On day = masuk kerja di hari yang sudah Off day. Pilih tanggal off day,
        lalu tunggu persetujuan admin.
      </p>
    </div>
  </div>

  <div class="deret-stat deret-stat--tiga">
    <div class="stat"><div class="stat-label">On day disetujui</div>
      <div class="stat-nilai"><?= $terpakai_on ?></div></div>
    <div class="stat"><div class="stat-label">Menunggu</div>
      <div class="stat-nilai"><?= $tertunda ?></div></div>
    <div class="stat"><div class="stat-label">Off day tersedia</div>
      <div class="stat-nilai"><?= count($offday_tersedia) ?></div></div>
  </div>

  <?php if (!$offday_tersedia): ?>
    <div class="pesan pesan--awas">
      <?= ikon('info') ?>
      <span>
        <?php if ($terpakai_off === 0 && $terpakai_on === 0): ?>
          Belum ada off day. Tetapkan off day dulu di menu Off day.
        <?php else: ?>
          Tidak ada off day mendatang yang bisa diajukan on day
          (sudah diajukan / sudah lewat).
        <?php endif; ?>
      </span>
    </div>
    <?php if ($terpakai_off === 0 && $terpakai_on === 0): ?>
      <a class="btn btn--garis btn--lebar" href="?module=ajukan_spesial&key=off&periode=<?= e($periode) ?>">
        Ke menu Off day
      </a>
    <?php endif; ?>
  <?php else: ?>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="jenis" value="Onday">
      <input type="hidden" name="periode" value="<?= e($periode) ?>">
      <div class="panel">
        <div class="panel-kepala"><h3>Pilih tanggal off day yang ingin Anda masuk</h3></div>
        <div class="panel-isi">
          <select name="tanggal" required>
            <option value="">— pilih —</option>
            <?php foreach ($offday_tersedia as $o): ?>
              <option value="<?= e($o['tanggal']) ?>"><?= e(tgl($o['tanggal'])) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <button type="submit" class="btn btn--utama btn--lebar">Ajukan on day</button>
    </form>
  <?php endif; ?>

  <div class="panel" style="margin-top:var(--s4)">
    <div class="panel-kepala">
      <h3>Riwayat On day — <?= e(nama_periode($periode)) ?></h3>
      <?= html_pilih_periode($periode) ?>
    </div>
    <?php if (!$riwayat_on && !$pending): ?>
      <div class="kosong"><p>Belum ada pengajuan on day bulan ini.</p></div>
    <?php else: ?>
      <div class="panel-isi panel-isi--rapat">
        <?php foreach ($pending as $p):
          $kelas = ((($p['status']) === 'Setuju') ? ('hadir') : ((($p['status']) === 'Tolak') ? ('alpha') : ('tunggu')));
        ?>
          <div class="baris" style="padding:var(--s3) var(--s4);border-bottom:1px solid var(--line)">
            <span style="flex:1">
              <span class="tebal"><?= e(tgl($p['tanggal'], 'sedang')) ?></span>
              <span class="mini redup" style="display:block">Pengajuan</span>
            </span>
            <span class="status status--<?= $kelas ?>"><?= e($p['status']) ?></span>
          </div>
        <?php endforeach; ?>
        <?php foreach ($riwayat_on as $r): ?>
          <div class="baris" style="padding:var(--s3) var(--s4);border-bottom:1px solid var(--line)">
            <span style="flex:1">
              <span class="tebal"><?= e(tgl($r['tanggal'], 'sedang')) ?></span>
              <span class="mini redup" style="display:block"><?= e($nama_hari[(int) date('w', strtotime($r['tanggal']))] ?? '') ?></span>
            </span>
            <span class="status status--hadir">Onday</span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

<?php endif; ?>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
