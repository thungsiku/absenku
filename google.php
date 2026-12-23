<?php
/**
 * google.php — Masuk dengan Google (OAuth 2.0 / OpenID Connect).
 *
 * 1. Tanpa ?code  → arahkan ke halaman izin Google (dengan state acak).
 * 2. Dengan ?code → tukar code ke token di server Google, baca email dari
 *    id_token, lalu cocokkan ke akun yang emailnya terdaftar.
 *
 * Redirect URI yang didaftarkan di Google Cloud: {alamat aplikasi}/google.php
 */

declare(strict_types=1);

require_once __DIR__ . '/core/bootstrap.php';

akun_kolom_pastikan();
$app = q1('SELECT * FROM heysoyam WHERE id = 1') ?: $app;

function google_gagal(string $pesan): void
{
    $_SESSION['masuk_galat'] = $pesan;
    pergi(url('index.php'));
}

if (!google_aktif()) google_gagal('Masuk dengan Google belum diaktifkan.');

$redirect = alamat_aplikasi() . '/google.php';

// --- 1. Mulai ---------------------------------------------------------------
if (!isset($_GET['code']) && !isset($_GET['error'])) {
    $_SESSION['google_state'] = bin2hex(random_bytes(16));
    $_SESSION['google_nonce'] = bin2hex(random_bytes(16));
    pergi('https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
        'client_id'     => akun_set('google_client_id'),
        'redirect_uri'  => $redirect,
        'response_type' => 'code',
        'scope'         => 'openid email profile',
        'state'         => $_SESSION['google_state'],
        'nonce'         => $_SESSION['google_nonce'],
        'prompt'        => 'select_account',
    ]));
}

// --- 2. Kembali dari Google --------------------------------------------------
if (isset($_GET['error'])) google_gagal('Masuk dengan Google dibatalkan.');

$state = (string) ($_GET['state'] ?? '');
if (empty($_SESSION['google_state']) || !hash_equals((string) $_SESSION['google_state'], $state)) {
    google_gagal('Sesi masuk Google tidak cocok. Coba lagi.');
}
$nonce = (string) ($_SESSION['google_nonce'] ?? '');
unset($_SESSION['google_state'], $_SESSION['google_nonce']);

$ch = curl_init('https://oauth2.googleapis.com/token');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => http_build_query([
        'code'          => (string) $_GET['code'],
        'client_id'     => akun_set('google_client_id'),
        'client_secret' => akun_set('google_client_secret'),
        'redirect_uri'  => $redirect,
        'grant_type'    => 'authorization_code',
    ]),
    CURLOPT_TIMEOUT        => 15,
]);
$res  = curl_exec($ch);
$code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
$tok = is_string($res) ? json_decode($res, true) : null;
if ($code !== 200 || empty($tok['id_token'])) {
    error_log('google token ' . $code . ': ' . substr((string) $res, 0, 300));
    google_gagal('Google menolak permintaan masuk. Periksa Client ID/Secret dan Redirect URI di Pengaturan aplikasi.');
}

// id_token diterima langsung dari Google lewat HTTPS dengan client secret,
// jadi isinya bisa dipercaya; tetap periksa penerbit, tujuan, masa berlaku & nonce.
$bagian = explode('.', (string) $tok['id_token']);
$isi = json_decode((string) base64_decode(strtr($bagian[1] ?? '', '-_', '+/')), true) ?: [];
$sah = in_array($isi['iss'] ?? '', ['https://accounts.google.com', 'accounts.google.com'], true)
    && ($isi['aud'] ?? '') === akun_set('google_client_id')
    && (int) ($isi['exp'] ?? 0) > time()
    && ($nonce === '' || hash_equals($nonce, (string) ($isi['nonce'] ?? '')));
if (!$sah) google_gagal('Data dari Google tidak sah. Coba lagi.');
if (empty($isi['email']) || empty($isi['email_verified'])) {
    google_gagal('Email akun Google ini belum terverifikasi.');
}

$email = strtolower((string) $isi['email']);
$u = akun_dari_email($email);
if (!$u) {
    catat_jejak('login_google_ditolak', $email);
    google_gagal('Email ' . $email . ' belum terdaftar di ' . ($GLOBALS['apsname'] ?? 'AbsenKu')
        . '. Isi email ini di profil Anda (karyawan) atau minta admin menambahkannya.');
}

$g = masuk_sebagai($u, 'google');
google_gagal($g);
