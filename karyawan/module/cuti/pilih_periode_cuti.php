<?php
/** Penerus — lihat cuti_periode_lain.php. */
wajib_masuk(['Karyawan']);
pergi('?module=cuti&tahun=' . urlencode(ambil('tahun') ?: date('Y')));
