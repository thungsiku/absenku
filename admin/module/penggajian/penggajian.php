<?php
/**
 * admin/module/penggajian/penggajian.php — daftar gaji satu periode.
 *
 * Di sinilah "Simpan Rekap Gaji" berada. Untuk tiap karyawan halaman ini
 * menunjukkan tiga tahap berurutan, sehingga terlihat apa yang kurang:
 *
 *   1. Rekap absensi   → dibuat di menu Absensi
 *   2. Master gaji     → upah harian dan uang makan
 *   3. Gaji dihitung   → tombol di halaman ini
 *
 * Versi lama hanya menampilkan tabel nominal tanpa memberi tahu mengapa
 * seseorang bernilai nol, sehingga urutannya harus dihafal.
 */

wajib_masuk(['Admin']);

$periode = periode_sah(ambil('periode') ?: null);
$sorot   = ambil('sorot');

$daftar = qall(
    "SELECT k.nip, k.nama, k.divisi,
            r.id      AS id_rekap,
            r.hadir, r.mangkir, r.total_on_day, r.overday,
            m.id      AS id_master, m.gapok,
            g.id      AS id_gaji, g.take_home, g.sub_penerimaan, g.sub_potongan
       FROM karyawan k
       LEFT JOIN user        u ON u.username     = k.username
       LEFT JOIN absen_rekap r ON r.id_karyawan  = k.nip AND r.periode = ?
       LEFT JOIN gaji_master m ON m.id_karyawan  = k.nip
       LEFT JOIN gaji_rekap  g ON g.id_karyawan  = k.nip AND g.periode = ?
      WHERE COALESCE(u.blokir, 'N') = 'N'
      ORDER BY k.nama",
    [$periode, $periode]
);

$siap    = count(array_filter($daftar, fn($d) => $d['id_gaji']));
$total   = array_sum(array_map(fn($d) => (int) $d['take_home'], $daftar));
$kurang  = count(array_filter($daftar, fn($d) => !$d['id_master']));

$judul = 'Penggajian';
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-isi">
    <div class="baris baris--sela" style="margin-bottom:var(--s3)">
      <div>
        <div class="kecil redup">Total dibayarkan <?= e(nama_periode($periode)) ?></div>
        <div class="tebal" style="font-size:22px">Rp <?= rp($total) ?></div>
      </div>
      <?= html_pilih_periode($periode) ?>
    </div>

    <div style="height:8px;background:var(--surface-sub);border-radius:99px;overflow:hidden">
      <div style="height:100%;border-radius:99px;background:var(--hadir);
                  width:<?= count($daftar) ? round($siap / count($daftar) * 100) : 0 ?>%"></div>
    </div>
    <div class="baris baris--sela" style="margin-top:var(--s2);font-size:13px">
      <span class="tebal"><?= $siap ?> dari <?= count($daftar) ?> sudah dihitung</span>
      <?php if ($kurang): ?>
        <span style="color:var(--alpha)"><?= $kurang ?> belum punya master gaji</span>
      <?php endif; ?>
    </div>
  </div>

  <div class="panel-isi panel-isi--rapat" style="border-top:1px solid var(--line)">
    <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:1px;background:var(--line)">
      <?php
      /* [alamat, ikon, teks, buka di tab baru?, tautan unduhan?] */
      $pintasan = [
        ['?module=master_gaji', 'uang', 'Master gaji', false, false],
        ['?module=laporan_gaji&periode=' . $periode, 'daftar', 'Laporan gaji', false, false],
        ['?module=print_semua_slip_gaji&periode=' . $periode, 'cetak', 'Cetak semua slip', true, false],
        ['?module=pdf_gaji&periode=' . $periode, 'kartu', 'Surat Perintah Payroll', true, false],
        ['?module=excel_gaji&periode=' . $periode, 'excel', 'Export Payroll', false, true],
      ];
      $ganjil = count($pintasan) % 2 === 1;
      foreach ($pintasan as $i => [$href, $ik, $teks, $tab_baru, $unduhan]):
        /* Jumlahnya ganjil, jadi yang terakhir melebar dua kolom supaya tidak
           menyisakan satu kotak kosong di baris bawah. */
        $lebar = $ganjil && $i === count($pintasan) - 1;
      ?>
        <a class="baris" href="<?= e($href) ?>"
           <?= $tab_baru ? 'target="_blank" rel="noopener"' : '' ?>
           <?= $unduhan ? 'data-unduh' : '' ?>
           style="background:var(--surface);padding:var(--s3) var(--s4);
                  color:inherit;text-decoration:none;font-size:13px
                  <?= $lebar ? ';grid-column:1/-1' : '' ?>">
          <?= ikon($ik) ?><span style="flex:1"><?= e($teks) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="panel">
  <div class="panel-isi">
    <input type="text" data-cari="#daftar-gaji" placeholder="Cari nama atau divisi"
           aria-label="Cari karyawan">
  </div>
