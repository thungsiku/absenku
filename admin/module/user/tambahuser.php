<?php
wajib_masuk(['Admin']);
$u = ['level' => 'Staff'];
$baru = true;
$judul = 'Akun baru';
$balik = '?module=user';
require __DIR__ . '/../../../layout/kepala.php';
?>
<form method="post" action="?module=actionuser">
  <?= csrf_field() ?>
  <input type="hidden" name="aksi" value="tambah">
  <?php require __DIR__ . '/_form_user.php'; ?>
  <button type="submit" class="btn btn--utama btn--lebar">Simpan akun</button>
</form>
<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
