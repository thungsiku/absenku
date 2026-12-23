<?php
/**
 * admin/module/pinjaman/detail_pinjaman.php — seluruh pinjaman satu karyawan.
 *
 * Inilah tempat beberapa pinjaman dengan judul berbeda muncul: satu kartu per
 * pinjaman, lengkap dengan pokok, tanggal mulai, tenor, cicilan ke berapa,
 * sisa, mode potong, dan riwayat pembayaran pinjaman itu sendiri.
 *
 * Sisa dihitung dari pinjaman_trx, tidak dibaca dari kolom tersimpan.
 */

wajib_masuk(['Admin', 'Karyawan']);

$nip = ambil('id') ?: ambil('nip') ?: nip();
wajib_pemilik($nip);
$boleh_ubah = peran() === 'Admin';

$k = q1('SELECT nip, nama, divisi FROM karyawan WHERE nip = ? LIMIT 1', [$nip]);
if (!$k) gagal(404, 'Karyawan tidak ditemukan.');

$daftar = pinjaman_milik($nip);

/* Riwayat dikelompokkan per pinjaman. */
$riwayat = [];
foreach (qall(
    'SELECT * FROM pinjaman_trx WHERE id_karyawan = ? ORDER BY DATE(tanggal) DESC, id DESC',
    [$nip]
) as $t) {
    $riwayat[(int) $t['id_pinjaman']][] = $t;
}

$sisa_total       = 0;
$aktif            = 0;
$potong_bulan     = 0;
$tunda_bulan      = 0;
$jml_otomatis     = 0;
$jml_tunda        = 0;
foreach ($daftar as $p) {
    if ($p['status'] !== 'Aktif') continue;
    $sisa = max(0, (int) $p['sisa']);
    if ($sisa <= 0) continue;

    $aktif++;
    $sisa_total += $sisa;

    if ($p['mode_potong'] === 'Otomatis') {
        $potong_bulan += (int) $p['cicilan_bulanan'];
        $jml_otomatis++;
    } elseif ($p['mode_potong'] === 'Tunda') {
        $tunda_bulan += (int) $p['cicilan_bulanan'];
        $jml_tunda++;
    }
}

$batas = pinjaman_batas_bulanan();
$kena_batas = $batas > 0 && $potong_bulan > $batas;

$judul = 'Pinjaman · ' . $k['nama'];
$balik = $boleh_ubah ? '?module=pinjaman' : '?module=pengajuan';
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-isi">
    <div class="tebal"><?= e($k['nama']) ?></div>
    <div class="kecil redup"><?= e($k['nip']) ?> · <?= e($k['divisi']) ?></div>

    <div style="margin-top:var(--s4)">
      <div class="kecil redup">Total sisa pinjaman</div>
      <div class="tebal" style="font-size:24px">Rp <?= rp($sisa_total) ?></div>
      <div class="mini redup" style="margin-top:6px;line-height:1.7">
        <?= $aktif ?> pinjaman berjalan dari <?= count($daftar) ?> pinjaman.
        <?php if ($potong_bulan > 0): ?>
          <br><strong>Potongan berjalan (Otomatis):</strong>
          Rp <?= rp($kena_batas ? $batas : $potong_bulan) ?> per bulan
          <?php if ($kena_batas): ?>
            (nominal cicilan otomatis Rp <?= rp($potong_bulan) ?> dibatasi maksimal Rp <?= rp($batas) ?>).
          <?php endif; ?>
        <?php endif; ?>
        <?php if ($tunda_bulan > 0): ?>
          <br><strong>Menunggu giliran (Tunda):</strong>
          Rp <?= rp($tunda_bulan) ?> per bulan
          <span>— belum dipotong; aktif setelah pinjaman sebelumnya lunas.</span>
        <?php endif; ?>
        <?php if ($potong_bulan <= 0 && $tunda_bulan <= 0): ?>
          <br>Belum ada potongan pinjaman otomatis yang berjalan.
        <?php endif; ?>
      </div>
      <?php if ($kena_batas): ?>
        <p class="mini" style="color:var(--tunggu);margin:var(--s2) 0 0">
          Jumlah cicilan bulanan Rp <?= rp($potong_bulan) ?> melebihi batas
          Rp <?= rp($batas) ?>. Yang dipotong tiap bulan hanya sampai batas itu,
          pinjaman terlama lebih dulu.
        </p>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php if ($boleh_ubah): ?>
  <div class="aksi-baris" style="margin-bottom:var(--s4)">
    <a class="btn btn--utama btn--lebar" href="?module=tambah_pinjaman&nip=<?= urlencode($nip) ?>">
      <?= ikon('tambah') ?> Tambah pinjaman
    </a>
  </div>
