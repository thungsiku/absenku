<?php
/**
 * karyawan/module/target/tambah_target.php — ajukan target beserta buktinya.
 */

wajib_masuk(['Karyawan']);

$periode = periode_sah(ambil('periode') ?: null);

$judul = 'Ajukan target';
$balik = '?module=target&periode=' . urlencode($periode);
require __DIR__ . '/../../../layout/kepala.php';
?>

<form method="post" action="?module=action_target" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <input type="hidden" name="aksi"    value="ajukan">
  <input type="hidden" name="periode" value="<?= e($periode) ?>">

  <?php $bonus_satu = wa_bonus_target(nip()); ?>
  <?php if ($bonus_satu > 0): ?>
    <div class="pesan pesan--sukses" style="margin-bottom:var(--s3)">
      <?= ikon('uang') ?><span>Bonus per target yang disetujui: <b>Rp <?= rp($bonus_satu) ?></b></span>
    </div>
  <?php endif; ?>

  <div class="panel">
    <div class="panel-isi">
      <div class="isian">
        <label for="tanggal">Tanggal</label>
        <input type="date" id="tanggal" name="tanggal" required value="<?= e(date('Y-m-d')) ?>">
      </div>

      <div class="isian">
        <label for="bukti">Foto bukti</label>
        <input type="file" id="bukti" name="bukti" accept="image/*" capture="environment" required>
        <span class="petunjuk">
          Ambil langsung dari kamera atau pilih dari galeri.
          JPG, PNG, atau WebP, maksimal <?= MAKS_FOTO_MB ?> MB.
        </span>
      </div>

      <div id="pratinjau-kotak" class="sembunyi" style="margin-bottom:var(--s4)">
        <img id="pratinjau" alt="Pratinjau bukti"
             style="width:100%;border-radius:var(--r-sedang);border:1px solid var(--line)">
      </div>

      <div class="isian">
        <label for="keterangan">Keterangan</label>
        <textarea id="keterangan" name="keterangan" maxlength="100"
                  placeholder="Jelaskan singkat target yang dicapai"></textarea>
      </div>
    </div>

    <div class="panel-kaki">
      Nilai target ditetapkan admin saat menyetujui, mengikuti pengaturan divisi Anda.
    </div>
  </div>

  <button type="submit" class="btn btn--utama btn--lebar">Kirim pengajuan</button>
</form>

<script>
document.getElementById('bukti').addEventListener('change', function (e) {
  var f = e.target.files[0];
  if (!f) return;
  var img = document.getElementById('pratinjau');
  img.src = URL.createObjectURL(f);
  document.getElementById('pratinjau-kotak').classList.remove('sembunyi');
});
</script>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
