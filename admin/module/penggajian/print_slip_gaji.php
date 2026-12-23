<?php
/**
 * admin/module/penggajian/print_slip_gaji.php — slip gaji siap cetak.
 *
 * Mengikuti susunan slip lama: kop perusahaan, blok identitas, dua kolom
 * penerimaan dan potongan dengan seluruh baris, nominal dalam huruf, dan
 * dua ruang tanda tangan.
 */

wajib_masuk(['Admin', 'Karyawan']);

$nip     = ambil('id') ?: ambil('nip') ?: nip();
$periode = periode_sah(ambil('periode') ?: null);
wajib_pemilik($nip);

$k = q1('SELECT * FROM karyawan WHERE nip = ? LIMIT 1', [$nip]);
$g = q1('SELECT * FROM gaji_rekap WHERE id_karyawan = ? AND periode = ? LIMIT 1', [$nip, $periode]);

if (!$k) gagal(404, 'Karyawan tidak ditemukan.');
if (!$g) gagal(404, 'Slip gaji periode ' . nama_periode($periode) . ' belum tersedia.');

require __DIR__ . '/_baris_slip.php';
$perusahaan = $licensed ?: 'Logam Mulia';
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Slip gaji <?= e($k['nama']) ?> — <?= e(nama_periode($periode)) ?></title>
<link rel="stylesheet" href="<?= url('assets/css/absenku.css') ?>">
<style>
  /* Jangan pakai nama kelas "lembar": di absenku.css itu komponen panel
     geser yang bawaannya visibility:hidden, jadi seluruh slip ikut hilang. */
  body { background: #fff; }
  .kertas { max-width: 520px; margin: 0 auto; padding: 24px 20px 56px; }
  .kop { text-align: center; border-bottom: 2px solid var(--ink); padding-bottom: 10px; margin-bottom: 14px; }
  .kop h1 { font-size: 18px; letter-spacing: .06em; text-transform: uppercase; }
  .kop p  { margin: 4px 0 0; font-size: 12px; color: var(--ink-2); }
  .identitas { display: grid; grid-template-columns: 1fr 1fr; gap: 2px 16px;
               font-size: 12.5px; margin-bottom: 18px; }
  .identitas b { font-weight: 640; }
  @media print { .kertas { padding: 0; max-width: none; } .tanpa-cetak { display: none; } }
</style>
</head>
<body>
<div class="kertas">

  <div class="kop">
    <h1><?= e($perusahaan) ?></h1>
    <p>Slip gaji karyawan — periode <?= e(nama_periode($periode)) ?></p>
  </div>

  <div class="identitas">
    <div>NIP: <b><?= e($k['nip']) ?></b></div>
    <div>Divisi: <b><?= e($k['divisi']) ?></b></div>
    <div>Nama: <b style="text-transform:uppercase"><?= e($k['nama']) ?></b></div>
    <div>Dicetak: <b><?= date('d/m/Y H:i') ?></b></div>
    <?php if ($k['bank']): ?>
      <div>Bank: <b><?= e($k['bank']) ?></b></div>
      <div>Rekening: <b><?= e($k['rekening']) ?></b></div>
    <?php endif; ?>
  </div>

  <table class="rincian" style="margin-bottom:16px">
    <caption>Penerimaan (+)</caption>
    <tbody>
      <?php foreach ($penerimaan as $label => $nilai): ?>
        <tr><td><?= e($label) ?></td><td>Rp <?= rp($nilai) ?></td></tr>
      <?php endforeach; ?>
      <tr class="jumlah"><td>Total penerimaan</td><td>Rp <?= rp($g['sub_penerimaan']) ?></td></tr>
    </tbody>
  </table>

  <table class="rincian" style="margin-bottom:16px">
    <caption>Potongan (−)</caption>
    <tbody>
      <?php foreach ($potongan as $label => $nilai): ?>
        <tr><td><?= e($label) ?></td><td><?= $nilai ? '−' : '' ?>Rp <?= rp($nilai) ?></td></tr>
      <?php endforeach; ?>
      <tr class="jumlah"><td>Total potongan</td><td>Rp <?= rp($g['sub_potongan']) ?></td></tr>
    </tbody>
  </table>

  <table class="rincian" style="margin-bottom:8px">
    <tbody>
      <tr class="jumlah" style="font-size:18px">
        <td>Diterima bersih</td><td>Rp <?= rp($g['take_home']) ?></td>
      </tr>
    </tbody>
  </table>

  <p style="font-size:12px;font-style:italic;text-transform:capitalize;
            color:var(--ink-2);margin-bottom:28px">
    Terbilang: <?= e(terbilang($g['take_home'])) ?>
  </p>

  <?php if ((int) $g['sisa_pinjaman'] > 0): ?>
    <p class="mini redup" style="margin-top:-20px;margin-bottom:24px">
      Sisa pinjaman setelah potongan periode ini: Rp <?= rp($g['sisa_pinjaman']) ?>.
    </p>
  <?php endif; ?>

  <div class="baris" style="align-items:flex-end;gap:32px">
    <div style="flex:1">
      <div class="mini redup">Diterima oleh</div>
      <div style="border-bottom:1px solid var(--ink);height:52px"></div>
      <div class="mini"><?= e($k['nama']) ?></div>
    </div>
    <div style="flex:1">
      <div class="mini redup">Mengetahui</div>
      <div style="border-bottom:1px solid var(--ink);height:52px"></div>
      <div class="mini"><?= e($perusahaan) ?></div>
    </div>
  </div>

  <div class="aksi-baris tanpa-cetak" style="margin-top:28px">
    <button class="btn btn--utama btn--lebar" onclick="window.print()">
      Cetak slip
    </button>
    <a class="btn btn--garis"
       href="?module=detail_payroll&id=<?= e($nip) ?>&periode=<?= e($periode) ?>">Kembali</a>
  </div>
</div>
</body>
</html>
