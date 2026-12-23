<?php
/**
 * admin/module/penggajian/pdf_gaji.php — Surat Perintah Payroll ke bank.
 *
 * Isi suratnya tetap sama dengan versi lama; yang berubah cara ia dijalankan.
 * Versi lama:
 *   - dibuka langsung sebagai berkas (admin/module/penggajian/pdf_gaji.php),
 *     lalu memanggil include '../../../koneksi.php' sendiri, sehingga ikut
 *     membuka koneksi database kedua dan melewati seluruh pemeriksaan login;
 *   - menempel $_GET['bulan'] langsung ke SQL;
 *   - memakai path gambar relatif ('../../../dist/img/...') yang pecah begitu
 *     halaman dibuka lewat router di admin/?module=...;
 *   - memanggil window.print() otomatis tanpa tombol cadangan, jadi kalau
 *     dialog cetak ditutup tidak ada cara mencetak ulang selain muat ulang.
 *
 * Sekarang halaman ini dibuka lewat ?module=pdf_gaji&periode=MM-YYYY, memakai
 * koneksi dan sesi yang sama dengan halaman lain.
 *
 * Alamat lama ?bulan=MM-YYYY tetap dimengerti.
 */

/* Alamat lama memanggil berkas ini langsung
   (admin/module/penggajian/pdf_gaji.php?bulan=01-2026). Tanpa bootstrap tidak
   ada koneksi, sesi, maupun fungsi bantu, jadi permintaan seperti itu
   dibelokkan ke router — tautan dan bookmark lama tetap hidup. */
if (!function_exists('wajib_masuk')) {
    $p = (string) ($_GET['periode'] ?? $_GET['bulan'] ?? '');
    header('Location: ../../index.php?module=pdf_gaji&periode=' . rawurlencode($p));
    exit;
}

wajib_masuk(['Admin']);

$periode = periode_sah(ambil('periode') ?: ambil('bulan') ?: null);
$bulan   = substr($periode, 0, 2);
$tahun   = substr($periode, 3);

$bulan_id = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',     '04' => 'April',
    '05' => 'Mei',     '06' => 'Juni',     '07' => 'Juli',      '08' => 'Agustus',
    '09' => 'September','10' => 'Oktober', '11' => 'November',  '12' => 'Desember',
];

$bulan_tahun   = $bulan_id[$bulan] . ' ' . $tahun;
$hari_akhir    = (int) date('t', mktime(0, 0, 0, (int) $bulan, 1, (int) $tahun));
$tanggal_surat = $hari_akhir . ' ' . $bulan_id[$bulan] . ' ' . $tahun;
$tanggal_kini  = (int) date('d') . ' ' . $bulan_id[date('m')] . ' ' . date('Y');
$nomor_periode = $bulan . substr($tahun, -2);

$r = q1(
    'SELECT COUNT(*) AS jumlah, COALESCE(SUM(take_home), 0) AS total
       FROM gaji_rekap WHERE periode = ?',
    [$periode]
) ?: ['jumlah' => 0, 'total' => 0];

$jumlah_record = (int) $r['jumlah'];
$total_payroll = (int) $r['total'];

/* Stempel: pakai berkas yang tersimpan di pengaturan bila ada, kalau tidak
   jatuh ke berkas bawaan di dist/img. */
$stempel_db   = trim((string) ($app['stempel'] ?? ''));
$stempel_file = ($stempel_db !== '' && !ctype_digit($stempel_db))
    ? 'dist/img/' . $stempel_db
    : 'dist/img/stempel_logam_mulia.png';
