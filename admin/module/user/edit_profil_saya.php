<?php
/**
 * Ubah profil akun Admin yang sedang masuk.
 */

wajib_masuk(['Admin']);
akun_kolom_pastikan();

$username = (string) ($_SESSION['username'] ?? '');
$foto_tersedia = kolom_ada('user', 'foto');
if (!$foto_tersedia) gagal(500, 'Penyimpanan foto profil belum tersedia. Periksa izin perubahan skema database.');

$akun = q1('SELECT * FROM user WHERE username = ? LIMIT 1', [$username]);
if (!$akun) gagal(404, 'Data akun Admin tidak ditemukan.');

$pegawai = q1('SELECT nip, foto FROM karyawan WHERE username = ? LIMIT 1', [$username]) ?: [];
$nama = (string) $akun['nama'];
$email = (string) ($akun['email'] ?? '');
$foto = (string) ($akun['foto'] ?? '');
$galat = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();

    $nama = trim(kirim('nama'));
    $email = strtolower(trim(kirim('email')));

    if ($nama === '') {
        $galat = 'Nama tidak boleh kosong.';
    } elseif (mb_strlen($nama) > 30) {
        $galat = 'Nama maksimal 30 karakter.';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $galat = 'Format email tidak sah.';
    } elseif ($email !== '' && (
        q1('SELECT id FROM user WHERE LOWER(email) = ? AND username <> ? LIMIT 1', [$email, $username])
        || (kolom_ada('karyawan', 'email')
            && q1('SELECT nip FROM karyawan WHERE LOWER(email) = ? AND username <> ? LIMIT 1', [$email, $username]))
    )) {
        $galat = 'Email ini sudah dipakai akun lain.';
    }

    $foto_baru = null;
    if ($galat === '' && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $dir_foto = dirname(__DIR__, 3) . '/dist/img';
        [$ok, $hasil] = simpan_unggahan($_FILES['foto'], $dir_foto, 'adminprofile');
        if (!$ok) $galat = $hasil;
        else $foto_baru = $hasil;
    }

    if ($galat === '') {
        $foto_simpan = $foto_baru ?? $foto;
        qubah(
            'UPDATE user SET nama = ?, email = ?, foto = ? WHERE id = ?',
            [$nama, $email, $foto_simpan, (int) $akun['id']]
        );
        if ($pegawai) {
            qubah('UPDATE karyawan SET nama = ? WHERE nip = ?', [$nama, $pegawai['nip']]);
            if (kolom_ada('karyawan', 'email')) {
                qubah('UPDATE karyawan SET email = ? WHERE nip = ?', [$email, $pegawai['nip']]);
            }
        }

        if ($foto_baru) {
            $lama = (string) ($akun['foto'] ?? '');
            $dir_aman = realpath(dirname(__DIR__, 3) . '/dist/img');
            $path_lama = $lama !== '' && !str_contains($lama, '/') ? realpath(dirname(__DIR__, 3) . '/dist/img/' . $lama) : false;
            if ($path_lama && $dir_aman && str_starts_with($path_lama, $dir_aman . DIRECTORY_SEPARATOR)) {
                @unlink($path_lama);
            }
        }

        $_SESSION['nama'] = $nama;
        if (!empty($_SESSION['user_data'])) $_SESSION['user_data']['nama'] = $nama;
        catat_jejak('profil_ubah', $username, 'nama=' . $nama . ' email=' . $email);
        kabar('Profil diperbarui.', 'sukses');
        pergi('?module=profil_saya');
    }
}

$judul = 'Ubah profil';
$balik = '?module=profil_saya';
require __DIR__ . '/../../../layout/kepala.php';
?>

<form method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <?php if ($galat !== ''): ?>
    <div class="pesan pesan--gagal" role="alert"><?= ikon('info') ?><span><?= e($galat) ?></span></div>
  <?php endif; ?>
  <div class="panel">
    <div class="panel-isi">
      <div class="baris" style="gap:var(--s4);margin-bottom:var(--s4)">
        <img src="<?= url_foto_karyawan($foto) ?>" alt="" width="64" height="64"
             style="border-radius:50%;object-fit:cover;border:1px solid var(--line)"
             onerror="this.src='<?= url('dist/img/default_foto.png') ?>'">
        <div style="flex:1;min-width:0">
          <label for="foto" class="tebal kecil" style="display:block;margin-bottom:4px">Ganti foto</label>
          <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">
          <span class="petunjuk">JPG, PNG, atau WebP. Maksimal <?= MAKS_FOTO_MB ?> MB.</span>
        </div>
      </div>
      <div class="isian">
        <label for="nama">Nama lengkap</label>
        <input type="text" id="nama" name="nama" required maxlength="30" value="<?= e($nama) ?>">
      </div>
      <div class="isian">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" maxlength="150" value="<?= e($email) ?>"
               placeholder="nama@email.com">
        <span class="petunjuk">Email dapat digunakan untuk pemulihan akun.</span>
      </div>
    </div>
  </div>
  <button type="submit" class="btn btn--utama btn--lebar">Simpan perubahan</button>
</form>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
