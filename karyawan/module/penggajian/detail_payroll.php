<?php
/**
 * Sisi karyawan memuat berkas slip yang sama dengan admin, supaya angka yang
 * dilihat karyawan tidak pernah berbeda dari yang dilihat admin.
 * wajib_pemilik() di dalamnya menjaga agar hanya slip sendiri yang terbuka.
 */
require dirname(__DIR__, 3) . '/admin/module/penggajian/detail_payroll.php';
