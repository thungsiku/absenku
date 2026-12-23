<?php
/**
 * karyawan/module/cuti/detail_cuti.php — rincian satu pengajuan.
 */

wajib_masuk(['Karyawan']);

$id = angka('id');
$d  = q1('SELECT * FROM permohonan_cuti WHERE id = ? LIMIT 1', [$id]);
if (!$d) gagal(404, 'Pengajuan tidak ditemukan.');
wajib_pemilik($d['id_karyawan']);

$hari = qall(
    'SELECT tanggal FROM permohonan_cuti
      WHERE id_karyawan = ? AND tgl_mulai = ? AND tgl_selesai = ? AND jenis_pengajuan = ?
      ORDER BY tanggal',
    [$d['id_karyawan'], $d['tgl_mulai'], $d['tgl_selesai'], $d['jenis_pengajuan']]
);

$kelas = ((($d['status']) === 'Diterima') ? ('hadir') : ((($d['status']) === 'Ditolak') ? ('alpha') : ('tunggu')));

$judul = $d['jenis_pengajuan'];
$balik = '?module=cuti';
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-isi" style="text-align:center">
    <span class="status status--<?= $kelas ?>" style="font-size:14px;padding:6px 14px">
      <?= e($d['status'] ?: 'Menunggu keputusan') ?>
    </span>
    <h2 style="margin-top:var(--s3)"><?= count($hari) ?> hari</h2>
    <div class="kecil redup">
      <?= e(tgl($d['tgl_mulai'], 'sedang')) ?>
      <?php if ($d['tgl_mulai'] !== $d['tgl_selesai']): ?>
        – <?= e(tgl($d['tgl_selesai'], 'sedang')) ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="panel">
  <div class="panel-kepala"><h3>Rincian</h3></div>
  <div class="panel-isi">
    <div class="data">
      <div><span class="kunci">Jenis</span><span class="nilai"><?= e($d['jenis_pengajuan']) ?></span></div>
      <div><span class="kunci">Diajukan</span><span class="nilai"><?= e(tgl($d['tgl_mulai'], 'sedang')) ?></span></div>
      <div><span class="kunci">Jumlah hari</span><span class="nilai"><?= count($hari) ?></span></div>
    </div>
    <?php if ($d['keperluan']): ?>
      <p class="kecil" style="margin-top:var(--s3)"><?= e($d['keperluan']) ?></p>
    <?php endif; ?>
    <?php if ($d['keterangan']): ?>
      <p class="mini redup" style="margin-top:var(--s2)"><?= e($d['keterangan']) ?></p>
    <?php endif; ?>
  </div>
</div>

<div class="panel">
  <div class="panel-kepala"><h3>Tanggal</h3></div>
  <div class="panel-isi">
    <ul class="buku">
      <?php foreach ($hari as $h): ?>
        <li data-status="<?= $kelas ?>">
          <div class="tgl">
            <?= e(tgl($h['tanggal'], 'hari')) ?>
            <b><?= (int) date('j', strtotime($h['tanggal'])) ?></b>
          </div>
          <div class="waktu"><span><?= e(tgl($h['tanggal'], 'sedang')) ?></span></div>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</div>

<p class="mini redup" style="text-align:center">
  Pengajuan tidak bisa dibatalkan sendiri agar riwayat tetap tercatat.
  Hubungi admin bila ada koreksi.
</p>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