$stempel_path = dirname(__DIR__, 3) . '/' . $stempel_file;
$ada_stempel  = is_file($stempel_path);
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Surat Perintah Payroll — <?= e($bulan_tahun) ?></title>
<style>
  :root { --tinta: #111; --redup: #555; }
  * { box-sizing: border-box; }
  body {
    font-family: Arial, Helvetica, sans-serif;
    color: var(--tinta); background: #fff;
    margin: 0; padding: 24px 20px 64px; line-height: 1.6; font-size: 14px;
  }
  .surat { max-width: 760px; margin: 0 auto; }
  p { margin: 0 0 18px; }
  table.rinci { width: 100%; border-collapse: collapse; margin: 18px 0 24px; }
  table.rinci td { padding: 5px 0; vertical-align: top; line-height: 1.4; }
  table.rinci td:first-child { width: 190px; }
  .ttd { margin-top: 36px; }
  .ttd img { width: 6cm; height: auto; display: block; margin: 6px 0; }
  .alat {
    position: sticky; top: 0; background: #fff; padding: 10px 0 16px;
    margin: -24px 0 18px; border-bottom: 1px solid #ddd;
    display: flex; gap: 10px; align-items: center; flex-wrap: wrap;
  }
  .alat button, .alat a {
    font: inherit; padding: 9px 18px; border-radius: 8px; cursor: pointer;
    text-decoration: none; border: 1px solid #c9c9c9; background: #f5f5f5;
    color: var(--tinta);
  }
  .alat button { background: #1a1d2e; border-color: #1a1d2e; color: #fff; }
  .alat span { color: var(--redup); font-size: 13px; }
  @media print {
    body { padding: 0; }
    .alat { display: none; }
  }
</style>
</head>
<body>
<div class="surat">

  <div class="alat">
    <button type="button" onclick="window.print()">Cetak surat</button>
    <a href="?module=penggajian&periode=<?= e($periode) ?>">Kembali</a>
    <span><?= $jumlah_record ?> rekening · Rp <?= number_format($total_payroll, 0, ',', '.') ?></span>
  </div>

<?php if (!$jumlah_record): ?>

  <p><strong>Belum ada data payroll periode <?= e($bulan_tahun) ?>.</strong></p>
  <p>Hitung dulu gaji karyawan di halaman Penggajian, lalu buka surat ini lagi
     supaya jumlah rekening dan nominalnya terisi.</p>

<?php else: ?>

  <p>Nomor Surat : BM-21100345-<?= e($nomor_periode) ?><br>
  Tanggal &nbsp; &nbsp; &nbsp; &nbsp; : <?= e($tanggal_surat) ?><br>
  Lampiran &nbsp; &nbsp; &nbsp; : 1 (satu) file data</p>

  <p>Kepada Yth:<br>
  PT. Bank Mandiri (Persero) Tbk<br>
  <strong>Branch Makassar KCP</strong><br>
  Makassar Slamet Riyadi<br>
  Jl. Slamet Riyadi No.3, Bulo Gading, Kec. Ujung Pandang,<br>
  Kota Makassar, Sulawesi Selatan 90000</p>

  <p><strong>Perihal : <u>Pembayaran Gaji Bulan <?= e($bulan_tahun) ?> PT. Logam Mulia</u></strong></p>

  <p>Sehubungan dengan diadakannya kerjasama Payroll antara PT. Logam Mulia dan
  PT. Bank Mandiri (Persero) Tbk. Cabang Makassar (Slamet Riyadi) dengan ini
  kami sampaikan data payroll untuk dapat diproses dengan informasi sebagai
  berikut:</p>

  <table class="rinci">
    <tr><td>Bulan Pembayaran</td><td>: <?= e($bulan_tahun) ?></td></tr>
    <tr><td>Tanggal &amp; Jam Proses</td><td>: <?= e($tanggal_kini) ?> (Pukul 11.00)</td></tr>
    <tr><td>Total Rekening Gaji</td><td>: <strong><?= $jumlah_record ?></strong> Record</td></tr>
    <tr><td>Total Nominal</td><td>: Rp. <?= number_format($total_payroll, 0, ',', '.') ?>,00</td></tr>
    <tr><td>Beban Rekening</td><td>: <strong><?= e($rekening_pemilik) ?></strong></td></tr>
    <tr><td>Keterangan</td><td>: Pembayaran Gaji Bulan <?= e($bulan_tahun) ?> <strong>PT. Logam Mulia</strong></td></tr>
  </table>

  <p>Data dimaksud telah kami periksa dan diyakini kebenarannya. Apabila
  terdapat kesalahan data yang kami sampaikan, sepenuhnya menjadi tanggung
  jawab kami.</p>

  <p>Demikian kami sampaikan, atas perhatian dan kerjasamanya diucapkan terima
  kasih.</p>

  <div class="ttd">
    <p>PT. Logam Mulia<br>
    <?php if ($ada_stempel): ?>
      <img src="<?= e(url($stempel_file)) ?>" alt="Stempel PT. Logam Mulia">
    <?php else: ?>
      <span style="display:block;height:2.6cm"></span>
    <?php endif; ?>
    <u>Mannix Suwandi J.</u><br>
    Pimpinan</p>
  </div>

<?php endif; ?>

</div>

<script>
  /* Dialog cetak dibuka otomatis, tapi tombol "Cetak surat" di atas tetap ada
     supaya bisa mencetak ulang tanpa memuat ulang halaman. */
  window.addEventListener('load', function () {
    if (<?= $jumlah_record ? 'true' : 'false' ?>) { setTimeout(function () { window.print(); }, 350); }
  });
</script>
</body>
</html>
