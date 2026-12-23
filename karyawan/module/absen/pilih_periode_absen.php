<?php
/**
 * Penerus. Pemilihan periode kini memakai <input type="month"> yang menempel
 * di halaman absensi, bukan halaman tersendiri.
 */
wajib_masuk(['Karyawan']);
pergi('?module=detail_absen&periode=' . urlencode(periode_sah(ambil('periode') ?: null)));
