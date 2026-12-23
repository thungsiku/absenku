<?php
/**
 * admin/module/cuti/tambah_cuti.php — admin membuat cuti/izin/sakit langsung (otomatis diterima).
 */

wajib_masuk(['Admin']);

$karyawan = qall(
    "SELECT k.nip, k.nama, k.divisi
       FROM karyawan k
       JOIN user u ON u.username = k.username
      WHERE u.blokir = 'N' AND u.status = 'Aktif' AND u.level = 'Karyawan'
      ORDER BY k.nama"
);

$judul = 'Buat pengajuan';
$balik = '?module=cuti';
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-isi">
    <form method="post" action="?module=action_cuti">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="buat">

      <label class="label">Karyawan</label>
      <select name="nip" required>
        <option value="">— pilih —</option>
        <?php foreach ($karyawan as $k): ?>
          <option value="<?= e($k['nip']) ?>"><?= e($k['nama']) ?> (<?= e($k['divisi']) ?>)</option>
        <?php endforeach; ?>
      </select>

      <label class="label">Jenis</label>
      <select name="jenis_pengajuan" required>
        <option value="Cuti">Cuti</option>
        <option value="Izin">Izin</option>
        <option value="Sakit">Sakit</option>
      </select>

      <div class="baris" style="gap:var(--s3)">
        <div style="flex:1">
          <label class="label">Mulai</label>
          <input type="date" name="tanggal_mulai" required value="<?= e(date('Y-m-d')) ?>">
        </div>
        <div style="flex:1">
          <label class="label">Selesai</label>
          <input type="date" name="tanggal_selesai" required value="<?= e(date('Y-m-d')) ?>">
        </div>
      </div>

      <label class="label">Keperluan / keterangan</label>
      <textarea name="keperluan" rows="3" placeholder="Alasan singkat"></textarea>

      <button type="submit" class="btn btn--utama btn--lebar" style="margin-top:var(--s4)">
        <?= ikon('centang') ?> Simpan (langsung diterima)
      </button>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
