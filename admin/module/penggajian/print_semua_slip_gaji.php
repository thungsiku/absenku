<?php
/**
 * admin/module/penggajian/print_semua_slip_gaji.php — cetak seluruh slip gaji
 * satu periode dalam satu halaman.
 *
 * Susunan tiap slip sengaja dibuat sama persis dengan print_slip_gaji.php dan
 * dengan tampilan layar di detail_payroll.php — ketiganya memuat baris yang
 * sama lewat _baris_slip.php, jadi angka yang dilihat karyawan dan yang
 * dicetak admin tidak mungkin berbeda.
 *
 * Tiap slip memulai halaman cetak baru lewat break-after, sehingga satu
 * karyawan tidak terpotong di tengah kertas.
 */

wajib_masuk(['Admin']);

$periode = periode_sah(ambil('periode') ?: null);

$daftar = qall(
    "SELECT g.*, k.nama, k.divisi, k.bank, k.rekening
       FROM gaji_rekap g
       LEFT JOIN karyawan k ON k.nip = g.id_karyawan
      WHERE g.periode = ?
      ORDER BY k.divisi, k.nama",
    [$periode]
);

$perusahaan = $licensed ?: 'Logam Mulia';
$total = array_sum(array_map(fn($d) => (int) $d['take_home'], $daftar));
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Semua slip gaji — <?= e(nama_periode($periode)) ?></title>
<link rel="stylesheet" href="<?= url('assets/css/absenku.css') ?>">
<style>
  /* Jangan pakai nama kelas "lembar": di absenku.css itu komponen panel
     geser yang bawaannya visibility:hidden. */
  body { background: #fff; }
  .kertas { max-width: 520px; margin: 0 auto; padding: 24px 20px 40px; }
  .slip + .slip { border-top: 1px dashed var(--line-2); margin-top: 32px; padding-top: 28px; }
  .kop { text-align: center; border-bottom: 2px solid var(--ink); padding-bottom: 10px; margin-bottom: 14px; }
  .kop h1 { font-size: 18px; letter-spacing: .06em; text-transform: uppercase; }
  .kop p  { margin: 4px 0 0; font-size: 12px; color: var(--ink-2); }
  .identitas { display: grid; grid-template-columns: 1fr 1fr; gap: 2px 16px;
               font-size: 12.5px; margin-bottom: 18px; }
  .identitas b { font-weight: 640; }
  .ringkas { border: 1px solid var(--line); border-radius: 12px;
             padding: 14px 16px; margin-bottom: 28px; }
  @media print {
    .kertas { padding: 0; max-width: none; }
    .tanpa-cetak { display: none; }
    .slip { break-after: page; page-break-after: always; }
    .slip:last-child { break-after: auto; page-break-after: auto; }
    .slip + .slip { border-top: 0; margin-top: 0; padding-top: 0; }
  }
</style>
</head>
<body>
<div class="kertas">

  <div class="ringkas tanpa-cetak">
    <div class="baris baris--sela">
      <span class="kecil redup">Periode <?= e(nama_periode($periode)) ?></span>
      <span class="tebal"><?= count($daftar) ?> slip</span>
    </div>
    <div class="baris baris--sela" style="margin-top:6px">
      <span class="kecil redup">Total dibayarkan</span>
      <span class="tebal">Rp <?= rp($total) ?></span>
    </div>
    <div class="aksi-baris" style="margin-top:14px">
      <button class="btn btn--utama btn--lebar" onclick="window.print()">
        Cetak <?= count($daftar) ?> slip
      </button>
      <a class="btn btn--garis" href="?module=penggajian&periode=<?= e($periode) ?>">Kembali</a>
    </div>
    <p class="mini redup" style="margin-top:10px;margin-bottom:0">
      Tiap karyawan dicetak di halaman kertas sendiri.
    </p>
  </div>

<?php if (!$daftar): ?>

  <div class="kosong">
    <h3>Belum ada slip periode <?= e(nama_periode($periode)) ?></h3>
    <p>Buat rekap absensinya dulu, lalu tekan Simpan rekap gaji di halaman Penggajian.</p>
    <a class="btn btn--utama tanpa-cetak"
       href="?module=penggajian&periode=<?= e($periode) ?>">Kembali ke penggajian</a>
  </div>

<?php else: foreach ($daftar as $g):
    require __DIR__ . '/_baris_slip.php';   // mengisi $penerimaan dan $potongan dari $g
?>

  <div class="slip">
    <div class="kop">
      <h1><?= e($perusahaan) ?></h1>
      <p>Slip gaji karyawan — periode <?= e(nama_periode($periode)) ?></p>
    </div>

    <div class="identitas">
      <div>NIP: <b><?= e($g['id_karyawan']) ?></b></div>
      <div>Divisi: <b><?= e($g['divisi'] ?? '') ?></b></div>
      <div>Nama: <b style="text-transform:uppercase"><?= e($g['nama'] ?? $g['id_karyawan']) ?></b></div>
      <div>Dicetak: <b><?= date('d/m/Y H:i') ?></b></div>
      <?php if (!empty($g['bank'])): ?>
        <div>Bank: <b><?= e($g['bank']) ?></b></div>
        <div>Rekening: <b><?= e($g['rekening'] ?? '') ?></b></div>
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
        <div class="mini"><?= e($g['nama'] ?? $g['id_karyawan']) ?></div>
      </div>
      <div style="flex:1">
        <div class="mini redup">Mengetahui</div>
        <div style="border-bottom:1px solid var(--ink);height:52px"></div>
        <div class="mini"><?= e($perusahaan) ?></div>
      </div>
    </div>
  </div>

<?php endforeach; endif; ?>

</div>
</body>
</html>
