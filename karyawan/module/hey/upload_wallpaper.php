<?php
/**
 * Unggah wallpaper jam + banner profil.
 * Resize max 600px, replace file lama per NIP.
 */
wajib_masuk(['Karyawan']);
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'pesan' => 'Metode tidak diizinkan']);
    exit;
}

$nip = preg_replace('/\D/', '', (string) nip());
if ($nip === '') {
    echo json_encode(['ok' => false, 'pesan' => 'NIP tidak valid']);
    exit;
}

if (empty($_FILES['gambar']) || !is_array($_FILES['gambar'])) {
    echo json_encode(['ok' => false, 'pesan' => 'Tidak ada berkas']);
    exit;
}

$f = $_FILES['gambar'];
if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    echo json_encode(['ok' => false, 'pesan' => 'Unggah gagal']);
    exit;
}
if ($f['size'] > MAKS_FOTO_MB * 1024 * 1024) {
    echo json_encode(['ok' => false, 'pesan' => 'Maksimal ' . MAKS_FOTO_MB . ' MB']);
    exit;
}

$info = @getimagesize($f['tmp_name']);
$mime = $info['mime'] ?? '';
$src = null;
if ($mime === 'image/jpeg') $src = @imagecreatefromjpeg($f['tmp_name']);
elseif ($mime === 'image/png') $src = @imagecreatefrompng($f['tmp_name']);
elseif ($mime === 'image/webp' && function_exists('imagecreatefromwebp')) $src = @imagecreatefromwebp($f['tmp_name']);

if (!$src) {
    echo json_encode(['ok' => false, 'pesan' => 'Format harus JPG, PNG, atau WebP']);
    exit;
}

$w = imagesx($src);
$h = imagesy($src);
$max = 600;
if ($w > $max || $h > $max) {
    $scale = min($max / $w, $max / $h);
    $nw = max(1, (int) round($w * $scale));
    $nh = max(1, (int) round($h * $scale));
    $dst = imagecreatetruecolor($nw, $nh);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    imagedestroy($src);
    $src = $dst;
    $w = $nw; $h = $nh;
}

$dir = dirname(__DIR__, 3) . '/dist/img/wallpaper';
if (!is_dir($dir)) @mkdir($dir, 0755, true);

# Hapus file lama nip (replace)
foreach (glob($dir . '/wp_' . $nip . '.*') ?: [] as $lama) {
    @unlink($lama);
}

$nama = 'wp_' . $nip . '.jpg';
$path = $dir . '/' . $nama;
imagejpeg($src, $path, 85);
imagedestroy($src);
@chmod($path, 0644);

$url = url('dist/img/wallpaper/' . $nama) . '?t=' . time();
echo json_encode(['ok' => true, 'url' => $url, 'pesan' => 'Wallpaper disimpan']);
exit;
