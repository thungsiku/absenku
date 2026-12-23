<?php
/**
 * admin/module/penggajian/detail_laporan_gaji.php — penerus ke laporan_gaji.
 *
 * Berkas lama di sini menyusun query dengan menempel $_GET langsung,
 * memakai error_reporting(0), dan menjumlahkan kolom gaji_rekap yang sudah
 * tidak ada lagi sehingga seluruh angka tampil Rp 0. Isinya kini ditangani
 * laporan_gaji.php, dan alamat lama tetap bekerja lewat pengalihan ini
 * supaya tautan atau bookmark yang sudah tersebar tidak mati.
 */

wajib_masuk(['Admin']);

pergi('?module=laporan_gaji&periode=' . urlencode(periode_sah(ambil('periode') ?: null)));
