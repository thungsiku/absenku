<?php
/**
 * karyawan/module/cuti/cuti.php — pengajuan + riwayat Cuti / Izin / Sakit.
 * Indikator & daftar mengikuti periode bulan-tahun yang dipilih.
 */

wajib_masuk(['Karyawan']);

$nip = nip();
$periode = periode_sah(ambil('periode') ?: date('m-Y'));
[$bln, $thn] = explode('-', $periode);
$jenis = ambil('jenis');
if (!in_array($jenis, ['Cuti', 'Izin', 'Sakit', ''], true)) {
    $jenis = '';
}

$tgl_awal  = sprintf('%s-%s-01', $thn, $bln);
$tgl_akhir = date('Y-m-t', strtotime($tgl_awal));

$where  = 'id_karyawan = ? AND tgl_mulai <= ? AND tgl_selesai >= ?';
$params = [$nip, $tgl_akhir, $tgl_awal];
if ($jenis !== '') {
    $where .= ' AND jenis_pengajuan = ?';
    $params[] = $jenis;
}

$daftar = qall(
    "SELECT MIN(id) AS id, jenis_pengajuan, tgl_mulai, tgl_selesai,
            MIN(keperluan) AS keperluan, MIN(status) AS status,
            COUNT(*) AS jumlah_hari
       FROM permohonan_cuti
      WHERE $where
      GROUP BY jenis_pengajuan, tgl_mulai, tgl_selesai
      ORDER BY tgl_mulai DESC",
    $params
);

/* Rekap di periode terpilih */
$semua = qall(
    "SELECT jenis_pengajuan, status, COUNT(*) AS jumlah_hari
       FROM permohonan_cuti
      WHERE id_karyawan = ? AND tgl_mulai <= ? AND tgl_selesai >= ?
      GROUP BY jenis_pengajuan, tgl_mulai, tgl_selesai, status",
    [$nip, $tgl_akhir, $tgl_awal]
);
$rekap = ['Cuti' => 0, 'Izin' => 0, 'Sakit' => 0];
$pending_j = ['Cuti' => 0, 'Izin' => 0, 'Sakit' => 0];
foreach ($semua as $d) {
    $j = $d['jenis_pengajuan'];
    if (!isset($rekap[$j])) continue;
    if ($d['status'] === 'Diterima') {
        $rekap[$j] += (int) $d['jumlah_hari'];
    } elseif ($d['status'] === 'Pending' || $d['status'] === '') {
        $pending_j[$j] += (int) $d['jumlah_hari'];
    }
}

$judul = $jenis !== '' ? $jenis : 'Sakit, izin, cuti';
$balik = '?module=pengajuan';
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel" style="margin-bottom:var(--s3)">
  <div class="panel-isi">
    <div class="baris baris--sela">
      <div>
        <div class="kecil redup">Periode</div>
        <div class="tebal"><?= e(nama_periode($periode)) ?></div>
      </div>
      <?= html_pilih_periode($periode) ?>
    </div>
  </div>
</div>

<a class="btn btn--utama btn--lebar" href="?module=buat_permohonan_cuti"
   style="margin-bottom:var(--s4)">
  <?= ikon('tambah') ?> Buat pengajuan baru
</a>

<div class="deret-stat deret-stat--tiga">
  <?php foreach (['Cuti', 'Izin', 'Sakit'] as $j): ?>
    <a class="stat" href="?module=cuti&periode=<?= e($periode) ?>&jenis=<?= e($j) ?>"
       style="text-decoration:none;color:inherit">
      <div class="stat-label"><?= $j ?></div>
      <div class="stat-nilai"><?= (int) $rekap[$j] ?></div>
      <div class="mini redup">
        diterima
        <?php if ($pending_j[$j]): ?>
          · <?= (int) $pending_j[$j] ?> pending
        <?php endif; ?>
      </div>
    </a>
  <?php endforeach; ?>
</div>

<?php if ($jenis !== ''): ?>
  <p class="mini redup" style="margin:var(--s2) 0 var(--s3)">
    Filter: <strong><?= e($jenis) ?></strong>
    · <a href="?module=cuti&periode=<?= e($periode) ?>">Tampilkan semua</a>
  </p>
<?php endif; ?>

<div class="panel">
  <div class="panel-kepala"><h3>Pengajuan <?= e(nama_periode($periode)) ?></h3></div>
  <?php if (!$daftar): ?>
    <div class="kosong"><p>Belum ada pengajuan di periode ini.</p></div>
  <?php else: ?>
    <div class="panel-isi panel-isi--rapat">
      <?php foreach ($daftar as $d):
        $st = $d['status'] ?: 'Pending';
        $kls = $st === 'Diterima' ? 'hadir' : ($st === 'Ditolak' ? 'alpha' : 'tunggu');
      ?>
        <a class="baris" href="?module=detail_cuti&id=<?= (int) $d['id'] ?>"
           style="padding:var(--s3) var(--s4);border-bottom:1px solid var(--line);
                  color:inherit;text-decoration:none">
          <span style="flex:1;min-width:0">
            <span class="tebal" style="display:block"><?= e($d['jenis_pengajuan']) ?> · <?= (int)$d['jumlah_hari'] ?> hari</span>
            <span class="mini redup">
              <?= e(tgl($d['tgl_mulai'], 'sedang')) ?>
              <?php if ($d['tgl_mulai'] !== $d['tgl_selesai']): ?>
                – <?= e(tgl($d['tgl_selesai'], 'sedang')) ?>
              <?php endif; ?>
              · <?= e($d['keperluan'] ?: '—') ?>
            </span>
          </span>
          <span class="status status--<?= e($kls) ?>"><?= e($st) ?></span>
          <?= ikon('maju', 'ikon') ?>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
