<?php
/**
 * Penerus. Target tidak diubah setelah dikirim — bukti fotonya adalah inti
 * pengajuan, jadi mengubahnya sama dengan mengajukan ulang.
 */
wajib_masuk(['Karyawan']);
pergi('?module=target&periode=' . urlencode(periode_sah(ambil('periode') ?: null)));
