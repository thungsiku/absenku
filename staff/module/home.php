<?php
/**
 * staff/module/home.php — Beranda mobile-native peran Staff.
 */

$judul = 'Beranda';
require __DIR__ . '/../../layout/kepala.php';

$periode = periode_sah(ambil('periode') ?: null);
$hari    = date('Y-m-d');

$hadir_hari_ini = (int) qval(
    "SELECT COUNT(*) FROM absen_log WHERE tanggal = ? AND absen_masuk <> ''",
    [$hari], 0
);
$total_aktif = (int) qval(
    "SELECT COUNT(*) FROM karyawan k JOIN user u ON u.username = k.username
      WHERE u.blokir = 'N' AND u.status = 'Aktif' AND u.level = 'Karyawan'", [], 0
);
$menunggu = (int) qval(
    "SELECT COUNT(*) FROM permohonan_cuti WHERE status = 'Pending'", [], 0
);
$persen = $total_aktif ? min(100, round($hadir_hari_ini / $total_aktif * 100)) : 0;
?>

<section class="admin-hero">
  <div class="kecil redup"><?= e(tgl($hari)) ?></div>
  <h2 class="admin-hero-judul">Ringkasan kehadiran</h2>
  <div class="admin-progress">
    <div class="admin-progress-bar" style="width:<?= $persen ?>%"></div>
  </div>
  <div class="baris baris--sela" style="margin-top:var(--s2);font-size:13px">
    <span class="tebal"><?= $hadir_hari_ini ?> / <?= $total_aktif ?> hadir</span>
    <span class="redup"><?= $menunggu ?> ajuan menunggu</span>
  </div>
</section>

<div class="deret-stat">
  <a class="stat" href="?module=absen&periode=<?= e($periode) ?>">
    <div class="stat-label">Hadir</div>
    <div class="stat-nilai"><?= $hadir_hari_ini ?></div>
  </a>
  <a class="stat" href="?module=lihat_permohonan_cuti">
    <div class="stat-label">Ajuan</div>
    <div class="stat-nilai<?= $menunggu ? ' stat--sorot' : '' ?>"><?= $menunggu ?></div>
  </a>
  <a class="stat" href="?module=karyawan">
    <div class="stat-label">Aktif</div>
    <div class="stat-nilai"><?= $total_aktif ?></div>
  </a>
  <a class="stat" href="?module=aktivitas">
    <div class="stat-label">Log</div>
    <div class="stat-nilai" style="font-size:15px">Lihat</div>
  </a>
</div>

<div class="panel">
  <div class="panel-kepala"><h3>Kehadiran & kinerja</h3></div>
  <div class="panel-isi panel-isi--rapat">
    <div class="menu-list">
      <a class="menu-row" href="?module=absen&periode=<?= e($periode) ?>">
        <span class="menu-ico ico--biru"><?= ikon('kalender') ?></span>
        <span class="menu-teks"><b>Absensi</b><small>Pantau kehadiran harian & bulanan</small></span>
        <?= ikon('maju', 'ikon menu-chev') ?>
      </a>
      <a class="menu-row" href="?module=cuti">
        <span class="menu-ico ico--oranye"><?= ikon('pesawat') ?></span>
        <span class="menu-teks"><b>Cuti, izin & sakit</b><small>Verifikasi pengajuan karyawan</small></span>
        <?= ikon('maju', 'ikon menu-chev') ?>
      </a>
      <a class="menu-row" href="?module=target&periode=<?= e($periode) ?>">
        <span class="menu-ico ico--ungu"><?= ikon('grafik') ?></span>
        <span class="menu-teks"><b>Target karyawan</b><small>Tinjau bukti & pencapaian</small></span>
        <?= ikon('maju', 'ikon menu-chev') ?>
      </a>
      <a class="menu-row" href="?module=rekapitulasi_absen">
        <span class="menu-ico ico--hijau"><?= ikon('daftar') ?></span>
        <span class="menu-teks"><b>Rekapitulasi</b><small>Laporan rekapitulasi absensi</small></span>
        <?= ikon('maju', 'ikon menu-chev') ?>
      </a>
      <a class="menu-row" href="?module=aktivitas">
        <span class="menu-ico ico--pink"><?= ikon('riwayat') ?></span>
        <span class="menu-teks"><b>Log aktivitas</b><small>Riwayat aktivitas karyawan & pimpinan</small></span>
        <?= ikon('maju', 'ikon menu-chev') ?>
      </a>
    </div>
  </div>
</div>

<div class="panel">
  <div class="panel-kepala"><h3>Bantuan & legal</h3></div>
  <div class="panel-isi panel-isi--rapat">
    <div class="menu-list">
      <a class="menu-row" href="?module=pusat_bantuan">
        <span class="menu-ico ico--hijau"><?= ikon('bantuan') ?></span>
        <span class="menu-teks"><b>Bantuan & FAQ</b><small>Panduan penggunaan aplikasi</small></span>
        <?= ikon('maju', 'ikon menu-chev') ?>
      </a>
      <a class="menu-row" href="?module=kebijakan_privasi">
        <span class="menu-ico ico--biru"><?= ikon('perisai') ?></span>
        <span class="menu-teks"><b>Kebijakan privasi</b><small>Perlindungan data & lokasi</small></span>
        <?= ikon('maju', 'ikon menu-chev') ?>
      </a>
      <a class="menu-row" href="?module=syarat_ketentuan">
        <span class="menu-ico ico--ungu"><?= ikon('dokumen') ?></span>
        <span class="menu-teks"><b>Syarat & ketentuan</b><small>Ketentuan pemakaian sistem</small></span>
        <?= ikon('maju', 'ikon menu-chev') ?>
      </a>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../../layout/kaki.php'; ?>
