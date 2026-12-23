<?php
require_once __DIR__ . '/core/bootstrap.php';

catat_jejak('logout', (string) ($_SESSION['username'] ?? ''), 'level=' . ($_SESSION['level'] ?? ''));

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
              $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Clear-Site-Data: "cache"');
// Redirect dengan replace di sisi klien agar back tidak kembali ke sesi lama
$ke = url('index.php');
echo '<!doctype html><meta charset=utf-8><script>try{history.replaceState(null,"","' . htmlspecialchars($ke, ENT_QUOTES) . '");}catch(e){}location.replace(' . json_encode($ke) . ');</script><p>Keluar… <a href="' . htmlspecialchars($ke, ENT_QUOTES) . '">Lanjut</a></p>';
exit;