<?php endif; ?>

<?php if (!$daftar): ?>
  <div class="panel"><div class="kosong">
    <h3>Belum ada pinjaman</h3>
    <?php if ($boleh_ubah): ?>
      <p>Tekan Tambah pinjaman untuk mencatat yang pertama.</p>
    <?php endif; ?>
  </div></div>
<?php endif; ?>

<?php foreach ($daftar as $p):
  $pokok    = (int) $p['nominal'];
  $terbayar = (int) $p['terbayar'];
  $sisa     = max(0, (int) $p['sisa']);
  $cicilan  = (int) $p['cicilan_bulanan'];
  $tenor    = pinjaman_tenor($pokok, $cicilan);
  $ke       = pinjaman_cicilan_ke($terbayar, $cicilan);
  $persen   = $pokok > 0 ? min(100, (int) round($terbayar / $pokok * 100)) : 0;
  $lunas    = $p['status'] === 'Lunas' || $sisa <= 0;
  $trx      = $riwayat[(int) $p['id']] ?? [];
?>
<div class="panel">
  <div class="panel-kepala baris baris--sela">
    <h3 style="min-width:0;overflow:hidden;text-overflow:ellipsis"><?= e($p['judul']) ?></h3>
    <span class="status status--<?= $lunas ? 'hadir' : ($p['mode_potong'] === 'Otomatis' ? 'alpha' : 'tunggu') ?>">
      <?= $lunas ? 'Lunas' : e($p['mode_potong']) ?>
    </span>
  </div>

  <div class="panel-isi">
    <div class="baris baris--sela" style="align-items:flex-end">
      <div>
        <div class="kecil redup">Sisa</div>
        <div class="tebal" style="font-size:20px">Rp <?= rp($sisa) ?></div>
      </div>
      <div style="text-align:right">
        <div class="mini redup">dari pokok</div>
        <div class="tebal">Rp <?= rp($pokok) ?></div>
      </div>
    </div>

    <div style="height:8px;background:var(--surface-sub);border-radius:99px;
                overflow:hidden;margin:var(--s3) 0 var(--s2)">
      <div style="height:100%;border-radius:99px;
                  background:<?= $lunas ? 'var(--hadir)' : 'var(--brass)' ?>;
                  width:<?= $persen ?>%"></div>
    </div>
    <div class="mini redup">
      <?php if ($tenor > 0): ?>
        Cicilan ke <?= min($ke, $tenor) ?> dari <?= $tenor ?> ·
      <?php endif; ?>
      sudah dibayar Rp <?= rp($terbayar) ?> (<?= $persen ?>%)
    </div>

    <table class="rincian" style="margin-top:var(--s3)">
      <tbody>
        <tr><td>Tanggal mulai</td>
            <td><?= $p['tanggal_mulai'] ? e(tgl($p['tanggal_mulai'], 'sedang')) : '—' ?></td></tr>
        <tr><td>Cicilan per bulan</td>
            <td><?= $cicilan > 0 ? 'Rp ' . rp($cicilan) : '—' ?></td></tr>
        <tr><td>Tenor</td>
            <td><?= $tenor > 0 ? $tenor . '× cicilan' : '—' ?></td></tr>
        <tr><td>Mode potong gaji</td><td><?= e($p['mode_potong']) ?></td></tr>
        <?php if (trim((string) $p['catatan']) !== ''): ?>
          <tr><td>Catatan</td><td><?= e($p['catatan']) ?></td></tr>
        <?php endif; ?>
      </tbody>
    </table>

    <?php if ($boleh_ubah): ?>
      <form method="post" action="?module=action_pinjaman"
            style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:var(--s4)">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="ubah_pinjaman">
        <input type="hidden" name="id_pinjaman" value="<?= (int) $p['id'] ?>">

        <input type="text" name="judul" value="<?= e($p['judul']) ?>"
               style="grid-column:1/-1" aria-label="Judul pinjaman" required>

        <label class="mini redup" style="margin:0">
          Cicilan / bulan
          <input type="number" name="cicilan_bulanan" min="0" step="1000" value="<?= $cicilan ?>">
        </label>

        <label class="mini redup" style="margin:0">
          Mode potong
          <select name="mode_potong">
            <?php foreach (['Otomatis', 'Tunda', 'Manual'] as $m): ?>
              <option value="<?= $m ?>" <?= $p['mode_potong'] === $m ? 'selected' : '' ?>><?= $m ?></option>
            <?php endforeach; ?>
          </select>
        </label>

        <button type="submit" class="btn btn--kecil btn--garis" style="grid-column:1/-1">
          <?= ikon('ubah') ?> Simpan perubahan
        </button>
      </form>

      <div class="aksi-baris" style="margin-top:var(--s3)">
        <?php if (!$lunas): ?>
          <a class="btn btn--kecil btn--utama btn--lebar"
             href="?module=bayar_pinjaman&id_pinjaman=<?= (int) $p['id'] ?>">
            Catat pembayaran
          </a>
        <?php endif; ?>
        <form method="post" action="?module=hapus_pinjaman"
              onsubmit="return confirm('Hapus pinjaman &quot;<?= e($p['judul']) ?>&quot; beserta seluruh riwayat pembayarannya? Tindakan ini tidak bisa dibatalkan.')">
          <?= csrf_field() ?>
          <input type="hidden" name="id_pinjaman" value="<?= (int) $p['id'] ?>">
          <button type="submit" class="btn btn--kecil btn--bahaya">Hapus</button>
        </form>
      </div>
    <?php endif; ?>
  </div>

  <?php if ($trx): ?>
    <div class="panel-isi panel-isi--rapat" style="border-top:1px solid var(--line)">
      <?php foreach ($trx as $t):
        $cair = strcasecmp($t['jenis'], 'Bayar') !== 0;
      ?>
        <div class="baris" style="padding:var(--s2) var(--s4);border-bottom:1px solid var(--line)">
          <span style="flex:1;min-width:0">
            <span class="mini" style="display:block"><?= e($t['jenis']) ?></span>
            <span class="mini redup">
              <?= e(tgl(substr((string) $t['tanggal'], 0, 10), 'sedang')) ?>
              <?php if (trim((string) $t['keterangan']) !== ''): ?>
                · <?= e($t['keterangan']) ?>
              <?php endif; ?>
            </span>
          </span>
          <span class="mini tebal" style="color:<?= $cair ? 'var(--alpha)' : 'var(--hadir)' ?>">
            <?= $cair ? '+' : '−' ?>Rp <?= rp($t['nominal']) ?>
          </span>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?php endforeach; ?>

