<?php
/**
 * admin/module/absen/isi_absen.php — tambah absensi satu hari secara manual.
 * Dipakai saat karyawan lupa absen atau perangkatnya bermasalah.
 */

wajib_masuk(['Admin']);

$nip     = ambil('id');
$periode = periode_sah(ambil('periode') ?: null);
$tanggal = ambil('tanggal') ?: date('Y-m-d');

$karyawan = q1('SELECT nip, nama, divisi FROM karyawan WHERE nip = ? LIMIT 1', [$nip]);
if (!$karyawan) gagal(404, 'Karyawan tidak ditemukan.');

$divisi = aturan_divisi($nip);

$judul = 'Isi absensi';
$balik = '?module=detail_absen&id=' . urlencode($nip) . '&periode=' . urlencode($periode);
require __DIR__ . '/../../../layout/kepala.php';
?>

<form method="post" action="?module=action_absen">
  <?= csrf_field() ?>
  <input type="hidden" name="aksi"    value="simpan_absen">
  <input type="hidden" name="nip"     value="<?= e($nip) ?>">
  <input type="hidden" name="periode" value="<?= e($periode) ?>">

  <div class="panel">
    <div class="panel-isi">
      <div class="tebal"><?= e($karyawan['nama']) ?></div>
      <div class="kecil redup" style="margin-bottom:var(--s4)">
        <?= e($karyawan['divisi']) ?>
        <?php if ($divisi): ?>
          · jam kerja <?= e(jam($divisi['waktu_masuk'])) ?>–<?= e(jam($divisi['waktu_keluar'])) ?>
        <?php endif; ?>
      </div>

      <div class="isian">
        <label for="tanggal">Tanggal</label>
        <input type="date" id="tanggal" name="tanggal" required value="<?= e($tanggal) ?>"
               min="<?= e(substr($periode, 3) . '-' . substr($periode, 0, 2) . '-01') ?>">
      </div>

      <div class="isian-baris">
        <div class="isian">
          <label for="absen_masuk">Jam masuk</label>
          <input type="time" id="absen_masuk" name="absen_masuk">
        </div>
        <div class="isian">
          <label for="absen_keluar">Jam pulang</label>
          <input type="time" id="absen_keluar" name="absen_keluar">
        </div>
      </div>

      <div class="isian">
        <label for="keterangan">Keterangan</label>
        <select id="keterangan" name="keterangan">
          <option value="">Hitung otomatis dari jam di atas</option>
          <?php foreach (['Hadir','Offday','Onday','LN','Cuti','Izin','Sakit','Mangkir'] as $k): ?>
            <option value="<?= $k ?>"><?= $k ?></option>
          <?php endforeach; ?>
        </select>
        <span class="petunjuk">
          Denda telat dan upah lembur dihitung otomatis dari jam yang Anda isi,
          memakai aturan divisi. Hari berketerangan khusus tidak dikenai keduanya.
        </span>
      </div>
    </div>
  </div>

  <button type="submit" class="btn btn--utama btn--lebar">Simpan absensi</button>
</form>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
