<?php
/**
 * admin/module/absen/edit_log_absen.php — ubah satu baris absensi.
 */

wajib_masuk(['Admin']);

$id = angka('id');
$a  = q1('SELECT * FROM absen_log WHERE id = ? LIMIT 1', [$id]);
if (!$a) gagal(404, 'Catatan absensi tidak ditemukan.');

$nip      = $a['id_karyawan'];
$periode  = $a['periode'] ?: date('m-Y', strtotime($a['tanggal']));
$karyawan = q1('SELECT nama, divisi FROM karyawan WHERE nip = ? LIMIT 1', [$nip]);
$divisi   = aturan_divisi($nip);

$judul = 'Ubah absensi';
$balik = '?module=detail_absen&id=' . urlencode($nip) . '&periode=' . urlencode($periode);
require __DIR__ . '/../../../layout/kepala.php';
?>

<form method="post" action="?module=action_absen">
  <?= csrf_field() ?>
  <input type="hidden" name="aksi"    value="simpan_absen">
  <input type="hidden" name="id"      value="<?= (int) $a['id'] ?>">
  <input type="hidden" name="nip"     value="<?= e($nip) ?>">
  <input type="hidden" name="periode" value="<?= e($periode) ?>">

  <div class="panel">
    <div class="panel-isi">
      <div class="tebal"><?= e($karyawan['nama'] ?? $nip) ?></div>
      <div class="kecil redup" style="margin-bottom:var(--s4)"><?= e(tgl($a['tanggal'])) ?></div>

      <div class="isian">
        <label for="tanggal">Tanggal</label>
        <input type="date" id="tanggal" name="tanggal" required value="<?= e($a['tanggal']) ?>">
      </div>

      <div class="isian-baris">
        <div class="isian">
          <label for="absen_masuk">Jam masuk</label>
          <input type="time" id="absen_masuk" name="absen_masuk" value="<?= e(substr($a['absen_masuk'], 0, 5)) ?>">
        </div>
        <div class="isian">
          <label for="absen_keluar">Jam pulang</label>
          <input type="time" id="absen_keluar" name="absen_keluar" value="<?= e(substr($a['absen_keluar'], 0, 5)) ?>">
        </div>
      </div>

      <div class="isian">
        <label for="keterangan">Keterangan</label>
        <select id="keterangan" name="keterangan">
          <option value="">Hitung otomatis dari jam di atas</option>
          <?php foreach (['Hadir','Hadir Sebagian','Proses','Offday','Onday','LN','Cuti','Izin','Sakit','Mangkir'] as $k): ?>
            <option value="<?= $k ?>" <?= $a['keterangan'] === $k ? 'selected' : '' ?>><?= $k ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="panel-kaki">
      Tersimpan sekarang: telat <?= (int) $a['terlambat'] ?> menit (Rp <?= rp($a['nominal_terlambat']) ?>),
      pulang cepat <?= (int) $a['pulang_cepat'] ?> menit (Rp <?= rp($a['nominal_cepat']) ?>),
      lembur <?= (int) $a['lembur'] ?> menit (Rp <?= rp($a['nominal_lembur']) ?>).
      Semuanya dihitung ulang saat Anda menyimpan.
    </div>
  </div>

  <button type="submit" class="btn btn--utama btn--lebar">Simpan perubahan</button>
</form>

<?php if ($a['foto_masuk'] || $a['foto_keluar'] || $a['lokasi_masuk']): ?>
<div class="panel">
  <div class="panel-kepala"><h3>Bukti absen</h3></div>
  <div class="panel-isi">
    <?php foreach ([['masuk', 'Masuk'], ['keluar', 'Pulang']] as [$arah, $label]):
      if (!$a['foto_' . $arah] && !$a['lokasi_' . $arah]) continue; ?>
      <div style="margin-bottom:var(--s4)">
        <div class="kecil tebal" style="margin-bottom:var(--s2)"><?= $label ?></div>
        <?php if ($a['foto_' . $arah]): ?>
          <img src="<?= url('karyawan/module/absen_log/upload/' . rawurlencode($a['foto_' . $arah])) ?>"
               alt="Foto absen <?= $label ?>" loading="lazy"
               style="width:100%;border-radius:var(--r-sedang);border:1px solid var(--line)">
        <?php endif; ?>
        <?php if ($a['lokasi_' . $arah]): ?>
          <a class="btn btn--kecil btn--garis" style="margin-top:var(--s2)" target="_blank" rel="noopener"
             href="https://www.google.com/maps?q=<?= e($a['lokasi_' . $arah]) ?>">
            <?= ikon('peta') ?> Lihat lokasi
          </a>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<form method="post" action="?module=hapus_absen">
  <?= csrf_field() ?>
  <input type="hidden" name="id"      value="<?= (int) $a['id'] ?>">
  <input type="hidden" name="nip"     value="<?= e($nip) ?>">
  <input type="hidden" name="periode" value="<?= e($periode) ?>">
  <button type="submit" class="btn btn--bahaya btn--lebar"
          data-tanya="Hapus absensi <?= e(tgl($a['tanggal'], 'sedang')) ?>? Foto dan lokasinya ikut hilang.">
    <?= ikon('hapus') ?> Hapus catatan ini
  </button>
</form>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
