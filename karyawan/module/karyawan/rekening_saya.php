<?php
/**
 * Rekening gaji — lihat & ubah di halaman ini.
 */
wajib_masuk(['Karyawan']);
$nip  = nip();
$saya = q1('SELECT * FROM karyawan WHERE nip = ? LIMIT 1', [$nip]);
if (!$saya) gagal(404, 'Data tidak ditemukan.');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();
    $bank     = trim(kirim('bank'));
    $rekening = preg_replace('/[^0-9\- ]/', '', kirim('rekening'));
    if ($bank === '' || $rekening === '') {
        kabar('Bank dan nomor rekening wajib diisi.', 'gagal');
    } else {
        qubah('UPDATE karyawan SET bank = ?, rekening = ? WHERE nip = ?',
              [$bank, $rekening, $nip]);
        catat_jejak('rekening_ubah', $nip, 'bank=' . $bank . ' rek=' . $rekening);
        kabar('Rekening diperbarui.', 'sukses');
        $saya['bank'] = $bank;
        $saya['rekening'] = $rekening;
    }
    pergi('?module=rekening_saya');
}

$judul = 'Rekening';
$balik = '?module=profil_karyawan';
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-kepala"><h3>Rekening gaji</h3></div>
  <div class="panel-isi">
    <form method="post">
      <?= csrf_field() ?>
      <label class="label" for="bank">Bank</label>
      <input type="text" id="bank" name="bank" required value="<?= e($saya['bank'] ?? '') ?>"
             placeholder="mis. BCA, BRI, Mandiri">

      <label class="label" for="rekening" style="margin-top:var(--s3)">Nomor rekening</label>
      <input type="text" id="rekening" name="rekening" required inputmode="numeric"
             value="<?= e($saya['rekening'] ?? '') ?>" placeholder="Hanya angka">

      <p class="kecil redup" style="margin-top:var(--s3)">
        Atas nama: <strong><?= e($saya['nama']) ?></strong>. Pastikan rekening milik Anda.
      </p>

      <button type="submit" class="btn btn--utama btn--lebar" style="margin-top:var(--s4)">
        <?= ikon('centang') ?> Simpan rekening
      </button>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
