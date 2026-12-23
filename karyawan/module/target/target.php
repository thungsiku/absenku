<?php
/**
 * karyawan/module/target/target.php — daftar target saya.
 *
 * Versi lama menyaring dengan MONTH(tanggal)/YEAR(tanggal), yang mengabaikan
 * index dan memaksa pemindaian seluruh 1.086 baris. Kini memakai kolom
 * `bulan` yang memang berisi periode MM-YYYY.
 */

wajib_masuk(['Karyawan']);

$nip     = nip();
$periode = periode_sah(ambil('periode') ?: null);

$daftar = qall(
    'SELECT * FROM target WHERE nip = ? AND bulan = ? ORDER BY tanggal DESC, id DESC',
    [$nip, $periode]
);

$disetujui = count(array_filter($daftar, fn($t) => $t['status'] === 'Disetujui'));
$menunggu  = count(array_filter($daftar, fn($t) => $t['status'] === 'Pending'));
$ditolak   = count(array_filter($daftar, fn($t) => $t['status'] === 'Ditolak'));
$nilai     = wa_bonus_target($nip);   // sama dengan WA & payroll

/* Riwayat periode lain (bukan bulan yang sedang dibuka) */
$riwayat = qall(
    "SELECT * FROM target
      WHERE nip = ? AND bulan <> ?
      ORDER BY tanggal DESC, id DESC
      LIMIT 40",
    [$nip, $periode]
);
$riwayat_periode = [];
foreach ($riwayat as $target_riwayat) {
    $bulan_riwayat = (string) ($target_riwayat['bulan'] ?? '');
    $riwayat_periode[$bulan_riwayat][] = $target_riwayat;
}

$judul = 'Target';
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-isi">
    <div class="baris baris--sela">
      <div>
        <div class="tebal"><?= e(nama_periode($periode)) ?></div>
        <div class="kecil redup"><?= count($daftar) ?> pengajuan</div>
      </div>
      <?= html_pilih_periode($periode) ?>
    </div>
  </div>
</div>

<div class="deret-stat deret-stat--tiga">
  <div class="stat"><div class="stat-label">Disetujui</div>
    <div class="stat-nilai"><?= $disetujui ?></div></div>
  <div class="stat"><div class="stat-label">Menunggu</div>
    <div class="stat-nilai<?= $menunggu ? ' stat--sorot' : '' ?>"><?= $menunggu ?></div></div>
  <div class="stat"><div class="stat-label">Perkiraan</div>
    <div class="stat-nilai uang">Rp <?= rp($disetujui * $nilai) ?></div></div>
</div>

<a class="btn btn--utama btn--lebar" href="?module=tambah_target&periode=<?= e($periode) ?>"
   style="margin-bottom:var(--s4)">
  <?= ikon('tambah') ?> Ajukan target
</a>

<div class="panel">
  <div class="panel-kepala">
    <h3>Target periode ini · <?= e(nama_periode($periode)) ?></h3>
  </div>
  <?php if (!$daftar): ?>
    <div class="kosong">
      <h3>Belum ada target bulan ini</h3>
      <p>Ajukan target dengan melampirkan foto buktinya. Admin akan memeriksa
         lalu menyetujui atau menolaknya.</p>
    </div>
  <?php else: ?>
    <div class="panel-isi panel-isi--rapat">
      <?php foreach ($daftar as $t):
        $kelas = ((($t['status']) === 'Disetujui') ? ('hadir') : ((($t['status']) === 'Ditolak') ? ('alpha') : ('tunggu')));
      ?>
        <div class="baris" style="padding:var(--s3) var(--s4);border-bottom:1px solid var(--line)">
          <?php if ($t['bukti']): ?>
            <img src="<?= url('dist/img/' . rawurlencode($t['bukti'])) ?>" alt="" loading="lazy"
                 width="44" height="44"
                 style="border-radius:var(--r-kecil);object-fit:cover;background:var(--surface-sub)">
          <?php endif; ?>

          <span style="flex:1;min-width:0">
            <span class="tebal" style="display:block"><?= e(tgl($t['tanggal'], 'sedang')) ?></span>
            <span class="mini redup" style="display:block;overflow:hidden;
                  text-overflow:ellipsis;white-space:nowrap">
              <?= e($t['keterangan'] ?: 'Tanpa keterangan') ?>
            </span>
          </span>

          <span style="text-align:right">
            <span class="status status--<?= $kelas ?>"><?= e($t['status']) ?></span>
            <?php if ((int) $t['nominal'] > 0): ?>
              <span class="mini tebal" style="display:block;margin-top:2px">Rp <?= rp($t['nominal']) ?></span>
            <?php elseif ($t['status'] === 'Pending' && $nilai > 0): ?>
              <span class="mini redup" style="display:block;margin-top:2px">bonus Rp <?= rp($nilai) ?></span>
            <?php endif; ?>
          </span>

          
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php if (!$riwayat): ?>
  <div class="panel">
    <div class="panel-kepala"><h3>Riwayat periode lain</h3></div>
    <div class="kosong"><p>Belum ada target di bulan lain.</p></div>
  </div>
<?php else: ?>
  <details class="panel panel--riwayat-target">
    <summary class="panel-kepala panel-kepala--riwayat-target">
      <div class="riwayat-target-ringkasan-teks">
        <h3>Riwayat periode lain</h3>
        <span class="mini redup"><?= count($riwayat) ?> target dari <?= count($riwayat_periode) ?> periode</span>
      </div>
    </summary>
    <div class="panel-isi panel-isi--rapat">
      <?php foreach ($riwayat_periode as $bulan_riwayat => $daftar_periode): ?>
        <section class="riwayat-target-periode">
          <div class="riwayat-target-periode-kepala">
            <h4><?= e(nama_periode($bulan_riwayat)) ?></h4>
            <span><?= count($daftar_periode) ?> target</span>
          </div>
          <?php foreach ($daftar_periode as $t):
            $kelas = ((($t['status']) === 'Disetujui') ? ('hadir') : ((($t['status']) === 'Ditolak') ? ('alpha') : ('tunggu')));
          ?>
            <div class="baris" style="padding:var(--s3) var(--s4);border-bottom:1px solid var(--line)">
              <?php if ($t['bukti']): ?>
                <img src="<?= url('dist/img/' . rawurlencode($t['bukti'])) ?>" alt="" loading="lazy"
                     width="40" height="40"
                     style="border-radius:var(--r-kecil);object-fit:cover;background:var(--surface-sub)">
              <?php endif; ?>
              <span style="flex:1;min-width:0">
                <span class="tebal" style="display:block"><?= e(tgl($t['tanggal'], 'sedang')) ?></span>
                <?php if ($t['keterangan']): ?>
                  <span class="mini redup" style="display:block"><?= e($t['keterangan']) ?></span>
                <?php endif; ?>
              </span>
              <span style="text-align:right">
                <span class="status status--<?= $kelas ?>"><?= e($t['status']) ?></span>
                <?php if ((int) $t['nominal'] > 0): ?>
                  <span class="mini tebal" style="display:block;margin-top:2px">Rp <?= rp($t['nominal']) ?></span>
                <?php elseif ($t['status'] === 'Pending' && $nilai > 0): ?>
                  <span class="mini redup" style="display:block;margin-top:2px">bonus Rp <?= rp($nilai) ?></span>
                <?php endif; ?>
              </span>
            </div>
          <?php endforeach; ?>
        </section>
      <?php endforeach; ?>
    </div>
  </details>
<?php endif; ?>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