</div>

<div id="daftar-gaji">
<div class="panel hanya-desktop">
  <div class="tabel-gulir">
    <table class="tabel-admin">
      <thead><tr><th>#</th><th>Karyawan</th><th>Rekap absensi</th><th class="angka">Upah / hari</th><th class="angka">Penerimaan</th><th class="angka">Potongan</th><th class="angka">Bawa pulang</th><th></th></tr></thead>
      <tbody>
      <?php $no = 0; foreach ($daftar as $d):
        $pr = (bool) $d['id_rekap']; $pm = (bool) $d['id_master']; $pg = (bool) $d['id_gaji'];
        $sor = $sorot !== '' && $sorot === $d['nip'];
      ?>
        <tr<?= $sor ? ' class="baris-sorot"' : '' ?>>
          <td class="redup"><?= ++$no ?></td>
          <td><b><?= e($d['nama']) ?></b><div class="mini redup"><?= e($d['nip']) ?> · <?= e($d['divisi']) ?></div></td>
          <td><?= $pr ? '<span class="nilai-hijau">' . (int) $d['hadir'] . ' hadir' . ((int) $d['mangkir'] ? '</span>, <span class="nilai-merah">' . (int) $d['mangkir'] . ' alpha' : '') . '</span>' : '<span class="nilai-merah">belum dibuat</span>' ?></td>
          <td class="angka"><?= $pm ? 'Rp ' . rp($d['gapok']) : '<span class="nilai-merah">belum ada</span>' ?></td>
          <td class="angka"><?= $pg ? 'Rp ' . rp($d['sub_penerimaan']) : '–' ?></td>
          <td class="angka"><?= $pg ? 'Rp ' . rp($d['sub_potongan']) : '–' ?></td>
          <td class="angka"><b><?= $pg ? 'Rp ' . rp($d['take_home']) : '–' ?></b></td>
          <td class="angka aksi-sel">
            <?php if (!$pr): ?>
              <a class="btn btn--kecil btn--utama" href="?module=detail_absen&id=<?= e($d['nip']) ?>&periode=<?= e($periode) ?>"><?= ikon('tambah') ?> Buat rekap</a>
            <?php elseif (!$pm): ?>
              <a class="btn btn--kecil btn--utama" href="?module=tambah_master_gaji&nip=<?= e($d['nip']) ?>">Master gaji</a>
            <?php else: ?>
              <form method="post" action="?module=isi_payroll" style="display:inline">
                <?= csrf_field() ?>
                <input type="hidden" name="nip" value="<?= e($d['nip']) ?>">
                <input type="hidden" name="periode" value="<?= e($periode) ?>">
                <button class="btn btn--kecil <?= $pg ? 'btn--garis' : 'btn--utama' ?>"
                  <?= $pg ? 'data-tanya="Hitung ulang gaji ' . e($d['nama']) . '? Nilai yang tersimpan akan ditimpa."' : '' ?>><?= $pg ? 'Hitung ulang' : 'Hitung gaji' ?></button>
              </form>
              <?php if ($pg): ?><a class="btn btn--kecil btn--garis" href="?module=detail_payroll&id=<?= e($d['nip']) ?>&periode=<?= e($periode) ?>">Slip</a><?php endif; ?>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php foreach ($daftar as $d):
  $punya_rekap  = (bool) $d['id_rekap'];
  $punya_master = (bool) $d['id_master'];
  $punya_gaji   = (bool) $d['id_gaji'];
  $disorot      = $sorot !== '' && $sorot === $d['nip'];
