<?php
/**
 * Penerus — alias lama untuk halaman utama cuti admin.
 */
wajib_masuk(['Admin', 'Staff']);
pergi('?module=cuti&tahun=' . urlencode(ambil('tahun') ?: date('Y')));
