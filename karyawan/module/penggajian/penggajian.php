<?php
/**
 * karyawan/module/penggajian/penggajian.php — daftar slip gaji saya.
 */

wajib_masuk(['Karyawan']);

$nip   = nip();
$tahun = preg_match('/^\d{4}$/', ambil('tahun')) ? ambil('tahun') : date('Y');

$slip = qall(
    "SELECT * FROM gaji_rekap
      WHERE id_karyawan = ? AND SUBSTRING(periode, 4, 4) = ?
      ORDER BY CAST(SUBSTRING(periode, 1, 2) AS UNSIGNED) DESC",
    [$nip, $tahun]
);

$tahun_ada = qall(
    'SELECT DISTINCT SUBSTRING(periode, 4, 4) AS th FROM gaji_rekap
      WHERE id_karyawan = ? ORDER BY th DESC',
    [$nip]
);

$total_tahun = array_sum(array_map(fn($s) => (int) $s['take_home'], $slip));

$judul = 'Gaji';
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-isi">
    <div class="baris baris--sela">
      <div>
        <div class="kecil redup">Total diterima <?= e($tahun) ?></div>
        <div class="tebal" style="font-size:22px">Rp <?= rp($total_tahun) ?></div>
      </div>
      <?= html_pilih_tahun($tahun, 'penggajian') ?>
    </div>
  </div>
</div>

<a class="btn btn--utama btn--lebar" href="?module=rekap_gaji&periode=<?= e(date('m-Y')) ?>"
   style="margin-bottom:var(--s4)">
  <?= ikon('daftar') ?> Rekap & proses gaji bulan ini
</a>

<div class="panel">
  <div class="panel-kepala"><h3>Slip per bulan / log gaji</h3></div>

  <?php if (!$slip): ?>
    <div class="kosong">
      <h3>Belum ada slip gaji <?= e($tahun) ?></h3>
      <p>Slip muncul setelah admin menutup rekap absensi dan menghitung gaji
         periode tersebut.</p>
    </div>
  <?php else: ?>
    <div class="panel-isi panel-isi--rapat">
      <?php foreach ($slip as $s): ?>
        <a class="baris" href="?module=detail_payroll&periode=<?= e($s['periode']) ?>"
           style="padding:var(--s3) var(--s4);border-bottom:1px solid var(--line);
                  color:inherit;text-decoration:none">
          <span style="flex:1">
            <span class="tebal" style="display:block"><?= e(nama_periode($s['periode'])) ?></span>
            <?php if ((int) $s['bonus_tahunan'] > 0): ?>
              <span class="mini" style="color:var(--brass)">termasuk bonus tahunan</span>
            <?php elseif ((int) $s['sub_potongan'] > 0): ?>
              <span class="mini redup">potongan Rp <?= rp($s['sub_potongan']) ?></span>
            <?php endif; ?>
          </span>
          <span class="tebal">Rp <?= rp($s['take_home']) ?></span>
          <?= ikon('maju', 'ikon') ?>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
