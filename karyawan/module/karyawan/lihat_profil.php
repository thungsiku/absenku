<?php
/**
 * Lihat profil — data pribadi + tombol ubah profil.
 */

wajib_masuk(['Karyawan']);

$nip  = nip();
$saya = q1('SELECT * FROM karyawan WHERE nip = ? LIMIT 1', [$nip]);
if (!$saya) gagal(404, 'Data karyawan tidak ditemukan.');

$user  = q1('SELECT username, status FROM user WHERE username = ? LIMIT 1', [$saya['username'] ?? '']);
$email = kolom_ada('karyawan', 'email') ? (string) ($saya['email'] ?? '') : '';

$judul = 'Lihat profil';
$balik = '?module=profil_karyawan';
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-isi" style="text-align:center">
    <img src="<?= url('dist/img/' . rawurlencode($saya['foto'] ?: 'user2-160x160.jpg')) ?>"
         alt="" width="88" height="88"
         style="border-radius:50%;object-fit:cover;border:2px solid var(--line)">
    <h2 style="margin-top:var(--s3);margin-bottom:2px"><?= e($saya['nama']) ?></h2>
    <div class="kecil redup"><?= e($saya['nip']) ?> · <?= e($saya['divisi']) ?></div>
  </div>
  <div class="panel-kaki">
    <a class="btn btn--utama btn--lebar" href="?module=edit_profil_karyawan">
      <?= ikon('ubah') ?> Ubah profil
    </a>
  </div>
</div>

<?php if ($email === '' && kolom_ada('karyawan', 'email')): ?>
  <div class="pesan pesan--awas">
    <?= ikon('info') ?>
    <span>Email belum diisi. Lengkapi lewat Ubah profil.</span>
  </div>
<?php endif; ?>

<div class="panel">
  <div class="panel-kepala"><h3>Data pribadi</h3></div>
  <div class="panel-isi"><div class="data">
    <div><span class="kunci">NIP</span><span class="nilai"><?= e($saya['nip']) ?></span></div>
    <div><span class="kunci">Username</span><span class="nilai"><?= e($user['username'] ?? $saya['username'] ?? '–') ?></span></div>
    <div><span class="kunci">Nama</span><span class="nilai"><?= e($saya['nama']) ?></span></div>
    <div><span class="kunci">Email</span><span class="nilai"><?= e($email !== '' ? $email : '–') ?></span></div>
    <div><span class="kunci">Jenis kelamin</span><span class="nilai"><?= e($saya['kelamin'] ?: '–') ?></span></div>
    <div><span class="kunci">Tanggal lahir</span>
         <span class="nilai"><?= e($saya['tanggal'] && $saya['tanggal'] !== '0000-00-00' ? tgl($saya['tanggal'], 'sedang') : '–') ?></span></div>
    <div><span class="kunci">e-KTP</span><span class="nilai"><?= e($saya['ektp'] ?: '–') ?></span></div>
    <div><span class="kunci">Nomor HP</span><span class="nilai"><?= e($saya['telp'] ?: '–') ?></span></div>
    <div><span class="kunci">Status</span><span class="nilai"><?= e($saya['status'] ?: '–') ?></span></div>
    <div><span class="kunci">Bergabung</span><span class="nilai"><?= e($saya['tanggal_gabung'] ?: '–') ?></span></div>
    <div><span class="kunci">Divisi</span><span class="nilai"><?= e($saya['divisi'] ?: '–') ?></span></div>
  </div>
  <?php if ($saya['alamat']): ?>
    <p class="kecil" style="margin-top:var(--s3)"><strong>Alamat</strong><br><?= e($saya['alamat']) ?></p>
  <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
