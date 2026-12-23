<?php
/** Penerus ke versi cetak. */
wajib_masuk(['Karyawan']);
pergi('?module=print_slip&periode=' . urlencode(periode_sah(ambil('periode') ?: null)));
