<?php
/**
 * Penerus. Pengajuan tidak diubah, melainkan dibatalkan lalu dibuat ulang —
 * mengubah rentang tanggal berarti membongkar baris per-tanggal yang sudah
 * tersimpan, dan itu sumber data ganda di versi lama.
 */
wajib_masuk(['Karyawan']);
pergi('?module=detail_cuti&id=' . angka('id'));
