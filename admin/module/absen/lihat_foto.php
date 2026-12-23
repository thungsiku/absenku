<?php
/**
 * admin/module/absen/lihat_foto.php — foto dan lokasi absen satu hari.
 */

$id = angka('id');
$a  = q1('SELECT * FROM absen_log WHERE id = ? LIMIT 1', [$id]);
if (!$a) gagal(404, 'Catatan absensi tidak ditemukan.');

wajib_pemilik($a['id_karyawan']);

$karyawan = q1('SELECT nama FROM karyawan WHERE nip = ? LIMIT 1', [$a['id_karyawan']]);
$periode  = $a['periode'] ?: date('m-Y', strtotime($a['tanggal']));

$judul = 'Bukti absen';
$balik = '?module=detail_absen&id=' . urlencode($a['id_karyawan']) . '&periode=' . urlencode($periode);
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-isi">
    <div class="tebal"><?= e($karyawan['nama'] ?? $a['id_karyawan']) ?></div>
    <div class="kecil redup"><?= e(tgl($a['tanggal'])) ?></div>
  </div>
</div>

<?php foreach ([['masuk', 'Absen masuk'], ['keluar', 'Absen pulang']] as [$arah, $label]):
  $foto   = $a['foto_' . $arah];
  $lokasi = $a['lokasi_' . $arah];
  $waktu  = $arah === 'masuk' ? $a['absen_masuk'] : $a['absen_keluar'];
?>
  <div class="panel">
    <div class="panel-kepala">
      <h3><?= $label ?></h3>
      <span class="tebal"><?= e(jam($waktu)) ?></span>
    </div>

    <?php if (!$foto && !$lokasi): ?>
      <div class="kosong"><p>Tidak ada bukti tersimpan untuk <?= strtolower($label) ?>.</p></div>
    <?php else: ?>
      <div class="panel-isi">
        <?php if ($foto): ?>
          <img src="<?= url('karyawan/module/absen_log/upload/' . rawurlencode($foto)) ?>"
               alt="Foto <?= $label ?>" loading="lazy"
               style="width:100%;border-radius:var(--r-sedang);border:1px solid var(--line)">
        <?php endif; ?>

        <?php if ($lokasi): ?>
          <div class="data" style="margin-top:var(--s3)">
            <div><span class="kunci">Koordinat</span>
                 <span class="nilai" style="font-weight:400;font-size:13px"><?= e($lokasi) ?></span></div>
          </div>
          <a class="btn btn--garis btn--lebar" style="margin-top:var(--s2)" target="_blank" rel="noopener"
             href="https://www.google.com/maps?q=<?= e($lokasi) ?>">
            <?= ikon('peta') ?> Buka di peta
          </a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
<?php endforeach; ?>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
