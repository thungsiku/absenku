<?php
/**
 * admin/module/karyawan/edit_karyawan.php — ubah data karyawan.
 */

wajib_masuk(['Admin']);

$id = angka('id');
$k  = q1('SELECT * FROM karyawan WHERE id = ? LIMIT 1', [$id]);
if (!$k) gagal(404, 'Karyawan tidak ditemukan.');

$baru = false;

$judul = 'Ubah ' . $k['nama'];
$balik = '?module=detail_karyawan&id=' . (int) $k['id'];
require __DIR__ . '/../../../layout/kepala.php';
?>

<form method="post" action="?module=action_karyawan" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <input type="hidden" name="aksi" value="ubah">
  <input type="hidden" name="id"   value="<?= (int) $k['id'] ?>">

  <?php require __DIR__ . '/_form_karyawan.php'; ?>

  <button type="submit" class="btn btn--utama btn--lebar">Simpan perubahan</button>
</form>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
