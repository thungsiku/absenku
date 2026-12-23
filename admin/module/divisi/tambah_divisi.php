<?php
wajib_masuk(['Admin']);
$d = [];
$judul = 'Divisi baru';
$balik = '?module=divisi';
require __DIR__ . '/../../../layout/kepala.php';
?>
<form method="post" action="?module=action_divisi">
  <?= csrf_field() ?>
  <input type="hidden" name="aksi" value="tambah">
  <?php require __DIR__ . '/_form_divisi.php'; ?>
  <button type="submit" class="btn btn--utama btn--lebar">Simpan divisi</button>
</form>
<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
