<?php
/**
 * admin/module/penggajian/edit_master_gaji.php
 */

wajib_masuk(['Admin']);

$id = angka('id');
$m  = q1('SELECT m.*, k.nama, k.divisi FROM gaji_master m
          JOIN karyawan k ON k.nip = m.id_karyawan WHERE m.id = ?', [$id]);
if (!$m) gagal(404, 'Master gaji tidak ditemukan.');

$judul = 'Edit master · ' . $m['nama'];
$balik = '?module=master_gaji';
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-isi">
    <div class="tebal" style="margin-bottom:var(--s3)"><?= e($m['nama']) ?> · <?= e($m['divisi']) ?></div>
    <form method="post" action="?module=action_gaji">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="edit_master">
      <input type="hidden" name="id" value="<?= (int) $id ?>">

      <label class="label">Gaji pokok harian (Rp)</label>
      <input type="number" name="gapok" required min="0" step="1000" value="<?= (int)$m['gapok'] ?>">

      <label class="label">Uang makan harian (Rp)</label>
      <input type="number" name="umakan" min="0" step="1000" value="<?= (int)$m['umakan'] ?>">

      <label class="label">Hari kerja standar / bulan</label>
      <input type="number" name="hari_kerja" min="1" max="31" value="<?= (int)($m['hari_kerja'] ?: 25) ?>">

      <label class="label">BPJS Kesehatan</label>
      <input type="number" name="bpjsks" min="0" step="1000" value="<?= (int)$m['bpjsks'] ?>">

      <label class="label">BPJS Ketenagakerjaan</label>
      <input type="number" name="bpjskt" min="0" step="1000" value="<?= (int)$m['bpjskt'] ?>">

      <button type="submit" class="btn btn--utama btn--lebar" style="margin-top:var(--s4)">
        <?= ikon('centang') ?> Simpan perubahan
      </button>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
