<?php
/**
 * layout/layar_masuk.php — kerangka halaman di luar login
 * (masuk, lupa kata sandi, atur ulang kata sandi).
 */

require_once __DIR__ . '/ikon.php';

function layar_masuk_awal(string $judul): void
{
    global $apsname, $licensed, $versi;
    ?><!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#5840ef">
<meta name="robots" content="noindex">
<title><?= e($judul) ?> — <?= e($apsname) ?></title>
<link rel="manifest" href="<?= url('manifest.json') ?>">
<link rel="icon" href="<?= url('favicon.png') ?>">
<link rel="apple-touch-icon" href="<?= url('favicon.png') ?>">
<meta name="apple-mobile-web-app-capable" content="yes">
<link rel="stylesheet" href="<?= url('assets/css/absenku.css') ?>?v=<?= e($versi) ?>-n46">
<link rel="stylesheet" href="<?= url('assets/css/mobile-native.css') ?>?v=1.0.0">
<link rel="stylesheet" href="<?= url('assets/css/rapi-mobile.css') ?>?v=1.1.1">
</head>
<body>
<div class="masuk-app">
  <header class="masuk-hero">
    <img class="masuk-logo" src="<?= url('dist/img/logo-absen-splash.png') ?>" alt="<?= e($apsname) ?>" width="180" height="180">
    <h1><?= e($apsname) ?></h1>
    <p><?= e($licensed ?: 'Absensi karyawan') ?></p>
  </header>
  <main class="masuk-lembar">
<?php
}

function layar_masuk_akhir(): void
{
    global $apsname, $versi;
    ?>
    <p class="masuk-kaki"><?= e($apsname) ?> versi <?= e($versi) ?></p>
  </main>
</div>
<script src="<?= url('assets/js/absenku.js') ?>?v=<?= e($versi) ?>" defer></script>
</body>
</html>
<?php
}
