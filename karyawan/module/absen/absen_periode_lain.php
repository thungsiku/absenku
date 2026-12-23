<?php
wajib_masuk(['Karyawan']);
pergi('?module=detail_absen&periode=' . urlencode(periode_sah(ambil('periode') ?: null)));
