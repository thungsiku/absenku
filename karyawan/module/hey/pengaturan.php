<?php
/**
 * karyawan/module/hey/pengaturan.php — pengaturan akun saya.
 *
 * Rute `pengaturan` terdaftar untuk ketiga peran sejak awal, tetapi berkasnya
 * tidak pernah ada di sisi karyawan — menu itu selalu buntu. Isinya satu hal
 * yang paling dibutuhkan: mengganti kata sandi sendiri, supaya tidak perlu
 * meminta admin setiap kali.
 *
 * Berkas ini juga dipakai peran Admin dan Staff lewat rute yang sama.
 */

wajib_masuk(['Karyawan', 'Admin', 'Staff']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();

    $lama  = (string) ($_POST['sandi_lama'] ?? '');
    $baru  = (string) ($_POST['sandi_baru'] ?? '');
    $ulang = (string) ($_POST['sandi_ulang'] ?? '');

    $u = q1('SELECT * FROM user WHERE username = ? LIMIT 1', [$_SESSION['username']]);

    $galat = '';
    if (!$u) {
        $galat = 'Akun tidak ditemukan.';
    } else {
        $tersimpan = (string) $u['password'];
        $cocok = str_starts_with($tersimpan, '$2y$') || str_starts_with($tersimpan, '$argon2')
               ? password_verify($lama, $tersimpan)
               : hash_equals($tersimpan, $lama);

        if (!$cocok)                $galat = 'Kata sandi lama tidak cocok.';
        elseif (strlen($baru) < 6)  $galat = 'Kata sandi baru minimal 6 karakter.';
        elseif ($baru !== $ulang)   $galat = 'Ketikan ulang kata sandi tidak sama.';
        elseif ($baru === $lama)    $galat = 'Kata sandi baru sama dengan yang lama.';
    }

    if ($galat) {
        kabar($galat, 'gagal');
    } else {
        if (kolom_ada('user', 'sandi_diubah')) {
            qubah('UPDATE user SET password = ?, sandi_diubah = NOW() WHERE id = ?',
                  [password_hash($baru, PASSWORD_DEFAULT), (int) $u['id']]);
        } else {
            qubah('UPDATE user SET password = ? WHERE id = ?',
                  [password_hash($baru, PASSWORD_DEFAULT), (int) $u['id']]);
        }
        catat_jejak('sandi_ubah', $_SESSION['username'] ?? '', 'level=' . (peran() ?: ''));
        kabar('Kata sandi diperbarui.', 'sukses');
        pergi('?module=pengaturan');
    }
}

$u = q1('SELECT * FROM user WHERE username = ? LIMIT 1', [$_SESSION['username']]);

$judul = (( $_SESSION['level'] ?? '') === 'Karyawan') ? 'Keamanan' : 'Pengaturan';
$balik = peran() === 'Karyawan' ? '?module=profil_karyawan' : '?module=home';
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-kepala"><h3>Akun</h3></div>
  <div class="panel-isi"><div class="data">
    <div><span class="kunci">Nama pengguna</span><span class="nilai"><?= e($_SESSION['username']) ?></span></div>
    <div><span class="kunci">Level</span><span class="nilai"><?= e(peran()) ?></span></div>
    <?php if (nip()): ?>
      <div><span class="kunci">NIP</span><span class="nilai"><?= e(nip()) ?></span></div>
    <?php endif; ?>
    <div><span class="kunci">Sandi terakhir diganti</span>
         <span class="nilai"><?= e(($u['sandi_diubah'] ?? null) ? tgl(substr($u['sandi_diubah'], 0, 10), 'sedang') : 'belum pernah') ?></span></div>
  </div></div>
</div>

<?php if (empty($u['sandi_diubah'])): ?>
  <div class="pesan pesan--awas">
    <?= ikon('info') ?>
    <span>Kata sandi Anda masih yang dibuatkan admin. Sebaiknya diganti dengan
    yang hanya Anda ketahui.</span>
  </div>
<?php endif; ?>

<form method="post">
  <?= csrf_field() ?>
  <div class="panel">
    <div class="panel-kepala"><h3>Ganti kata sandi</h3></div>
    <div class="panel-isi">
      <div class="isian">
        <label for="lama">Kata sandi sekarang</label>
        <div class="sandi-bungkus">
          <input type="password" id="lama" name="sandi_lama" required autocomplete="current-password">
          <button type="button" class="sandi-lihat" aria-label="Tampilkan kata sandi">
            <?= ikon('mata') ?><?= ikon('mata-tutup', 'ikon sembunyi') ?>
          </button>
        </div>
      </div>

      <div class="isian">
        <label for="baru">Kata sandi baru</label>
        <div class="sandi-bungkus">
          <input type="password" id="baru" name="sandi_baru" required minlength="6" autocomplete="new-password">
          <button type="button" class="sandi-lihat" aria-label="Tampilkan kata sandi">
            <?= ikon('mata') ?><?= ikon('mata-tutup', 'ikon sembunyi') ?>
          </button>
        </div>
        <span class="petunjuk">Minimal 6 karakter.</span>
      </div>

      <div class="isian">
        <label for="ulang">Ketik ulang kata sandi baru</label>
        <input type="password" id="ulang" name="sandi_ulang" required minlength="6" autocomplete="new-password">
      </div>
    </div>
  </div>

  <button type="submit" class="btn btn--utama btn--lebar">Simpan kata sandi</button>
</form>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
