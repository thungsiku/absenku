<?php
/**
 * admin/module/karyawan/tambah_karyawan.php — formulir karyawan baru.
 */

wajib_masuk(['Admin']);

$k = [];
$baru = true;

$judul = 'Karyawan baru';
$balik = '?module=karyawan';
require __DIR__ . '/../../../layout/kepala.php';
?>

<form method="post" action="?module=action_karyawan" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <input type="hidden" name="aksi" value="tambah">

  <?php require __DIR__ . '/_form_karyawan.php'; ?>

  <button type="submit" class="btn btn--utama btn--lebar">Simpan karyawan</button>
</form>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
