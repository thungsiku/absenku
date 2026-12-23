<?php
wajib_masuk(['Admin']);
$nip = ambil('id') ?: ambil('nip');
$periode = periode_sah(ambil('periode') ?: null);
pergi('?module=detail_lembur&id=' . urlencode($nip) . '&periode=' . urlencode($periode));