?>
  <div class="panel hanya-hp"<?= $disorot ? ' style="border-color:var(--brass)"' : '' ?>>
    <div class="panel-isi">
      <div class="baris baris--sela" style="margin-bottom:var(--s3)">
        <div style="min-width:0">
          <div class="tebal" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
            <?= e($d['nama']) ?>
          </div>
          <div class="mini redup"><?= e($d['nip']) ?> · <?= e($d['divisi']) ?></div>
        </div>
        <?php if ($punya_gaji): ?>
          <div style="text-align:right">
            <div class="tebal">Rp <?= rp($d['take_home']) ?></div>
            <div class="mini redup">bawa pulang</div>
          </div>
        <?php endif; ?>
      </div>

      <!-- Tiga tahap, supaya terlihat apa yang belum -->
      <div class="data" style="font-size:13px">
        <div>
          <span class="kunci">1. Rekap absensi</span>
          <?php if ($punya_rekap): ?>
            <span class="nilai" style="color:var(--hadir)">
              <?= (int) $d['hadir'] ?> hadir<?= (int) $d['mangkir'] ? ', ' . (int) $d['mangkir'] . ' alpha' : '' ?>
            </span>
          <?php else: ?>
            <span class="nilai" style="color:var(--alpha)">belum dibuat</span>
          <?php endif; ?>
        </div>
        <div>
          <span class="kunci">2. Master gaji</span>
          <?php if ($punya_master): ?>
            <span class="nilai">Rp <?= rp($d['gapok']) ?> / hari</span>
          <?php else: ?>
            <span class="nilai" style="color:var(--alpha)">belum ada</span>
          <?php endif; ?>
        </div>
        <div>
          <span class="kunci">3. Gaji</span>
          <span class="nilai" style="color:var(--<?= $punya_gaji ? 'hadir' : 'ink-2' ?>)">
            <?= $punya_gaji ? 'sudah dihitung' : 'belum dihitung' ?>
          </span>
        </div>
      </div>

      <div class="aksi-baris" style="margin-top:var(--s4)">
        <?php if (!$punya_rekap): ?>
          <a class="btn btn--utama btn--lebar"
             href="?module=detail_absen&id=<?= e($d['nip']) ?>&periode=<?= e($periode) ?>">
            <?= ikon('tambah') ?> Buat rekap absensi
          </a>

        <?php elseif (!$punya_master): ?>
          <a class="btn btn--utama btn--lebar" href="?module=tambah_master_gaji&nip=<?= e($d['nip']) ?>">
            <?= ikon('tambah') ?> Buat master gaji
          </a>

        <?php else: ?>
          <form method="post" action="?module=isi_payroll" style="flex:1">
            <?= csrf_field() ?>
            <input type="hidden" name="nip"     value="<?= e($d['nip']) ?>">
            <input type="hidden" name="periode" value="<?= e($periode) ?>">
            <button class="btn <?= $punya_gaji ? 'btn--garis' : 'btn--kuningan' ?> btn--lebar"
                    <?= $punya_gaji ? 'data-tanya="Hitung ulang gaji ' . e($d['nama']) . '? Nilai yang tersimpan akan ditimpa."' : '' ?>>
              <?= ikon('centang') ?>
              <?= $punya_gaji ? 'Hitung ulang' : 'Simpan rekap gaji' ?>
            </button>
          </form>

          <?php if ($punya_gaji): ?>
            <a class="btn btn--garis"
               href="?module=detail_payroll&id=<?= e($d['nip']) ?>&periode=<?= e($periode) ?>">
              <?= ikon('mata') ?> Slip
            </a>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?php endforeach; ?>

  <div data-hasil-kosong class="panel sembunyi"><div class="kosong">
    <h3>Tidak ada yang cocok</h3><p>Coba kata kunci lain.</p>
  </div></div>
</div>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
