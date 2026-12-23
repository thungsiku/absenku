<?php
/** Penerus — pemilihan tahun sudah menempel di halaman Cuti. */
wajib_masuk(['Karyawan']);
pergi('?module=cuti&tahun=' . urlencode(ambil('tahun') ?: date('Y')));
