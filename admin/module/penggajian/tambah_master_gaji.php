<?php
/**
 * admin/module/penggajian/tambah_master_gaji.php
 */

wajib_masuk(['Admin']);

$nip = ambil('nip');
$k   = q1('SELECT nip, nama, divisi FROM karyawan WHERE nip = ? LIMIT 1', [$nip]);
if (!$k) gagal(404, 'Karyawan tidak ditemukan.');

if (q1('SELECT id FROM gaji_master WHERE id_karyawan = ?', [$nip])) {
    $id = (int) qval('SELECT id FROM gaji_master WHERE id_karyawan = ?', [$nip]);
    pergi('?module=edit_master_gaji&id=' . $id);
}

$judul = 'Master gaji · ' . $k['nama'];
$balik = '?module=master_gaji';
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-isi">
    <div class="tebal" style="margin-bottom:var(--s3)"><?= e($k['nama']) ?> · <?= e($k['divisi']) ?></div>
    <form method="post" action="?module=action_gaji">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="tambah_master">
      <input type="hidden" name="nip" value="<?= e($nip) ?>">

      <label class="label">Gaji pokok harian (Rp)</label>
      <input type="number" name="gapok" required min="0" step="1000" placeholder="152000">

      <label class="label">Uang makan harian (Rp)</label>
      <input type="number" name="umakan" min="0" step="1000" value="15000">

      <label class="label">Hari kerja standar / bulan</label>
      <input type="number" name="hari_kerja" min="1" max="31" value="25">

      <label class="label">BPJS Kesehatan</label>
      <input type="number" name="bpjsks" min="0" step="1000" value="0">

      <label class="label">BPJS Ketenagakerjaan</label>
      <input type="number" name="bpjskt" min="0" step="1000" value="0">

      <button type="submit" class="btn btn--utama btn--lebar" style="margin-top:var(--s4)">
        <?= ikon('centang') ?> Simpan
      </button>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
