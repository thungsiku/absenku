<?php
/** Penerus — satu versi cetak saja, supaya tidak ada dua slip berbeda isi. */
wajib_masuk(['Admin', 'Karyawan']);
pergi('?module=print_slip_gaji&id=' . urlencode(ambil('id') ?: ambil('nip') ?: nip())
    . '&periode=' . urlencode(periode_sah(ambil('periode') ?: null)));
