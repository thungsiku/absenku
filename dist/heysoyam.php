<?php
/**
 * dist/heysoyam.php — penerus untuk modul lama.
 *
 * INILAH penyebab HTTP 500 setelah login di lingkungan lokal.
 *
 * Berkas lama berisi baris ini:
 *
 *     $koneksi = mysqli_connect("localhost","logw6996_thungsi","GampangSekali","logw6996_mulia");
 *
 * Kredensial itu milik server produksi, bukan komputer lokal. Di localhost
 * koneksinya ditolak. Sebelumnya kegagalan itu hanya memunculkan warning dan
 * halaman tetap tampil setengah jalan; setelah bootstrap mengaktifkan
 * pelaporan mysqli yang ketat, kegagalan yang sama melempar pengecualian dan
 * menghentikan halaman — muncullah 500 kosong itu.
 *
 * Versi ini memakai ulang koneksi dan pengaturan yang sudah dimuat bootstrap.
 */

if (!isset($GLOBALS['db']) || !($GLOBALS['db'] instanceof mysqli)) {
    require_once __DIR__ . '/../core/bootstrap.php';
}

$koneksi = $GLOBALS['db'];

/* Nama variabel dipertahankan persis seperti yang dipakai modul lama. */
$hey              = $GLOBALS['app']              ?? [];
$apsname          = $GLOBALS['apsname']          ?? 'AbsenKu';
$versi            = $GLOBALS['versi']            ?? '2.0';
$licensed         = $GLOBALS['licensed']         ?? '';
$api_whatsapp     = $GLOBALS['api_whatsapp']     ?? '';
$api_google       = $hey['api_google']           ?? '';
$telp_pemilik     = $GLOBALS['telp_pemilik']     ?? '';
$website          = $GLOBALS['website']          ?? '';
$rekening_pemilik = $GLOBALS['rekening_pemilik'] ?? '';
$stempel          = $hey['stempel']              ?? 0;
$peraturan        = $hey['peraturan']            ?? '';
$pusat_bantuan    = $hey['pusat_bantuan']        ?? '';
