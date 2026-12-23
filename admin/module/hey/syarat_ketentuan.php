<?php
/**
 * Syarat & Ketentuan — tersedia untuk Admin, Staff, dan Karyawan.
 */

wajib_masuk(['Admin', 'Staff', 'Karyawan']);

global $apsname, $licensed;
$judul = 'Syarat & ketentuan';
$balik = '?module=pusat_bantuan';
require __DIR__ . '/../../../layout/kepala.php';
?>

<section class="info-hero info-hero--ungu">
  <div class="info-hero-ikon"><?= ikon('dokumen') ?></div>
  <h2>Syarat & Ketentuan</h2>
  <p>Pedoman resmi penggunaan aplikasi <?= e($apsname) ?> untuk <?= e($licensed ?: 'organisasi Anda') ?>.</p>
</section>

<div class="panel">
  <div class="panel-isi doc-prose">
    <h3>1. Ketentuan Akun</h3>
    <ul>
      <li>Setiap pengguna wajib menjaga kerahasiaan username dan kata sandi masing-masing.</li>
      <li>Dilarang meminjamkan akun atau melakukan absensi atas nama karyawan lain.</li>
      <li>Segera laporkan ke Admin apabila dicurigai terjadi akses tidak sah pada akun Anda.</li>
    </ul>

    <h3>2. Kewajiban Absensi</h3>
    <ul>
      <li>Absensi wajib dilakukan secara jujur menggunakan foto wajah terbaru dan lokasi GPS aktif.</li>
      <li>Manipulasi lokasi (fake GPS), foto tidak relevan, atau upaya melewati validasi sistem merupakan pelanggaran disiplin perusahaan.</li>
      <li>Pengajuan cuti, izin, sakit, maupun on day harus dilengkapi informasi dan bukti yang benar.</li>
    </ul>

    <h3>3. Kewenangan Peran</h3>
    <ul>
      <li><b>Admin:</b> mengelola data karyawan, divisi, jam kerja, akun pengguna, penggajian, pinjaman, dan pengaturan aplikasi.</li>
      <li><b>Staff:</b> membantu pemantauan kehadiran, verifikasi target, serta pengajuan cuti/izin sesuai batas kewenangan.</li>
      <li><b>Karyawan:</b> mengakses absensi pribadi, pengajuan, slip gaji pribadi, dan pengaturan profil.</li>
    </ul>

    <h3>4. Audit Log & Kepatuhan</h3>
    <p>Seluruh aktivitas penting di dalam aplikasi (baik oleh karyawan maupun pimpinan) dapat dicatat pada Log Aktivitas untuk menjaga transparansi, akuntabilitas, dan keamanan operasional.</p>
  </div>
</div>

<div class="panel">
  <div class="panel-isi panel-isi--rapat">
    <div class="menu-list">
      <a class="menu-row" href="?module=kebijakan_privasi">
        <span class="menu-ico ico--biru"><?= ikon('perisai') ?></span>
        <span class="menu-teks"><b>Kebijakan privasi</b><small>Perlindungan data pribadi & lokasi</small></span>
        <?= ikon('maju', 'ikon menu-chev') ?>
      </a>
      <a class="menu-row" href="?module=pusat_bantuan">
        <span class="menu-ico ico--hijau"><?= ikon('bantuan') ?></span>
        <span class="menu-teks"><b>Bantuan & FAQ</b><small>Panduan cepat penggunaan aplikasi</small></span>
        <?= ikon('maju', 'ikon menu-chev') ?>
      </a>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
