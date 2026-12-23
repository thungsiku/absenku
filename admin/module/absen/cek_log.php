<?php
/**
 * admin/module/absen/cek_log.php — penerus.
 *
 * Modul lama ini menampilkan hal yang sama dengan detail_absen tapi dengan
 * kode terpisah, sehingga dua tampilan bisa berbeda isi. Sekarang satu saja.
 */

wajib_masuk(['Admin', 'Staff', 'Karyawan']);

$nip = ambil('id') ?: nip();
wajib_pemilik($nip);

pergi('?module=detail_absen&id=' . urlencode($nip)
    . '&periode=' . urlencode(periode_sah(ambil('periode') ?: null)));
