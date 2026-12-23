<?php
/** Penerus ke rincian slip. */
wajib_masuk(['Karyawan']);
pergi('?module=detail_payroll&periode=' . urlencode(periode_sah(ambil('periode') ?: null)));
