<?php
/**
 * karyawan/module/penggajian/rekap_gaji.php
 *
 * Karyawan menekan "Rekap gaji" → sistem:
 *   1. Hitung rekap absensi bulan ini dari absen_log
 *   2. Simpan ke absen_rekap
 *   3. Hitung & simpan gaji_rekap (jika master gaji sudah diisi admin)
 *   4. Tampilkan ringkasan / arahkan ke slip
 */

wajib_masuk(['Karyawan']);

$nip     = nip();
$periode = periode_sah(ambil('periode') ?: null);

// --- Proses saat POST -------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();
    $periode = periode_sah(kirim('periode'));

    $hasil = hitung_rekap_absen($nip, $periode);
    simpan_rekap_absen($nip, $periode, $hasil['rekap']);

    $gaji = proses_gaji($nip, $periode);
    if ($gaji['ok']) {
        catat_jejak('rekap_gaji', $nip, 'periode=' . $periode . ' ' . $gaji['pesan']);
        kabar('Rekap absensi & gaji ' . nama_periode($periode) . ' berhasil. '
            . $gaji['pesan'], 'sukses');
        pergi('?module=detail_payroll&periode=' . urlencode($periode));
    }

    // Rekap absen OK tapi gaji gagal (biasanya master belum ada)
    kabar('Rekap absensi disimpan. Gaji: ' . $gaji['pesan'], 'awas');
    pergi('?module=rekap_gaji&periode=' . urlencode($periode));
}

// --- Tampilan ---------------------------------------------------------------
$hasil = hitung_rekap_absen($nip, $periode);
$r     = $hasil['rekap'];
$master = q1('SELECT gapok, umakan, hari_kerja FROM gaji_master WHERE id_karyawan = ? LIMIT 1', [$nip]);
$slip   = q1('SELECT * FROM gaji_rekap WHERE id_karyawan = ? AND periode = ? LIMIT 1', [$nip, $periode]);
$rekap_db = q1('SELECT id FROM absen_rekap WHERE id_karyawan = ? AND periode = ? LIMIT 1', [$nip, $periode]);

$judul = 'Rekap gaji';
$balik = '?module=penggajian';
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-isi">
    <div class="baris baris--sela">
      <div>
        <div class="tebal"><?= e(nama_periode($periode)) ?></div>
        <div class="kecil redup">Hitung ulang dari data absensi Anda</div>
      </div>
      <?= html_pilih_periode($periode) ?>
    </div>
  </div>
</div>

<div class="deret-stat">
  <div class="stat"><div class="stat-label">Hadir</div><div class="stat-nilai"><?= (int)$r['hadir'] ?></div></div>
  <div class="stat"><div class="stat-label">On day</div><div class="stat-nilai"><?= (int)$r['total_on_day'] ?></div></div>
  <div class="stat"><div class="stat-label">Off day</div><div class="stat-nilai"><?= (int)$r['total_off_day'] ?></div></div>
  <div class="stat<?= $r['mangkir'] ? ' stat--kurang' : '' ?>">
    <div class="stat-label">Mangkir</div><div class="stat-nilai"><?= (int)$r['mangkir'] ?></div>
  </div>
  <div class="stat"><div class="stat-label">Sakit</div><div class="stat-nilai"><?= (int)$r['sakit'] ?></div></div>
  <div class="stat"><div class="stat-label">Izin/Cuti</div>
    <div class="stat-nilai"><?= (int)$r['izin'] + (int)$r['cuti'] ?></div></div>
  <div class="stat"><div class="stat-label">Target</div><div class="stat-nilai"><?= (int)$r['jumlah_target'] ?></div></div>
  <div class="stat"><div class="stat-label">Lembur</div>
    <div class="stat-nilai uang">Rp <?= rp($r['nominal_overtime']) ?></div></div>
</div>

<div class="panel">
  <div class="panel-kepala"><h3>Potongan dari absensi</h3></div>
  <div class="panel-isi"><div class="data">
    <div><span class="kunci">Telat</span><span class="nilai">Rp <?= rp($r['nominal_terlambat']) ?></span></div>
    <div><span class="kunci">Pulang cepat</span><span class="nilai">Rp <?= rp($r['nominal_pulang_cepat']) ?></span></div>
  </div></div>
</div>

<?php if (!$master): ?>
  <div class="pesan pesan--awas">
    <?= ikon('info') ?>
    <span>Master gaji Anda belum diisi admin. Rekap absensi tetap bisa disimpan,
          tapi nominal gaji belum bisa dihitung.</span>
  </div>
<?php else: ?>
  <div class="panel">
    <div class="panel-kepala"><h3>Master gaji</h3></div>
    <div class="panel-isi"><div class="data">
      <div><span class="kunci">Upah harian</span><span class="nilai">Rp <?= rp($master['gapok']) ?></span></div>
      <div><span class="kunci">Uang makan / hari</span><span class="nilai">Rp <?= rp($master['umakan']) ?></span></div>
      <div><span class="kunci">Hari kerja standar</span><span class="nilai"><?= (int)$master['hari_kerja'] ?> hari</span></div>
    </div></div>
  </div>
<?php endif; ?>

<?php if ($slip): ?>
  <div class="panel">
    <div class="panel-isi">
      <div class="kecil redup">Slip terakhir tersimpan</div>
      <div class="tebal" style="font-size:22px;margin:4px 0 var(--s3)">
        Rp <?= e(rp($slip['take_home'])) ?>
      </div>
      <a class="btn btn--garis btn--lebar" href="?module=detail_payroll&periode=<?= e($periode) ?>">
        Lihat rincian slip
      </a>
    </div>
  </div>
<?php endif; ?>

<form method="post">
  <?= csrf_field() ?>
  <input type="hidden" name="periode" value="<?= e($periode) ?>">
  <button type="submit" class="btn btn--utama btn--lebar btn--tinggi"
          <?= $r['proses'] ? 'data-tanya="Masih ada ' . (int)$r['proses'] . ' hari berstatus Proses. Lanjut rekap?"' : '' ?>>
    <?= ikon('centang') ?>
    <?= $slip || $rekap_db ? 'Hitung ulang rekap & gaji' : 'Rekap & proses gaji' ?>
  </button>
</form>

<p class="mini redup" style="text-align:center;margin-top:var(--s3)">
  Tombol ini menghitung ulang dari absensi Anda, menyimpan rekap, lalu memproses slip gaji.
</p>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
