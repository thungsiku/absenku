<?php
/**
 * admin/module/lembur/isi_lembur.php — formulir tambah lembur.
 */

wajib_masuk(['Admin']);

$nip     = ambil('id');
$periode = periode_sah(ambil('periode') ?: null);

$k = q1('SELECT nip, nama, divisi FROM karyawan WHERE nip = ? LIMIT 1', [$nip]);
if (!$k) gagal(404, 'Karyawan tidak ditemukan.');

$judul = 'Tambah lembur';
$balik = '?module=detail_lembur&id=' . urlencode($nip) . '&periode=' . urlencode($periode);
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-isi">
    <div class="tebal" style="margin-bottom:var(--s3)"><?= e($k['nama']) ?> · <?= e(nama_periode($periode)) ?></div>

    <form method="post" action="?module=action_lembur">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="tambah">
      <input type="hidden" name="nip" value="<?= e($nip) ?>">
      <input type="hidden" name="periode" value="<?= e($periode) ?>">

      <label class="label">Tanggal</label>
      <input type="date" name="tanggal" required
             value="<?= e(date('Y-m-d')) ?>"
             min="<?= e(substr($periode, 3) . '-' . substr($periode, 0, 2) . '-01') ?>">

      <label class="label">Jenis</label>
      <select name="jenis">
        <option value="Hari Kerja">Hari Kerja</option>
        <option value="Hari Libur">Hari Libur</option>
      </select>

      <div class="baris" style="gap:var(--s3)">
        <div style="flex:1">
          <label class="label">Mulai</label>
          <input type="time" name="lembur_masuk" required>
        </div>
        <div style="flex:1">
          <label class="label">Selesai</label>
          <input type="time" name="lembur_keluar" required>
        </div>
      </div>

      <label class="label">Total jam (otomatis dihitung bila kosong)</label>
      <input type="number" name="total_lembur" step="0.5" min="0" placeholder="contoh: 2">

      <label class="label">Keterangan</label>
      <input type="text" name="keterangan" placeholder="Opsional">

      <button type="submit" class="btn btn--utama btn--lebar" style="margin-top:var(--s4)">
        <?= ikon('centang') ?> Simpan
      </button>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
