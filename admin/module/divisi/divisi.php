<?php
/**
 * admin/module/divisi/divisi.php — daftar divisi dan jam kerjanya.
 */

wajib_masuk(['Admin']);

$daftar = qall(
    'SELECT d.*, (SELECT COUNT(*) FROM karyawan k WHERE k.divisi = d.nama_divisi) AS jml
       FROM divisi d ORDER BY d.nama_divisi'
);

$judul = 'Jam Kerja';
$balik = '?module=home';
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-isi">
    <div class="jam-kerja-toolbar">
      <span class="kecil redup"><?= count($daftar) ?> divisi</span>
      <a class="btn btn--kecil btn--utama" href="?module=tambah_divisi">
        <?= ikon('tambah') ?> Tambah
      </a>
    </div>
  </div>
</div>

<?php if (!$daftar): ?>
  <div class="panel"><div class="kosong">
    <h3>Belum ada divisi</h3>
    <p>Divisi menentukan jam kerja, titik lokasi absen, dan tarif denda.
       Karyawan tidak bisa absen sebelum divisinya diatur.</p>
    <a class="btn btn--utama" href="?module=tambah_divisi"><?= ikon('tambah') ?> Buat divisi pertama</a>
  </div></div>
<?php else: ?>
  <div class="jam-kerja-grid">
    <?php foreach ($daftar as $d): ?>
      <a class="jam-kerja-card" href="?module=detail_divisi&id=<?= (int) $d['id'] ?>">
        <div class="jam-kerja-card__kepala">
          <span class="jam-kerja-card__ikon"><?= ikon('kartu') ?></span>
          <span class="jam-kerja-card__nama"><?= e($d['nama_divisi']) ?></span>
          <span class="jam-kerja-card__jumlah"><?= (int) $d['jml'] ?> karyawan</span>
          <?= ikon('maju', 'jam-kerja-card__maju') ?>
        </div>
        <div class="jam-kerja-card__waktu">
          <span><small>Masuk</small><b><?= e(jam($d['waktu_masuk'])) ?></b></span>
          <span><small>Pulang</small><b><?= e(jam($d['waktu_keluar'])) ?></b></span>
        </div>
        <?php if ($d['keterangan']): ?>
          <div class="jam-kerja-card__catatan"><?= e($d['keterangan']) ?></div>
        <?php endif; ?>
      </a>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
