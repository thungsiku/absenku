<?php
/**
 * admin/module/absen/absen.php — daftar karyawan beserta status hari ini.
 *
 * Versi lama menampilkan kolom `status` dari tabel karyawan (yang isinya
 * status kepegawaian, bukan absensi) dan melabelinya "Belum Absen" untuk
 * semua orang. Sekarang status diambil dari absen_log hari berjalan.
 *
 * Filter nama diganti pencarian di sisi klien: 40 karyawan tidak butuh
 * muat ulang halaman hanya untuk menyaring daftar.
 */

wajib_masuk(['Admin', 'Staff']);

$periode = periode_sah(ambil('periode') ?: null);
$hari    = date('Y-m-d');

$daftar = qall(
    "SELECT k.nip, k.nama, k.divisi, k.foto,
            a.absen_masuk, a.absen_keluar, a.keterangan, a.terlambat
       FROM karyawan k
       LEFT JOIN user u ON u.username = k.username
       LEFT JOIN absen_log a ON a.id_karyawan = k.nip AND a.tanggal = ?
      WHERE COALESCE(u.blokir, 'N') = 'N'
      ORDER BY k.nama",
    [$hari]
);

$menunggu_onday = (int) qval(
    "SELECT COUNT(*) FROM onday_temp WHERE periode = ? AND status = 'Pending'",
    [$periode], 0
);

$judul = 'Absensi';
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-isi">
    <div class="baris baris--sela" style="margin-bottom:var(--s3)">
      <div>
        <div class="tebal"><?= e(nama_periode($periode)) ?></div>
        <div class="kecil redup"><?= e(tgl($hari)) ?></div>
      </div>
      <?= html_pilih_periode($periode) ?>
    </div>

    <?php if ($menunggu_onday): ?>
      <a class="pesan pesan--awas" style="text-decoration:none"
         href="?module=permohonan_onday&periode=<?= e($periode) ?>">
        <?= ikon('info') ?>
        <span><?= $menunggu_onday ?> pengajuan on day menunggu keputusan.</span>
      </a>
    <?php endif; ?>

    <input type="text" data-cari="#daftar-absen" placeholder="Cari nama atau divisi"
           aria-label="Cari karyawan">
  </div>

  <!-- Pintasan yang sebelumnya hanya ada di laci menu, sehingga terasa hilang -->
  <div class="panel-isi panel-isi--rapat" style="border-top:1px solid var(--line)">
    <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:1px;background:var(--line)">
      <?php foreach ([
        ['?module=rekapitulasi_absen', 'daftar', 'Rekapitulasi'],
        ['?module=permohonan_onday&periode=' . $periode, 'kalender', 'Pengajuan on day'],
        ['?module=libur_nasional&periode=' . $periode, 'jam', 'Libur Nasional'],
        ['?module=cuti', 'pesawat', 'Sakit, izin, cuti'],
      ] as [$href, $ik, $teks]): ?>
        <a class="baris" href="<?= e($href) ?>"
           style="background:var(--surface);padding:var(--s3) var(--s4);
                  color:inherit;text-decoration:none;font-size:13px">
          <?= ikon($ik) ?><span style="flex:1"><?= e($teks) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="panel" id="daftar-absen">
  <!-- Desktop: tabel -->
  <div class="tabel-gulir hanya-desktop">
    <table class="tabel-admin">
      <thead><tr><th>#</th><th>Karyawan</th><th>Divisi</th><th>Masuk</th><th>Pulang</th><th class="angka">Telat</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php $no = 0; foreach ($daftar as $o):
        $ket = $o['keterangan'] ?? '';
        if ($ket === '' && !$o['absen_masuk']) $ket = 'Belum absen';
        $kelas = $o['absen_masuk'] || $ket !== 'Belum absen' ? kelas_status($ket) : 'alpha';
        $tautan = '?module=detail_absen&id=' . urlencode($o['nip']) . '&periode=' . urlencode($periode);
      ?>
        <tr data-href="<?= e($tautan) ?>">
          <td class="redup"><?= ++$no ?></td>
          <td><span class="sel-orang"><img src="<?= url('dist/img/' . rawurlencode($o['foto'] ?: 'default_foto.png')) ?>" alt="" width="32" height="32" loading="lazy" onerror="this.style.visibility='hidden'"><a href="<?= e($tautan) ?>"><?= e($o['nama']) ?></a></span></td>
          <td class="redup"><?= e($o['divisi']) ?></td>
          <td><?= e(jam($o['absen_masuk'])) ?></td>
          <td><?= e(jam($o['absen_keluar'])) ?></td>
          <td class="angka<?= (int) $o['terlambat'] > 0 ? ' nilai-merah' : '' ?>"><?= (int) $o['terlambat'] > 0 ? (int) $o['terlambat'] . ' m' : '–' ?></td>
          <td><span class="status status--<?= e($kelas) ?>"><?= e($ket) ?></span></td>
          <td class="angka"><a class="btn btn--kecil btn--garis" href="<?= e($tautan) ?>">Detail</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="panel-isi panel-isi--rapat hanya-hp">
    <?php foreach ($daftar as $o):
      $ket = $o['keterangan'] ?? '';
      if ($ket === '' && !$o['absen_masuk']) $ket = 'Belum absen';
      $kelas = $o['absen_masuk'] || $ket !== 'Belum absen' ? kelas_status($ket) : 'alpha';
    ?>
      <a class="baris" href="?module=detail_absen&id=<?= e($o['nip']) ?>&periode=<?= e($periode) ?>"
         style="padding:var(--s3) var(--s4);border-bottom:1px solid var(--line);
                color:inherit;text-decoration:none">
        <span style="flex:1;min-width:0">
          <span class="tebal" style="display:block;overflow:hidden;
                text-overflow:ellipsis;white-space:nowrap"><?= e($o['nama']) ?></span>
          <span class="mini redup"><?= e($o['divisi']) ?></span>
        </span>

        <span style="text-align:right">
          <span class="status status--<?= e($kelas) ?>"><?= e($ket) ?></span>
          <?php if ($o['absen_masuk']): ?>
            <span class="mini redup" style="display:block;margin-top:2px">
              <?= e(jam($o['absen_masuk'])) ?> – <?= e(jam($o['absen_keluar'])) ?>
              <?php if ((int) $o['terlambat'] > 0): ?>
                <span style="color:var(--alpha)">· telat <?= (int) $o['terlambat'] ?>m</span>
              <?php endif; ?>
            </span>
          <?php endif; ?>
        </span>
      </a>
    <?php endforeach; ?>

    <div data-hasil-kosong class="kosong sembunyi">
      <h3>Tidak ada yang cocok</h3>
      <p>Coba kata kunci lain.</p>
    </div>
  </div>

  <div class="panel-kaki"><?= count($daftar) ?> karyawan aktif.</div>
</div>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
