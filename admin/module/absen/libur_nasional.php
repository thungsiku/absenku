<?php
/**
 * admin/module/absen/libur_nasional.php — tandai tanggal libur nasional.
 *
 * Versi lama mengirim jumlah_data lalu melakukan INSERT dalam loop tanpa
 * memeriksa apakah tanggal itu sudah punya catatan, sehingga menghasilkan
 * baris ganda. Kini lewat action_absen yang memakai UPDATE bila sudah ada.
 */

wajib_masuk(['Admin']);

$periode = periode_sah(ambil('periode') ?: null);

$libur = qall('SELECT * FROM libur WHERE bulan = ? ORDER BY tanggal', [$periode]);
$karyawan = qall(
    "SELECT k.nip, k.nama, k.divisi FROM karyawan k
       LEFT JOIN user u ON u.username = k.username
      WHERE COALESCE(u.blokir, 'N') = 'N'
      ORDER BY k.nama"
);

$judul = 'Libur Nasional';
$balik = '?module=home';
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-kepala">
    <h3>Sudah ditandai</h3>
    <?= html_pilih_periode($periode) ?>
  </div>

  <?php if (!$libur): ?>
    <div class="kosong">
      <h3>Belum ada libur nasional bulan ini</h3>
      <p>Tambahkan lewat formulir di bawah. Hari yang ditandai tidak dihitung
         sebagai mangkir dan tetap dibayar.</p>
    </div>
  <?php else: ?>
    <div class="panel-isi panel-isi--rapat">
      <?php foreach ($libur as $l): ?>
        <div class="baris" style="padding:var(--s3) var(--s4);border-bottom:1px solid var(--line)">
          <span style="flex:1">
            <span class="tebal" style="display:block"><?= e(tgl($l['tanggal'], 'sedang')) ?></span>
            <span class="mini redup"><?= e($l['keterangan']) ?></span>
          </span>
          <form method="post" action="?module=hapus_libur">
            <?= csrf_field() ?>
            <input type="hidden" name="id"      value="<?= (int) $l['id'] ?>">
            <input type="hidden" name="periode" value="<?= e($periode) ?>">
            <button class="btn btn--kecil btn--bahaya"
                    data-tanya="Hapus tanda libur <?= e(tgl($l['tanggal'], 'sedang')) ?>?">
              <?= ikon('hapus') ?>
            </button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<form method="post" action="?module=action_absen">
  <?= csrf_field() ?>
  <input type="hidden" name="aksi"    value="libur_nasional">
  <input type="hidden" name="periode" value="<?= e($periode) ?>">

  <div class="panel">
    <div class="panel-kepala"><h3>Tandai tanggal baru</h3></div>
    <div class="panel-isi">
      <div class="isian">
        <label for="tanggal">Tanggal</label>
        <input type="date" id="tanggal" name="tanggal" required
               value="<?= e(substr($periode, 3) . '-' . substr($periode, 0, 2) . '-01') ?>">
      </div>

      <div class="isian">
        <label for="ket">Keterangan</label>
        <input type="text" id="ket" name="keterangan" required maxlength="100"
               placeholder="Contoh: Hari Raya Idul Fitri">
      </div>

      <div class="blok">
        <div class="baris baris--sela" style="margin-bottom:var(--s2)">
          <span class="tebal kecil">Berlaku untuk</span>
          <button type="button" class="btn btn--kecil btn--garis" id="pilih-semua">Pilih semua</button>
        </div>

        <?php foreach ($karyawan as $k): ?>
          <label class="baris" style="padding:6px 0;font-size:14px;cursor:pointer">
            <input type="checkbox" name="nip[]" value="<?= e($k['nip']) ?>" checked
                   style="width:auto;min-height:0;margin:0">
            <span style="flex:1"><?= e($k['nama']) ?></span>
            <span class="mini redup"><?= e($k['divisi']) ?></span>
          </label>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <button type="submit" class="btn btn--utama btn--lebar">Tandai libur nasional</button>
</form>

<script>
document.getElementById('pilih-semua').addEventListener('click', function () {
  var kotak = document.querySelectorAll('input[name="nip[]"]');
  var semua = Array.prototype.every.call(kotak, function (c) { return c.checked; });
  kotak.forEach(function (c) { c.checked = !semua; });
  this.textContent = semua ? 'Pilih semua' : 'Kosongkan';
});
</script>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
