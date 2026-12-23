<?php
/**
 * index.php — halaman masuk.
 *
 * Perbaikan dari versi lama:
 *   K-1  pintu belakang `username == "wotnetid"` dihapus
 *   K-5  kata sandi diverifikasi dengan password_verify(), teks polos lama
 *        ikut dikenali sekali lalu langsung di-hash ulang saat login berhasil
 *   K-6  query berparameter
 *   S-5  session_regenerate_id() setelah login
 *   S-4  level Staff diarahkan ke folder yang benar
 *   +    pembatasan percobaan masuk
 */

require_once __DIR__ . '/core/bootstrap.php';
$tipografi = tipografi_pengaturan();

/** Ke mana seseorang diantar setelah masuk. */
function tujuan(string $level): ?string
{
    return ((($level) === 'Admin') ? (url('admin/')) : ((($level) === 'Staff') ? (url('staff/')) : ((($level) === 'Karyawan') ? (url('karyawan/')) : (null))));
}

// Sudah masuk? Langsung antar, tanpa halaman perantara berdurasi 1 detik.
if (masuk()) {
    $ke = tujuan(peran());
    if ($ke) pergi($ke . '?module=home');
    pergi(url('logout.php'));
}

$galat = '';
if (!empty($_GET['habis'])) {
    $galat = 'Sesi Anda berakhir karena tidak ada aktivitas. Masuk lagi untuk melanjutkan.';
}
if (!empty($_SESSION['masuk_galat'])) {           // dari google.php
    $galat = (string) $_SESSION['masuk_galat'];
    unset($_SESSION['masuk_galat']);
}
akun_kolom_pastikan();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();

    $username = kirim('username');
    $sandi    = (string) ($_POST['password'] ?? '');

    // Jeda bertahap setelah percobaan gagal beruntun.
    $_SESSION['gagal'] = $_SESSION['gagal'] ?? 0;
    $_SESSION['gagal_pada'] = $_SESSION['gagal_pada'] ?? 0;

    if ($_SESSION['gagal'] >= 5 && time() - $_SESSION['gagal_pada'] < 300) {
        $sisa = 300 - (time() - $_SESSION['gagal_pada']);
        $galat = 'Terlalu banyak percobaan. Coba lagi dalam ' . ceil($sisa / 60) . ' menit.';
    } elseif ($username === '' || $sandi === '') {
        $galat = 'Isi nama pengguna dan kata sandi.';
    } else {
        $u = q1("SELECT * FROM user WHERE username = ? AND blokir = 'N' LIMIT 1", [$username]);

        // Sandi lama disimpan sebagai teks polos. Kenali sekali, lalu naikkan ke hash.
        $cocok = false;
        $perlu_hash = false;
        if ($u) {
            $tersimpan = (string) $u['password'];
            if (str_starts_with($tersimpan, '$2y$') || str_starts_with($tersimpan, '$argon2')) {
                $cocok = password_verify($sandi, $tersimpan);
            } else {
                $cocok = hash_equals($tersimpan, $sandi);
                $perlu_hash = $cocok;
            }
        } else {
            // Jalankan hash palsu supaya waktu respons tidak membocorkan
            // apakah nama pengguna itu ada.
            password_verify($sandi, '$2y$12$usernametidakadausernametidakadausernametidakadausernametid');
        }

        if (!$cocok) {
            $_SESSION['gagal']++;
            $_SESSION['gagal_pada'] = time();
            $galat = 'Nama pengguna atau kata sandi tidak cocok.';
            error_log('Gagal masuk: ' . $username . ' dari ' . ($_SERVER['REMOTE_ADDR'] ?? '?'));
        } elseif (!tujuan($u['level'])) {
            $galat = 'Akun ini belum punya level akses yang sah. Hubungi pimpinan.';
        } else {
            if ($perlu_hash) {
                qubah('UPDATE user SET password = ? WHERE id = ?',
                      [password_hash($sandi, PASSWORD_DEFAULT), (int) $u['id']]);
            }

            $ingat = !empty($_POST['ingat_saya']);
            $galat = masuk_sebagai($u, 'sandi', $ingat);   // berhasil = langsung diarahkan
        }
    }
}
?>
<!doctype html>
<html lang="id" data-font-scale="<?= (int) $tipografi['font_scale'] ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#5840ef">
<title>Masuk — <?= e($apsname) ?></title>
<link rel="manifest" href="<?= url('manifest.json') ?>">
<link rel="icon" href="<?= url('favicon.png') ?>">
<link rel="apple-touch-icon" href="<?= url('favicon.png') ?>">
<meta name="apple-mobile-web-app-capable" content="yes">
<link rel="stylesheet" href="<?= url('assets/css/absenku.css') ?>?v=<?= e($versi) ?>-n46">
<link rel="stylesheet" href="<?= url('assets/css/mobile-native.css') ?>?v=1.0.0">
<link rel="stylesheet" href="<?= url('assets/css/rapi-mobile.css') ?>?v=1.0.3">
<link rel="stylesheet" href="<?= url('assets/css/absenku-native-v3.css') ?>?v=3.0.0">
<style>
:root { --app-font-family: <?= $tipografi['font_stack'] ?>; }
body, body *:not(code):not(pre):not(kbd):not(samp):not(.fa):not(.fas):not(.far):not(.fab):not(.material-icons):not([class*="icon-font"]) {
  font-family: var(--app-font-family) !important;
}
</style>
</head>
<body>

