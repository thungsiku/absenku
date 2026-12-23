<?php
wajib_masuk(['Admin']);

$id = angka('id');
$d  = q1('SELECT * FROM divisi WHERE id = ? LIMIT 1', [$id]);
if (!$d) gagal(404, 'Divisi tidak ditemukan.');

$judul = 'Ubah ' . $d['nama_divisi'];
$balik = '?module=detail_divisi&id=' . (int) $d['id'];
require __DIR__ . '/../../../layout/kepala.php';
?>
<form method="post" action="?module=action_divisi">
  <?= csrf_field() ?>
  <input type="hidden" name="aksi" value="ubah">
  <input type="hidden" name="id"   value="<?= (int) $d['id'] ?>">
  <?php require __DIR__ . '/_form_divisi.php'; ?>
  <button type="submit" class="btn btn--utama btn--lebar">Simpan perubahan</button>
</form>
<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
