<?php
/**
 * admin/module/divisi/detail_divisi.php — rincian satu divisi.
 * Versi lama memakai "WHERE id='$_GET[id]'" tanpa escape sama sekali (K-6).
 */

wajib_masuk(['Admin']);

$id = angka('id');
$d  = q1('SELECT * FROM divisi WHERE id = ? LIMIT 1', [$id]);
if (!$d) gagal(404, 'Divisi tidak ditemukan.');

$anggota = qall('SELECT nip, nama FROM karyawan WHERE divisi = ? ORDER BY nama', [$d['nama_divisi']]);

$judul = $d['nama_divisi'];
$balik = '?module=divisi';
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-isi">
    <h2><?= e($d['nama_divisi']) ?></h2>
    <?php if ($d['keterangan']): ?>
      <div class="kecil redup"><?= e($d['keterangan']) ?></div>
    <?php endif; ?>
    <div class="aksi-baris" style="margin-top:var(--s4)">
      <a class="btn btn--garis btn--lebar" href="?module=edit_divisi&id=<?= (int) $d['id'] ?>">
        <?= ikon('ubah') ?> Ubah pengaturan
      </a>
    </div>
  </div>
</div>

<div class="panel">
  <div class="panel-kepala"><h3>Jam kerja</h3></div>
  <div class="panel-isi"><div class="data">
    <div><span class="kunci">Masuk</span><span class="nilai"><?= e(jam($d['waktu_masuk'])) ?></span></div>
    <div><span class="kunci">Batas toleransi</span><span class="nilai"><?= e(jam($d['toleransi'])) ?></span></div>
    <div><span class="kunci">Pulang</span><span class="nilai"><?= e(jam($d['waktu_keluar'])) ?></span></div>
    <div><span class="kunci">Batas pulang cepat</span><span class="nilai"><?= e(jam($d['toleransi_cepat'])) ?></span></div>
    <div><span class="kunci">Lembur mulai</span><span class="nilai"><?= e(jam($d['mulai_jam_lembur'])) ?></span></div>
    <div><span class="kunci">Jam kerja per hari</span><span class="nilai"><?= (int) $d['waktu_kerja'] ?> jam</span></div>
  </div></div>
</div>

<div class="panel">
  <div class="panel-kepala"><h3>Denda dan tunjangan</h3></div>
  <div class="panel-isi"><div class="data">
    <div><span class="kunci">Denda telat per jam</span><span class="nilai">Rp <?= rp($d['uang_telat']) ?></span></div>
    <div><span class="kunci">Potongan pulang cepat per jam</span><span class="nilai">Rp <?= rp($d['potongan_cepat']) ?></span></div>
    <div><span class="kunci">Upah lembur per jam</span><span class="nilai">Rp <?= rp($d['nominal_lembur']) ?></span></div>
    <div><span class="kunci">Nilai satu target</span><span class="nilai">Rp <?= rp($d['uang_target']) ?></span></div>
  </div></div>
</div>

<div class="panel">
  <div class="panel-kepala"><h3>Lokasi absen</h3></div>
  <div class="panel-isi">
    <div class="data">
      <div><span class="kunci">Koordinat</span>
           <span class="nilai" style="font-weight:400;font-size:13px"><?= e($d['lat']) ?>, <?= e($d['lon']) ?></span></div>
      <div><span class="kunci">Radius</span><span class="nilai"><?= (int) $d['radius'] ?> m</span></div>
    </div>
    <?php if ($d['lat'] && $d['lon']): ?>
      <a class="btn btn--garis btn--lebar" style="margin-top:var(--s3)" target="_blank" rel="noopener"
         href="https://www.google.com/maps?q=<?= e($d['lat']) ?>,<?= e($d['lon']) ?>">
        <?= ikon('peta') ?> Lihat di peta
      </a>
    <?php endif; ?>
  </div>
</div>

<div class="panel">
  <div class="panel-kepala">
    <h3>Karyawan</h3>
    <span class="status"><?= count($anggota) ?></span>
  </div>
  <?php if (!$anggota): ?>
    <div class="kosong"><p>Belum ada karyawan di divisi ini.</p></div>
  <?php else: ?>
    <div class="panel-isi panel-isi--rapat">
      <?php foreach ($anggota as $a): ?>
        <a class="baris" href="?module=detail_karyawan&nip=<?= e($a['nip']) ?>"
           style="padding:var(--s3) var(--s4);border-bottom:1px solid var(--line);
                  color:inherit;text-decoration:none">
          <span style="flex:1"><?= e($a['nama']) ?></span>
          <span class="mini redup"><?= e($a['nip']) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<form method="post" action="?module=hapus_divisi">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
  <button class="btn btn--bahaya btn--lebar"
          data-tanya="Hapus divisi <?= e($d['nama_divisi']) ?>?">
    <?= ikon('hapus') ?> Hapus divisi
  </button>
</form>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
