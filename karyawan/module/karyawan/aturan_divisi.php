<?php
wajib_masuk(['Karyawan']);

$nip    = nip();
$divisi = aturan_divisi($nip);
$saya   = q1('SELECT divisi FROM karyawan WHERE nip = ? LIMIT 1', [$nip]);

$judul = 'Aturan divisi';
$balik = '?module=profil_karyawan';
require __DIR__ . '/../../../layout/kepala.php';
?>

<?php if (!$divisi): ?>
  <div class="pesan pesan--awas">
    <?= ikon('info') ?>
    <span>Divisi <?= e($saya['divisi'] ?? '') ?> belum punya pengaturan jam kerja. Hubungi admin.</span>
  </div>
<?php else: ?>
  <div class="panel">
    <div class="panel-kepala"><h3><?= e($saya['divisi'] ?? '') ?></h3></div>
    <div class="panel-isi"><div class="data">
      <div><span class="kunci">Masuk</span><span class="nilai"><?= e(jam($divisi['waktu_masuk'])) ?></span></div>
      <div><span class="kunci">Batas toleransi</span><span class="nilai"><?= e(jam($divisi['toleransi'])) ?></span></div>
      <div><span class="kunci">Pulang</span><span class="nilai"><?= e(jam($divisi['waktu_keluar'])) ?></span></div>
      <div><span class="kunci">Mulai lembur</span><span class="nilai"><?= e(jam($divisi['mulai_jam_lembur'] ?? '')) ?></span></div>
      <div><span class="kunci">Radius absen</span><span class="nilai"><?= (int) ($divisi['radius'] ?? 250) ?> m</span></div>
      <div><span class="kunci">Denda telat / jam</span><span class="nilai">Rp <?= rp($divisi['uang_telat'] ?? 0) ?></span></div>
      <div><span class="kunci">Uang target</span><span class="nilai">Rp <?= rp($divisi['uang_target'] ?? 0) ?></span></div>
      <div><span class="kunci">Nominal lembur / jam</span><span class="nilai">Rp <?= rp($divisi['nominal_lembur'] ?? 0) ?></span></div>
    </div></div>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
