<?php
/**
 * admin/module/penggajian/detail_payroll.php — slip gaji satu karyawan.
 *
 * Seluruh baris ditampilkan termasuk yang nol, dan nominalnya ikut ditulis
 * dengan huruf — keduanya ada di slip lama dan memang berguna.
 */

wajib_masuk(['Admin', 'Karyawan']);

$nip     = ambil('id') ?: ambil('nip') ?: nip();
$periode = periode_sah(ambil('periode') ?: null);
wajib_pemilik($nip);

$k = q1('SELECT * FROM karyawan WHERE nip = ? LIMIT 1', [$nip]);
$g = q1('SELECT * FROM gaji_rekap WHERE id_karyawan = ? AND periode = ? LIMIT 1', [$nip, $periode]);

if (!$k) gagal(404, 'Karyawan tidak ditemukan.');

if (!$g) {
    $judul = 'Slip gaji';
    $balik = '?module=penggajian&periode=' . urlencode($periode);
    require __DIR__ . '/../../../layout/kepala.php';
    echo '<div class="panel"><div class="kosong">'
       . '<h3>Gaji ' . e($k['nama']) . ' belum dihitung</h3>'
       . '<p>Periode ' . e(nama_periode($periode)) . ' belum punya slip. '
       . 'Buat rekap absensinya dulu, lalu tekan Simpan rekap gaji.</p>'
       . '<a class="btn btn--utama" href="?module=penggajian&periode=' . e($periode) . '">'
       . 'Kembali ke penggajian</a></div></div>';
    require __DIR__ . '/../../../layout/kaki.php';
    return;
}

$rekap  = q1('SELECT * FROM absen_rekap WHERE id_karyawan = ? AND periode = ? LIMIT 1', [$nip, $periode]);
$master = q1('SELECT * FROM gaji_master WHERE id_karyawan = ? LIMIT 1', [$nip]);

require __DIR__ . '/_baris_slip.php';

$judul = 'Slip ' . nama_periode($periode);
$balik = peran() === 'Karyawan'
       ? '?module=penggajian'
       : '?module=penggajian&periode=' . urlencode($periode);
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-isi" style="text-align:center">
    <div class="kecil redup">Diterima bersih</div>
    <div class="tebal" style="font-size:30px;letter-spacing:-.02em;margin:2px 0">
      Rp <?= rp($g['take_home']) ?>
    </div>
    <div class="mini redup" style="font-style:italic;text-transform:capitalize">
      <?= e(terbilang($g['take_home'])) ?>
    </div>
  </div>
  <div class="panel-kaki">
    <div class="data" style="font-size:13px">
      <div><span class="kunci">Nama</span><span class="nilai"><?= e($k['nama']) ?></span></div>
      <div><span class="kunci">NIP</span><span class="nilai"><?= e($k['nip']) ?></span></div>
      <div><span class="kunci">Divisi</span><span class="nilai"><?= e($k['divisi']) ?></span></div>
      <div><span class="kunci">Periode</span><span class="nilai"><?= e(nama_periode($periode)) ?></span></div>
      <?php if ($k['bank']): ?>
        <div><span class="kunci">Rekening</span>
             <span class="nilai"><?= e($k['bank']) ?> <?= e($k['rekening']) ?></span></div>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="panel">
  <div class="panel-kepala"><h3>Penerimaan</h3></div>
  <div class="panel-isi">
    <table class="rincian"><tbody>
      <?php foreach ($penerimaan as $label => $nilai): ?>
        <tr>
          <td<?= $nilai === 0 ? ' class="redup-2"' : '' ?>><?= e($label) ?></td>
          <td<?= $nilai === 0 ? ' class="redup-2"' : '' ?>>Rp <?= rp($nilai) ?></td>
        </tr>
      <?php endforeach; ?>
      <tr class="jumlah"><td>Total penerimaan</td><td>Rp <?= rp($g['sub_penerimaan']) ?></td></tr>
    </tbody></table>
  </div>
</div>

<div class="panel">
  <div class="panel-kepala"><h3>Potongan</h3></div>
  <div class="panel-isi">
    <table class="rincian"><tbody>
      <?php foreach ($potongan as $label => $nilai): ?>
        <tr class="<?= $nilai ? 'potongan' : '' ?>">
          <td<?= $nilai === 0 ? ' class="redup-2"' : '' ?>><?= e($label) ?></td>
          <td<?= $nilai === 0 ? ' class="redup-2"' : '' ?>><?= $nilai ? '−' : '' ?>Rp <?= rp($nilai) ?></td>
        </tr>
      <?php endforeach; ?>
      <tr class="jumlah"><td>Total potongan</td><td>−Rp <?= rp($g['sub_potongan']) ?></td></tr>
    </tbody></table>

    <?php if ((int) $g['sisa_pinjaman'] > 0): ?>
      <p class="mini redup" style="margin-top:var(--s3)">
        Sisa pinjaman setelah potongan periode ini: Rp <?= rp($g['sisa_pinjaman']) ?>.
      </p>
    <?php endif; ?>
  </div>
</div>

<div class="aksi-baris">
  <a class="btn btn--utama btn--lebar" target="_blank" rel="noopener"
     href="?module=print_slip_gaji&id=<?= e($nip) ?>&periode=<?= e($periode) ?>">
    <?= ikon('cetak') ?> Cetak Slip
  </a>
</div>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
