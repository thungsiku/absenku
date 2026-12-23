<?php
/**
 * admin/module/pinjaman/pinjaman.php — daftar pinjaman per karyawan.
 *
 * Satu kartu per KARYAWAN, bukan per pinjaman: daftar tetap pendek walau
 * seseorang punya beberapa pinjaman. Judul tiap pinjaman muncul di halaman
 * detailnya.
 *
 * Sisa dihitung dari pinjaman_trx, tidak dibaca dari kolom tersimpan.
 */

wajib_masuk(['Admin']);

pinjaman_ajuan_pastikan();

$daftar = qall(
    "SELECT p.id_karyawan,
            k.nama, k.divisi,
            COUNT(*)                                            AS jml,
            SUM(CASE WHEN p.status = 'Aktif' THEN 1 ELSE 0 END) AS jml_aktif,
            SUM(CASE WHEN p.status = 'Aktif'
                     THEN p.nominal - COALESCE((SELECT SUM(t.nominal) FROM pinjaman_trx t
                                                 WHERE t.id_pinjaman = p.id AND t.jenis = 'Bayar'), 0)
                     ELSE 0 END)                                AS sisa,
            SUM(CASE WHEN p.status = 'Aktif' AND p.mode_potong = 'Otomatis'
                     THEN p.cicilan_bulanan ELSE 0 END)         AS cicilan_bulan_ini,
            SUM(CASE WHEN p.status = 'Aktif' AND p.mode_potong = 'Tunda'
                     THEN p.cicilan_bulanan ELSE 0 END)         AS cicilan_tunda
       FROM pinjaman p
       LEFT JOIN karyawan k ON k.nip = p.id_karyawan
      GROUP BY p.id_karyawan, k.nama, k.divisi
      ORDER BY SUM(CASE WHEN p.status = 'Aktif' THEN 1 ELSE 0 END) DESC, k.nama"
);

$ajuan = [];
try {
    $ajuan = qall(
        "SELECT a.*, k.nama, k.divisi
           FROM pinjaman_ajuan a
           LEFT JOIN karyawan k ON k.nip = a.id_karyawan
          WHERE a.status = 'Pending'
          ORDER BY a.dibuat ASC"
    );
} catch (Throwable $e) {}

$orang_aktif = count(array_filter($daftar, fn($d) => (int) $d['jml_aktif'] > 0));
$pinjaman_aktif = array_sum(array_map(fn($d) => (int) $d['jml_aktif'], $daftar));
$total = array_sum(array_map(fn($d) => (int) $d['sisa'], $daftar));
$batas = pinjaman_batas_bulanan();

$judul = 'Pinjaman';
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-isi">
    <div class="baris baris--sela" style="margin-bottom:var(--s3)">
      <div>
        <div class="kecil redup">
          <?= $pinjaman_aktif ?> pinjaman aktif · <?= $orang_aktif ?> karyawan
        </div>
        <div class="tebal" style="font-size:20px">Rp <?= rp($total) ?></div>
      </div>
      <a class="btn btn--kecil btn--utama" href="?module=tambah_pinjaman">
        <?= ikon('tambah') ?> Tambah
      </a>
    </div>
    <input type="text" data-cari="#daftar-pinjaman" placeholder="Cari nama" aria-label="Cari">
    <?php if ($batas > 0): ?>
      <p class="mini redup" style="margin:var(--s2) 0 0">
        Batas potongan pinjaman: Rp <?= rp($batas) ?> per karyawan per bulan.
      </p>
    <?php endif; ?>
  </div>
</div>