<?php
/* Transaksi yang belum menempel ke pinjaman mana pun (id_pinjaman = 0).
   Normalnya kosong; kalau terisi, migrasinya belum dijalankan. */
$yatim = $riwayat[0] ?? [];
if ($yatim):
?>
<div class="panel">
  <div class="panel-kepala"><h3>Belum terhubung ke pinjaman</h3></div>
  <div class="panel-isi">
    <p class="mini redup">
      <?= count($yatim) ?> transaksi belum menempel ke pinjaman mana pun, jadi
      tidak ikut terhitung di sisa mana pun. Jalankan
      <code>alat/migrasi-pinjaman.php</code> untuk memetakannya.
    </p>
  </div>
  <div class="panel-isi panel-isi--rapat" style="border-top:1px solid var(--line)">
    <?php foreach ($yatim as $t): ?>
      <div class="baris" style="padding:var(--s2) var(--s4);border-bottom:1px solid var(--line)">
        <span style="flex:1" class="mini redup">
          <?= e(tgl(substr((string) $t['tanggal'], 0, 10), 'sedang')) ?> ·
          <?= e($t['jenis']) ?>
          <?php if (trim((string) $t['keterangan']) !== ''): ?>
            · <?= e($t['keterangan']) ?>
          <?php endif; ?>
        </span>
        <span class="mini tebal">Rp <?= rp($t['nominal']) ?></span>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
