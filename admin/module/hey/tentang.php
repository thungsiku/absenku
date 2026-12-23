<?php
/**
 * Tentang aplikasi — versi, info peran, dan tautan legal.
 */

wajib_masuk(['Admin', 'Staff', 'Karyawan']);

global $app, $apsname, $versi, $licensed, $website;
$judul = 'Tentang aplikasi';
$balik = '?module=pusat_bantuan';
require __DIR__ . '/../../../layout/kepala.php';
?>

<section class="info-hero info-hero--hijau">
  <img src="<?= url('favicon.png') ?>" alt="" width="68" height="68" class="tentang-logo">
  <h2><?= e($apsname) ?></h2>
  <p>Versi <?= e($versi) ?> · Aplikasi Absensi & Manajemen Karyawan</p>
</section>

<div class="panel">
  <div class="panel-kepala"><h3>Informasi sistem</h3></div>
  <div class="panel-isi">
    <div class="data">
      <div><span class="kunci">Nama aplikasi</span><span class="nilai"><?= e($apsname) ?></span></div>
      <div><span class="kunci">Versi</span><span class="nilai"><?= e($versi) ?></span></div>
      <?php if (!empty($licensed)): ?>
        <div><span class="kunci">Lisensi</span><span class="nilai"><?= e($licensed) ?></span></div>
      <?php endif; ?>
      <div><span class="kunci">Peran Anda</span><span class="nilai"><?= e(peran()) ?></span></div>
      <div><span class="kunci">Level login sistem</span><span class="nilai">Admin, Staff, Karyawan</span></div>
      <div><span class="kunci">Zona waktu</span><span class="nilai"><?= e(TZ) ?></span></div>
      <?php if (!empty($website)): ?>
        <div><span class="kunci">Situs web</span><span class="nilai"><?= e($website) ?></span></div>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="panel">
  <div class="panel-kepala"><h3>Dokumen & bantuan</h3></div>
  <div class="panel-isi panel-isi--rapat">
    <div class="menu-list">
      <a class="menu-row" href="?module=pusat_bantuan">
        <span class="menu-ico ico--hijau"><?= ikon('bantuan') ?></span>
        <span class="menu-teks"><b>Pusat bantuan & FAQ</b><small>Jawaban untuk pertanyaan yang sering diajukan</small></span>
        <?= ikon('maju', 'ikon menu-chev') ?>
      </a>
      <a class="menu-row" href="?module=kebijakan_privasi">
        <span class="menu-ico ico--biru"><?= ikon('perisai') ?></span>
        <span class="menu-teks"><b>Kebijakan privasi</b><small>Privasi & keamanan data pengguna</small></span>
        <?= ikon('maju', 'ikon menu-chev') ?>
      </a>
      <a class="menu-row" href="?module=syarat_ketentuan">
        <span class="menu-ico ico--ungu"><?= ikon('dokumen') ?></span>
        <span class="menu-teks"><b>Syarat & ketentuan</b><small>Ketentuan pemakaian aplikasi</small></span>
        <?= ikon('maju', 'ikon menu-chev') ?>
      </a>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
