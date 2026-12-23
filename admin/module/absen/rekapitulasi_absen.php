<?php
/**
 * admin/module/absen/rekapitulasi_absen.php — rekapitulasi absensi (mobile).
 *
 * Dua mode:
 *   - Tanpa NIP  → daftar karyawan + ringkasan periode aktif
 *   - Dengan NIP → rekap bulanan satu orang untuk tahun yang dipilih
 */

wajib_masuk(['Admin', 'Staff']);

$nip    = ambil('nip');
$tahun  = preg_match('/^\d{4}$/', ambil('tahun')) ? ambil('tahun') : date('Y');

$judul = 'Rekapitulasi';
$balik = $nip ? '?module=rekapitulasi_absen&tahun=' . urlencode($tahun) : null;

/* Pilihan karyawan untuk saringan (aktif dulu, lalu nonaktif) */
$pilihan = qall(
    "SELECT k.nip, k.nama, COALESCE(u.blokir,'N') AS blokir FROM karyawan k
       LEFT JOIN user u ON u.username = k.username
      ORDER BY COALESCE(u.blokir,'N'), k.nama"
);

/** Saringan karyawan + tahun, dipakai di kedua mode. */
$saringan = function (string $nip_pilih, string $tahun) use ($pilihan): void { ?>
  <form method="get" class="panel saring-rekap">
    <input type="hidden" name="module" value="rekapitulasi_absen">
    <div class="saring-rekap-isi">
      <label>
        <span>Karyawan</span>
        <select name="nip" required>
          <option value="">— Pilih karyawan —</option>
          <?php foreach ($pilihan as $p): ?>
            <option value="<?= e($p['nip']) ?>" <?= $p['nip'] === $nip_pilih ? 'selected' : '' ?>>
              <?= e($p['nama']) ?> (<?= e($p['nip']) ?>)<?= $p['blokir'] === 'Y' ? ' — nonaktif' : '' ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>
        <span>Tahun periode</span>
        <select name="tahun">
          <?php for ($y = (int) date('Y'); $y >= (int) date('Y') - 4; $y--): ?>
            <option value="<?= $y ?>" <?= (int) $tahun === $y ? 'selected' : '' ?>><?= $y ?></option>
          <?php endfor; ?>
        </select>
      </label>
      <button type="submit" class="btn btn--utama"><?= ikon('grafik') ?> Tampilkan laporan</button>
    </div>
  </form>
<?php };

// --- Mode detail satu karyawan: laporan rekapitulasi tahunan -----------------
if ($nip !== '') {
    $k = q1('SELECT nip, nama, divisi FROM karyawan WHERE nip = ? LIMIT 1', [$nip]);
    if (!$k) gagal(404, 'Karyawan tidak ditemukan.');

    $by_bulan = [];
    foreach (qall("SELECT * FROM absen_rekap WHERE id_karyawan = ? AND periode LIKE ? ORDER BY periode",
                  [$nip, '%-' . $tahun]) as $r) {
        if (preg_match('/^(\d{2})-(\d{4})$/', $r['periode'], $m)) $by_bulan[(int) $m[1]] = $r;
    }

    $judul = 'Rekapitulasi tahunan';
    require __DIR__ . '/../../../layout/kepala.php';

    $saringan($nip, $tahun);

    $nama_bulan = ['','Januari','Februari','Maret','April','Mei','Juni',
                   'Juli','Agustus','September','Oktober','November','Desember'];
    $kolom = [   // kunci absen_rekap => judul kolom, jenis
        'hadir' => ['Hadir', 'n'], 'sakit' => ['Sakit', 'n'], 'izin' => ['Izin', 'n'], 'cuti' => ['Cuti', 'n'],
        'mangkir' => ['Alpha', 'merah'], 'libur_nasional' => ['Libur', 'n'], 'jumlah_target' => ['Target', 'n'],
        'total_on_day' => ['On day', 'n'], 'total_off_day' => ['Off day', 'n'],
        'nominal_terlambat' => ['Telat (Rp)', 'merah'], 'nominal_pulang_cepat' => ['Plg. cepat (Rp)', 'merah'],
        'nominal_overtime' => ['Lembur (Rp)', 'biru'],
    ];
    $tot = array_fill_keys(array_keys($kolom), 0);
    ?>

    <div class="panel laporan-rekap">
      <div class="panel-kepala laporan-rekap-kepala">
        <h3><?= ikon('orang') ?> <?= e($k['nama']) ?> <span class="redup">· NIP <b><?= e($k['nip']) ?></b> · Tahun <b><?= e($tahun) ?></b></span></h3>
        <span class="status status--hadir"><?= e($k['divisi']) ?></span>
      </div>
      <div class="tabel-gulir">
        <table class="tabel-admin tabel-rekap">
          <thead>
            <tr>
              <th>Bulan</th>
              <?php foreach ($kolom as [$jud]): ?><th class="angka"><?= e($jud) ?></th><?php endforeach; ?>
            </tr>
          </thead>
          <tbody>
            <?php for ($b = 1; $b <= 12; $b++):
              $r = $by_bulan[$b] ?? null;
              $p = sprintf('%02d-%s', $b, $tahun);
            ?>
              <tr class="<?= $r ? '' : 'kosong-baris' ?>">
                <td><a href="?module=detail_absen&id=<?= urlencode($nip) ?>&periode=<?= e($p) ?>"><?= $nama_bulan[$b] ?></a></td>
                <?php foreach ($kolom as $kk => [$jud, $jenis]):
                  $v = (int) ($r[$kk] ?? 0);
                  $tot[$kk] += $v;
                  $uang = str_contains($jud, 'Rp');
                ?>
                  <td class="angka<?= $v > 0 && $jenis !== 'n' ? ' nilai-' . $jenis : '' ?>"><?= $uang ? rp($v) : $v ?></td>
                <?php endforeach; ?>
              </tr>
            <?php endfor; ?>
          </tbody>
          <tfoot>
            <tr>
              <th>Total tahunan</th>
              <?php foreach ($kolom as $kk => [$jud, $jenis]): $uang = str_contains($jud, 'Rp'); ?>
                <th class="angka<?= $tot[$kk] > 0 && $jenis !== 'n' ? ' nilai-' . $jenis : '' ?>"><?= $uang ? rp($tot[$kk]) : $tot[$kk] ?></th>
              <?php endforeach; ?>
            </tr>
          </tfoot>
        </table>
      </div>
      <div class="panel-kaki">
        <?= ikon('info') ?> Angka diambil dari rekap absensi bulanan yang sudah disimpan. Merah = alpha, telat, atau pulang cepat.
        Klik nama bulan untuk melihat rincian harian.
      </div>
    </div>

    <?php
    require __DIR__ . '/../../../layout/kaki.php';
    return;
}

// --- Form awal: pilih satu karyawan dan tahun untuk membuka laporannya -----
require __DIR__ . '/../../../layout/kepala.php';
$saringan('', $tahun);
require __DIR__ . '/../../../layout/kaki.php';
