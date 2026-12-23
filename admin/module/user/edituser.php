<?php
/**
 * admin/module/user/edituser.php
 * Versi lama: "SELECT * FROM user WHERE id='$_GET[id]'" — SQL injection
 * paling telanjang di seluruh aplikasi (temuan K-6).
 */

wajib_masuk(['Admin']);

$id = angka('id');
$u  = q1('SELECT * FROM user WHERE id = ? LIMIT 1', [$id]);
if (!$u) gagal(404, 'Akun tidak ditemukan.');

if ($u['level'] === 'Karyawan') {
    kabar('Akun karyawan diubah lewat menu Karyawan.', 'awas');
    pergi('?module=karyawan');
}

$baru = false;
$judul = 'Ubah ' . $u['username'];
$balik = '?module=user';
require __DIR__ . '/../../../layout/kepala.php';
?>
<form method="post" action="?module=actionuser">
  <?= csrf_field() ?>
  <input type="hidden" name="aksi" value="ubah">
  <input type="hidden" name="id"   value="<?= (int) $u['id'] ?>">
  <?php require __DIR__ . '/_form_user.php'; ?>
  <button type="submit" class="btn btn--utama btn--lebar">Simpan perubahan</button>
</form>

<div class="panel">
  <div class="panel-isi"><div class="data">
    <div><span class="kunci">Dibuat oleh</span><span class="nilai"><?= e($u['otorisasi'] ?: '–') ?></span></div>
    <div><span class="kunci">Terakhir diubah</span><span class="nilai"><?= e($u['modif'] ?: '–') ?></span></div>
    <div><span class="kunci">Sandi diganti</span>
         <span class="nilai"><?= e(!empty($u['sandi_diubah']) ? tgl(substr($u['sandi_diubah'], 0, 10), 'sedang') : 'belum pernah') ?></span></div>
  </div></div>
</div>

<form method="post" action="?module=hapususer">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
  <button class="btn btn--bahaya btn--lebar"
          data-tanya="Hapus akun <?= e($u['username']) ?>?">
    <?= ikon('hapus') ?> Hapus akun
  </button>
</form>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
