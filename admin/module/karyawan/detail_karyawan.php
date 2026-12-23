<?php
/**
 * admin/module/karyawan/detail_karyawan.php — profil satu karyawan.
 */

$id  = angka('id');
$k   = $id
     ? q1('SELECT * FROM karyawan WHERE id = ? LIMIT 1', [$id])
     : q1('SELECT * FROM karyawan WHERE nip = ? LIMIT 1', [ambil('nip') ?: nip()]);

if (!$k) gagal(404, 'Karyawan tidak ditemukan.');
wajib_pemilik($k['nip']);

$boleh_ubah = peran() === 'Admin';
$akun    = q1('SELECT level, status, blokir FROM user WHERE username = ? LIMIT 1', [$k['username']]);
$divisi  = q1('SELECT * FROM divisi WHERE nama_divisi = ? LIMIT 1', [$k['divisi']]);
$gaji    = q1('SELECT * FROM gaji_master WHERE id_karyawan = ? LIMIT 1', [$k['nip']]);
$periode = date('m-Y');

$judul = $k['nama'];
$balik = $boleh_ubah ? '?module=karyawan' : '?module=home';
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-isi" style="text-align:center">
    <img src="<?= url('dist/img/' . rawurlencode($k['foto'] ?: 'user2-160x160.jpg')) ?>"
         alt="" width="88" height="88"
         style="border-radius:50%;object-fit:cover;border:1px solid var(--line)">
    <h2 style="margin-top:var(--s3)"><?= e($k['nama']) ?></h2>
    <div class="kecil redup"><?= e($k['nip']) ?> · <?= e($k['divisi']) ?></div>

    <?php if ($akun): ?>
      <span class="status status--<?= $akun['blokir'] === 'Y' ? 'alpha' : 'hadir' ?>"
            style="margin-top:var(--s3)">
        <?= $akun['blokir'] === 'Y' ? 'Nonaktif' : 'Aktif' ?> · <?= e($akun['level']) ?>
      </span>
    <?php else: ?>
      <span class="status status--tunggu" style="margin-top:var(--s3)">Belum punya akun login</span>
    <?php endif; ?>
  </div>

  <?php if ($boleh_ubah): ?>
  <div class="panel-isi" style="border-top:1px solid var(--line)">
    <div class="aksi-baris">
      <a class="btn btn--garis" href="?module=edit_karyawan&id=<?= (int) $k['id'] ?>">
        <?= ikon('ubah') ?> Ubah data
      </a>
      <a class="btn btn--garis" href="?module=detail_absen&id=<?= e($k['nip']) ?>&periode=<?= e($periode) ?>">
        <?= ikon('kalender') ?> Absensi
      </a>
      <a class="btn btn--garis" href="?module=detail_pinjaman&nip=<?= e($k['nip']) ?>">
        <?= ikon('uang') ?> Pinjaman
      </a>
    </div>
  </div>
  <?php endif; ?>
</div>

<div class="panel">
  <div class="panel-kepala"><h3>Data pribadi</h3></div>
  <div class="panel-isi">
    <div class="data">
      <div><span class="kunci">Jenis kelamin</span><span class="nilai"><?= e($k['kelamin'] ?: '–') ?></span></div>
      <div><span class="kunci">Tanggal lahir</span><span class="nilai"><?= e($k['tanggal'] ? tgl($k['tanggal'], 'sedang') : '–') ?></span></div>
      <div><span class="kunci">e-KTP</span><span class="nilai"><?= e($k['ektp'] ?: '–') ?></span></div>
      <div><span class="kunci">Nomor HP</span><span class="nilai"><?= e($k['telp'] ?: '–') ?></span></div>
      <div><span class="kunci">Bergabung</span><span class="nilai"><?= e($k['tanggal_gabung'] ?: '–') ?></span></div>
    </div>
    <?php if ($k['alamat']): ?>
      <p class="kecil redup" style="margin-top:var(--s3)"><?= e($k['alamat']) ?></p>
    <?php endif; ?>
  </div>
</div>

<div class="panel">
  <div class="panel-kepala"><h3>Rekening gaji</h3></div>
  <div class="panel-isi">
    <div class="data">
      <div><span class="kunci">Bank</span><span class="nilai"><?= e($k['bank'] ?: '–') ?></span></div>
      <div><span class="kunci">Nomor rekening</span><span class="nilai"><?= e($k['rekening'] ?: '–') ?></span></div>
    </div>
  </div>
</div>

<?php if ($divisi): ?>
<div class="panel">
  <div class="panel-kepala">
    <h3>Jam kerja</h3>
    <?php if ($boleh_ubah): ?>
      <a class="btn btn--kecil btn--garis" href="?module=detail_divisi&id=<?= (int) $divisi['id'] ?>">Lihat</a>
    <?php endif; ?>
  </div>
  <div class="panel-isi">
    <div class="data">
      <div><span class="kunci">Masuk</span><span class="nilai"><?= e(jam($divisi['waktu_masuk'])) ?>
           <span class="redup" style="font-weight:400">toleransi <?= e(jam($divisi['toleransi'])) ?></span></span></div>
      <div><span class="kunci">Pulang</span><span class="nilai"><?= e(jam($divisi['waktu_keluar'])) ?></span></div>
      <div><span class="kunci">Radius absen</span><span class="nilai"><?= (int) $divisi['radius'] ?> m</span></div>
    </div>
  </div>
</div>
<?php endif; ?>

<?php if ($boleh_ubah): ?>
<div class="panel">
  <div class="panel-kepala">
    <h3>Master gaji</h3>
    <a class="btn btn--kecil btn--garis"
       href="?module=<?= $gaji ? 'edit_master_gaji&id=' . (int) $gaji['id'] : 'tambah_master_gaji&nip=' . urlencode($k['nip']) ?>">
      <?= $gaji ? ikon('ubah') . ' Ubah' : ikon('tambah') . ' Buat' ?>
    </a>
  </div>
  <div class="panel-isi">
    <?php if (!$gaji): ?>
      <div class="kosong" style="padding:var(--s5) 0">
        <p>Belum ada master gaji, jadi gaji karyawan ini tidak bisa dihitung.</p>
      </div>
    <?php else: ?>
      <div class="data">
        <div><span class="kunci">Upah harian</span><span class="nilai">Rp <?= rp($gaji['gapok']) ?></span></div>
        <div><span class="kunci">Uang makan per hari</span><span class="nilai">Rp <?= rp($gaji['umakan']) ?></span></div>
        <div><span class="kunci">Hari kerja</span><span class="nilai"><?= (int) $gaji['hari_kerja'] ?></span></div>
        <div><span class="kunci">Denda mangkir</span><span class="nilai">
          <?= (int) $gaji['pot_alpha'] === -1 ? 'Satu hari upah' : 'Rp ' . rp($gaji['pot_alpha']) ?></span></div>
      </div>
    <?php endif; ?>
  </div>
</div>

<form method="post" action="?module=hapus_karyawan">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
  <button class="btn btn--bahaya btn--lebar"
          data-tanya="Hapus <?= e($k['nama']) ?> beserta akun loginnya? Riwayat absensi dan gaji tetap tersimpan.">
    <?= ikon('hapus') ?> Hapus karyawan
  </button>
</form>
<?php endif; ?>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
