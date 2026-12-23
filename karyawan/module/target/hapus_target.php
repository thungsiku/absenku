<?php
/**
 * karyawan/module/target/hapus_target.php
 * Pending tidak boleh dihapus — supaya jejak/log tetap ada.
 */

wajib_masuk(['Karyawan']);
csrf_wajib();

$periode = periode_sah(kirim('periode') ?: ambil('periode'));
kabar('Pengajuan target tidak bisa dibatalkan. Biarkan admin yang memutuskan, agar riwayat tetap tercatat.', 'awas');
pergi('?module=target&periode=' . urlencode($periode));
