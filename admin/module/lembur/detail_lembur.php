<?php
/**
 * admin/module/lembur/detail_lembur.php — rincian + tambah lembur satu karyawan.
 * Juga dipakai karyawan (hanya lihat).
 */

$nip     = ambil('id') ?: nip();
$periode = periode_sah(ambil('periode') ?: null);

wajib_pemilik($nip);
$boleh_ubah = peran() === 'Admin';

$k = q1('SELECT nip, nama, divisi FROM karyawan WHERE nip = ? LIMIT 1', [$nip]);
if (!$k) gagal(404, 'Karyawan tidak ditemukan.');

$log = qall(
    'SELECT * FROM lembur WHERE id_karyawan = ? AND periode = ? ORDER BY tanggal DESC',
    [$nip, $periode]
);

$judul = 'Lembur · ' . $k['nama'];
$balik = $boleh_ubah ? '?module=lembur&periode=' . urlencode($periode) : '?module=home';
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-isi">
    <div class="tebal"><?= e($k['nama']) ?></div>
    <div class="kecil redup"><?= e($k['nip']) ?> · <?= e($k['divisi']) ?> · <?= e(nama_periode($periode)) ?></div>
  </div>
</div>

<?php if ($boleh_ubah): ?>
  <a class="btn btn--utama btn--lebar" href="?module=isi_lembur&id=<?= urlencode($nip) ?>&periode=<?= e($periode) ?>"
     style="margin-bottom:var(--s4)">
    <?= ikon('tambah') ?> Tambah lembur
  </a>
<?php endif; ?>

<div class="panel">
  <?php if (!$log): ?>
    <div class="kosong">
      <h3>Belum ada catatan lembur</h3>
      <p><?= $boleh_ubah ? 'Tambah lewat tombol di atas.' : 'Admin belum mencatat lembur untuk periode ini.' ?></p>
    </div>
  <?php else: ?>
    <div class="panel-isi panel-isi--rapat">
      <?php foreach ($log as $l): ?>
        <div class="baris" style="padding:var(--s3) var(--s4);border-bottom:1px solid var(--line)">
          <span style="flex:1">
            <span class="tebal" style="display:block"><?= e(tgl($l['tanggal'], 'sedang')) ?></span>
            <span class="mini redup">
              <?= e($l['jenis'] ?: 'Lembur') ?> ·
              <?= e(jam($l['lembur_masuk'])) ?>–<?= e(jam($l['lembur_keluar'])) ?> ·
              <?= e($l['total_lembur'] ?: '0') ?> jam
            </span>
            <?php if ($l['keterangan']): ?>
              <span class="mini" style="display:block"><?= e($l['keterangan']) ?></span>
            <?php endif; ?>
          </span>
          <?php if ($boleh_ubah): ?>
            <form method="post" action="?module=hapus_lembur" onsubmit="return confirm('Hapus catatan ini?')">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int) $l['id'] ?>">
              <input type="hidden" name="nip" value="<?= e($nip) ?>">
              <input type="hidden" name="periode" value="<?= e($periode) ?>">
              <button type="submit" class="btn btn--kecil btn--garis">Hapus</button>
            </form>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
