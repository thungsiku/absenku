<?php
/**
 * karyawan/module/cuti/hapus_cuti.php
 * Pengajuan tidak boleh dibatalkan karyawan — biar log/riwayat tetap ada.
 */

wajib_masuk(['Karyawan']);
csrf_wajib();

kabar('Pengajuan cuti/izin/sakit tidak bisa dibatalkan. Biarkan admin yang memutuskan agar riwayat tetap tercatat.', 'awas');
pergi('?module=cuti');
