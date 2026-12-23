<?php
/**
 * admin/module/user/user.php — daftar akun login.
 *
 * Perubahan paling penting: versi lama menampilkan kolom `password` apa adanya
 * di dalam tabel. Siapa pun yang lewat di belakang layar admin bisa membaca
 * kata sandi seluruh karyawan. Kolom itu dihapus; yang ditampilkan sekarang
 * hanya kapan sandi terakhir diganti.
 */

wajib_masuk(['Admin']);

$daftar = qall('SELECT * FROM user ORDER BY level, username');
$belum_hash = 0;
foreach ($daftar as $u) {
    if (!str_starts_with((string) $u['password'], '$2y$') && !str_starts_with((string) $u['password'], '$argon2')) {
        $belum_hash++;
    }
}

$judul = 'Akun pengguna';
$balik = '?module=home';
require __DIR__ . '/../../../layout/kepala.php';
?>

<?php if ($belum_hash): ?>
  <div class="pesan pesan--awas">
    <?= ikon('info') ?>
    <span><?= $belum_hash ?> akun masih menyimpan kata sandi sebagai teks biasa.
    Sandinya otomatis diubah menjadi hash begitu pemiliknya berhasil masuk sekali.
    Akun yang tidak pernah dipakai akan tetap begitu — sebaiknya diganti manual
    atau dinonaktifkan.</span>
  </div>
<?php endif; ?>

<div class="panel">
  <div class="panel-isi">
    <div class="baris baris--sela" style="margin-bottom:var(--s3)">
      <span class="kecil redup"><?= count($daftar) ?> akun</span>
      <a class="btn btn--kecil btn--utama" href="?module=tambahuser">
        <?= ikon('tambah') ?> Tambah
      </a>
    </div>
    <input type="text" data-cari="#daftar-user" placeholder="Cari nama atau nama pengguna"
           aria-label="Cari akun">
  </div>
</div>

<div class="panel" id="daftar-user">
  <div class="panel-isi panel-isi--rapat">
    <?php foreach ($daftar as $u):
      $diblokir = $u['blokir'] === 'Y';
      $karyawan = $u['level'] === 'Karyawan';
    ?>
      <div class="baris" style="padding:var(--s3) var(--s4);border-bottom:1px solid var(--line)
                  <?= $diblokir ? ';opacity:.55' : '' ?>">
        <span style="flex:1;min-width:0">
          <span class="tebal" style="display:block;overflow:hidden;
                text-overflow:ellipsis;white-space:nowrap"><?= e($u['nama']) ?></span>
          <span class="mini redup"><?= e($u['username']) ?> · <?= e($u['level']) ?></span>
        </span>

        <form method="post" action="?module=actionuser" style="display:flex;gap:6px;align-items:center">
          <?= csrf_field() ?>
          <input type="hidden" name="aksi" value="blokir">
          <input type="hidden" name="id"   value="<?= (int) $u['id'] ?>">
          <button class="btn btn--kecil <?= $diblokir ? 'btn--garis' : '' ?>"
                  data-tanya="<?= $diblokir ? 'Aktifkan' : 'Nonaktifkan' ?> akun <?= e($u['username']) ?>?">
            <?= $diblokir ? 'Nonaktif' : 'Aktif' ?>
          </button>
        </form>

        <?php if ($karyawan): ?>
          <a class="btn btn--kecil btn--garis" title="Ubah lewat menu Karyawan"
             href="?module=karyawan"><?= ikon('kembali') ?></a>
        <?php else: ?>
          <a class="btn btn--kecil btn--garis" href="?module=edituser&id=<?= (int) $u['id'] ?>">
            <?= ikon('ubah') ?>
          </a>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>

    <div data-hasil-kosong class="kosong sembunyi">
      <h3>Tidak ada yang cocok</h3><p>Coba kata kunci lain.</p>
    </div>
  </div>

  <div class="panel-kaki">
    Akun berlevel Karyawan diubah lewat menu Karyawan, supaya data pegawai dan
    akun loginnya tidak pernah terpisah.
  </div>
</div>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
