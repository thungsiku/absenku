<?php
/**
 * admin/module/lembur/hapus_lembur.php
 */

wajib_masuk(['Admin']);
csrf_wajib();

$id      = angka('id');
$nip     = kirim('nip');
$periode = periode_sah(kirim('periode'));

qubah('DELETE FROM lembur WHERE id = ?', [$id]);
kabar('Catatan lembur dihapus.', 'sukses');
pergi('?module=detail_lembur&id=' . urlencode($nip) . '&periode=' . urlencode($periode));
