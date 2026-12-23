<?php
/**
 * Hub pengajuan — pintu masuk off/on day, cuti, target.
 */

wajib_masuk(['Karyawan']);

$nip     = nip();
$periode = date('m-Y');

$n_off = (int) qval(
    "SELECT COUNT(*) FROM absen_log WHERE id_karyawan = ? AND periode = ? AND keterangan = 'Offday'",
    [$nip, $periode], 0
);
$n_on = (int) qval(
    "SELECT COUNT(*) FROM absen_log WHERE id_karyawan = ? AND periode = ? AND keterangan = 'Onday'",
    [$nip, $periode], 0
);
$n_on_pending = (int) qval(
    "SELECT COUNT(*) FROM onday_temp WHERE id_karyawan = ? AND status = 'Pending'",
    [$nip], 0
);
$n_cuti = (int) qval(
    "SELECT COUNT(*) FROM (
        SELECT 1 FROM permohonan_cuti WHERE id_karyawan = ? AND status = 'Pending'
         GROUP BY jenis_pengajuan, tgl_mulai, tgl_selesai
     ) x",
    [$nip], 0
);
$n_target = (int) qval(
    "SELECT COUNT(*) FROM target WHERE nip = ? AND bulan = ? AND status = 'Pending'",
    [$nip, $periode], 0
);
$sisa_pinjam = pinjaman_sisa_total($nip);


$judul = 'Pengajuan';
$balik = ''; // tab footer
require __DIR__ . '/../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-isi">
    <p class="kecil redup" style="margin:0">
      Semua pengajuan di satu tempat. Yang perlu persetujuan admin akan muncul di Notifikasi.
    </p>
  </div>
</div>

<div class="panel">
  <div class="panel-kepala"><h3>Pilih jenis pengajuan</h3></div>
  <div class="panel-isi panel-isi--rapat">
    <div class="menu-list">
    <?php
    $items = [
      [
        'href'  => '?module=ajukan_spesial&key=off&periode=' . urlencode($periode),
        'ikon'  => 'kalender',
        'warna' => 'ico--biru',
        'judul' => 'Off day',
        'ket'   => $n_off ? "$n_off hari bulan ini" : 'Pilih hari libur mingguan',
        'badge' => '',
      ],
      [
        'href'  => '?module=ajukan_spesial&key=on&periode=' . urlencode($periode),
        'ikon'  => 'masuk-kerja',
        'warna' => 'ico--hijau',
        'judul' => 'On day',
        'ket'   => $n_on_pending ? "$n_on_pending menunggu" : ($n_on ? "$n_on disetujui" : 'Masuk di hari off day'),
        'badge' => $n_on_pending ? (string) $n_on_pending : '',
      ],
      [
        'href'  => '?module=cuti',
        'ikon'  => 'pesawat',
        'warna' => 'ico--oranye',
        'judul' => 'Cuti, izin, sakit',
        'ket'   => $n_cuti ? "$n_cuti menunggu persetujuan" : 'Ajukan cuti / izin / sakit',
        'badge' => $n_cuti ? (string) $n_cuti : '',
      ],
      [
        'href'  => '?module=target&periode=' . urlencode($periode),
        'ikon'  => 'grafik',
        'warna' => 'ico--ungu',
        'judul' => 'Target',
        'ket'   => $n_target ? "$n_target menunggu" : 'Ajukan target + bukti',
        'badge' => $n_target ? (string) $n_target : '',
      ],
      [
        'href'  => '?module=ajukan_pinjaman',
        'ikon'  => 'kartu',
        'warna' => 'ico--pink',
        'judul' => 'Pinjaman',
        'ket'   => $sisa_pinjam > 0 ? ('Sisa Rp ' . rp($sisa_pinjam) . ' · ajukan / lihat') : 'Ajukan pinjaman baru',
        'badge' => '',
      ],
    ];
    foreach ($items as $it):
    ?>
      <a class="menu-row" href="<?= e($it['href']) ?>">
        <span class="menu-ico <?= e($it['warna']) ?>"><?= ikon($it['ikon']) ?></span>
        <span class="menu-teks">
          <b><?= e($it['judul']) ?></b>
          <small><?= e($it['ket']) ?></small>
        </span>
        <?php if ($it['badge'] !== ''): ?>
          <span class="status status--tunggu"><?= e($it['badge']) ?></span>
        <?php else: ?>
          <?= ikon('maju', 'ikon menu-chev') ?>
        <?php endif; ?>
      </a>
    <?php endforeach; ?>
    </div>
  </div>
</div>


<?php require __DIR__ . '/../../layout/kaki.php'; ?>
