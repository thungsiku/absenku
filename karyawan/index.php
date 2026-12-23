<?php
/**
 * karyawan/index.php — titik masuk peran Karyawan.
 *
 * Seluruh isi lama (190 baris HTML + CSS + pengecekan sesi) pindah ke
 * core/ dan layout/. Yang tersisa hanya tiga baris.
 */

require_once __DIR__ . '/../core/bootstrap.php';
require_once __DIR__ . '/../core/router.php';

wajib_masuk(['Karyawan']);
jalankan_router(__DIR__ . '/module');