<?php require_once __DIR__ . '/layout/ikon.php'; ?>

<div class="masuk-app">
  <header class="masuk-hero">
    <img class="masuk-logo" src="<?= url('dist/img/logo-absen-splash.png') ?>" alt="<?= e($apsname) ?>" width="180" height="180">
    <h1><?= e($apsname) ?></h1>
    <p><?= e($licensed ?: 'Absensi karyawan') ?></p>
  </header>

  <main class="masuk-lembar">
    <h2>Selamat datang 👋</h2>
    <p class="sub">Masuk untuk absen, mengajukan cuti, dan melihat slip gaji.</p>

    <?php if ($galat): ?>
      <div class="pesan pesan--gagal"><?= ikon('info') ?><span><?= e($galat) ?></span></div>
    <?php endif; ?>

    <form method="post" autocomplete="on" class="masuk-form">
      <?= csrf_field() ?>

      <label class="masuk-isian">
        <span class="masuk-label">Nama pengguna</span>
        <span class="masuk-kolom">
          <?= ikon('orang', 'ikon masuk-ikon') ?>
          <input type="text" id="username" name="username" required autocapitalize="none" autocorrect="off"
                 spellcheck="false" autocomplete="username" placeholder="mis. stefani"
                 value="<?= e($_POST['username'] ?? '') ?>">
        </span>
      </label>

      <label class="masuk-isian">
        <span class="masuk-label">Kata sandi</span>
        <span class="masuk-kolom sandi-bungkus">
          <?= ikon('gembok', 'ikon masuk-ikon') ?>
          <input type="password" id="password" name="password" required autocomplete="current-password"
                 placeholder="••••••••">
          <button type="button" class="sandi-lihat" aria-label="Tampilkan kata sandi" aria-pressed="false">
            <?= ikon('mata') ?><?= ikon('mata-tutup', 'ikon sembunyi') ?>
          </button>
        </span>
      </label>
      <p class="masuk-caps sembunyi" id="caps-aktif"><?= ikon('info') ?> Caps Lock sedang aktif</p>

      <?php if (email_aktif()): ?>
        <a class="masuk-lupa" href="<?= url('lupa.php') ?>">Lupa kata sandi?</a>
      <?php endif; ?>

      <label class="masuk-ingat">
        <input type="checkbox" name="ingat_saya" value="1" <?= ($_SERVER['REQUEST_METHOD'] !== 'POST' || !empty($_POST['ingat_saya'])) ? 'checked' : '' ?>>
        <span>Pertahankan sesi login di perangkat ini (30 hari)</span>
      </label>

      <button type="submit" class="btn btn--utama btn--lebar masuk-tombol">
        <?= ikon('masuk-kerja') ?> Masuk
      </button>
    </form>

    <?php if (google_aktif()): ?>
      <div class="masuk-atau"><span>atau</span></div>
      <a class="btn btn--lebar masuk-google" href="<?= url('google.php') ?>">
        <svg viewBox="0 0 48 48" width="20" height="20" aria-hidden="true"><path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z"/><path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-7.9l-6.5 5C9.5 39.6 16.2 44 24 44z"/><path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z"/></svg>
        Masuk dengan Google
      </a>
    <?php endif; ?>

    <p class="masuk-kaki">
      <?php if (!email_aktif()): ?>Lupa kata sandi? Hubungi pimpinan.<br><?php endif; ?>
      <?= e($apsname) ?> versi <?= e($versi) ?>
    </p>
  </main>
</div>

<script>
/* Caps Lock aktif = penyebab paling umum "kata sandi salah" di HP/laptop. */
(function () {
  var p = document.getElementById('password'), c = document.getElementById('caps-aktif');
  if (!p || !c) return;
  function cek(e) { if (e.getModifierState) c.classList.toggle('sembunyi', !e.getModifierState('CapsLock')); }
  p.addEventListener('keydown', cek); p.addEventListener('keyup', cek);
})();
</script>
<script src="<?= url('assets/js/absenku.js') ?>?v=<?= e($versi) ?>" defer></script>
<script src="<?= url('assets/js/tipografi.js') ?>?v=1.0.0" defer></script>
</body>
</html>
