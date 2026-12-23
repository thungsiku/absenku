<?php
wajib_masuk(['Admin']);
$nip = ambil('nip') ?: ambil('id') ?: '';
pergi($nip ? '?module=detail_pinjaman&id=' . urlencode($nip) : '?module=pinjaman');