<?php if ($ajuan): ?>
<div class="panel">
  <div class="panel-kepala"><h3>Pengajuan karyawan (<?= count($ajuan) ?>)</h3></div>
  <div class="panel-isi panel-isi--rapat">
    <?php foreach ($ajuan as $a):
      $u_judul   = trim((string) ($a['judul'] ?? ''));
      $u_cicilan = (int) ($a['cicilan_usul'] ?? 0);
      /* Sebelum kolom judul ada, karyawan menulis keperluannya di keterangan. */
      if ($u_judul === '') $u_judul = trim((string) $a['keterangan']);
    ?>
      <div style="padding:var(--s3) var(--s4);border-bottom:1px solid var(--line)">
        <div class="tebal"><?= e($a['nama'] ?? $a['id_karyawan']) ?></div>
        <div class="mini redup" style="margin-bottom:var(--s3)">
          <?= e($u_judul !== '' ? $u_judul : '(tanpa judul)') ?> ·
          Rp <?= rp($a['nominal']) ?> ·
          diajukan <?= e(tgl(substr((string) $a['dibuat'], 0, 10), 'sedang')) ?>
          <?php if ($u_cicilan > 0): ?>
            · usul cicilan Rp <?= rp($u_cicilan) ?>
          <?php endif; ?>
        </div>

        <form method="post" action="?module=action_pinjaman"
              style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
          <?= csrf_field() ?>
          <input type="hidden" name="aksi" value="setujui_ajuan">
          <input type="hidden" name="id_ajuan" value="<?= (int) $a['id'] ?>">

          <input type="text" name="judul" value="<?= e($u_judul) ?>"
                 placeholder="Judul pinjaman" style="grid-column:1/-1" required>

          <label class="mini redup" style="grid-column:1/-1;margin:0">
            Pokok yang disetujui
            <input type="number" name="nominal" min="1" step="1000"
                   value="<?= (int) $a['nominal'] ?>" required>
          </label>

          <label class="mini redup" style="margin:0">
            Cicilan / bulan
            <input type="number" name="cicilan_bulanan" min="0" step="1000"
                   value="<?= $u_cicilan ?>">
          </label>

          <label class="mini redup" style="margin:0">
            Mode potong
            <select name="mode_potong">
              <option value="Otomatis">Otomatis</option>
              <option value="Tunda">Tunda</option>
              <option value="Manual">Manual</option>
            </select>
          </label>

          <label class="mini redup" style="grid-column:1/-1;margin:0">
            Tanggal mulai
            <input type="date" name="tanggal" value="<?= date('Y-m-d') ?>">
          </label>

          <button type="submit" class="btn btn--kecil btn--utama" style="grid-column:1/-1">
            <?= ikon('centang') ?> Setujui
          </button>
        </form>

        <form method="post" action="?module=action_pinjaman"
              onsubmit="return confirm('Tolak pengajuan ini?')" style="margin-top:8px">
          <?= csrf_field() ?>
          <input type="hidden" name="aksi" value="tolak_ajuan">
          <input type="hidden" name="id_ajuan" value="<?= (int) $a['id'] ?>">
          <button type="submit" class="btn btn--kecil btn--bahaya btn--lebar">Tolak</button>
        </form>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<div class="panel" id="daftar-pinjaman">
  <div class="panel-kepala"><h3>Pinjaman</h3></div>
  <div class="panel-isi panel-isi--rapat">
    <?php if (!$daftar): ?>
      <div class="kosong"><h3>Belum ada pinjaman</h3></div>
    <?php else: foreach ($daftar as $o):
      $aktif = (int) $o['jml_aktif'];
      $sisa  = (int) $o['sisa'];
      $cicil = (int) $o['cicilan_bulan_ini'];
      $tunda = (int) $o['cicilan_tunda'];
    ?>
      <a class="baris" href="?module=detail_pinjaman&id=<?= urlencode($o['id_karyawan']) ?>"
         style="padding:var(--s3) var(--s4);border-bottom:1px solid var(--line);
                color:inherit;text-decoration:none">
        <span style="flex:1;min-width:0">
          <span class="tebal" style="display:block"><?= e($o['nama'] ?? $o['id_karyawan']) ?></span>
          <span class="mini redup">
            <?php if ($aktif > 0): ?>
              Sisa Rp <?= rp($sisa) ?> ·
              <?= $aktif ?> pinjaman aktif<?php if ((int) $o['jml'] > $aktif): ?>
                dari <?= (int) $o['jml'] ?><?php endif; ?>
              <?php if ($cicil > 0): ?>
                <br><strong>Potongan berjalan:</strong>
                Rp <?= rp($cicil) ?>/bulan
              <?php else: ?>
                <br>Belum ada potongan otomatis yang berjalan.
              <?php endif; ?>
              <?php if ($tunda > 0): ?>
                <br><strong>Menunggu giliran (Tunda):</strong>
                Rp <?= rp($tunda) ?>/bulan
                <span>— belum dipotong, aktif setelah pinjaman sebelumnya lunas.</span>
              <?php endif; ?>
            <?php else: ?>
              <?= (int) $o['jml'] ?> pinjaman, semua lunas
            <?php endif; ?>
          </span>
        </span>
        <span class="status status--<?= $aktif > 0 ? 'alpha' : 'hadir' ?>">
          <?= $aktif > 0 ? 'Aktif' : 'Lunas' ?>
        </span>
      </a>
    <?php endforeach; endif; ?>
    <div data-hasil-kosong class="kosong sembunyi"><h3>Tidak ada yang cocok</h3></div>
  </div>
</div>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
