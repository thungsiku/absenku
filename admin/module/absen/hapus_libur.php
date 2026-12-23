<?php
/**
 * admin/module/absen/hapus_libur.php — batalkan tanda libur nasional.
 * Baris absen_log berketerangan LN pada tanggal itu ikut dibersihkan.
 */

wajib_masuk(['Admin']);
csrf_wajib();

$id      = angka('id');
$periode = periode_sah(kirim('periode'));

$l = q1('SELECT * FROM libur WHERE id = ? LIMIT 1', [$id]);
if (!$l) {
    kabar('Data libur sudah tidak ada.', 'awas');
    pergi('?module=libur_nasional&periode=' . urlencode($periode));
}

$hapus = qubah("DELETE FROM absen_log WHERE tanggal = ? AND keterangan = 'LN'", [$l['tanggal']]);
qubah('DELETE FROM libur WHERE id = ?', [$id]);

kabar('Tanda libur ' . tgl($l['tanggal'], 'sedang') . ' dihapus dari ' . $hapus . ' catatan absensi.', 'sukses');
pergi('?module=libur_nasional&periode=' . urlencode($periode));
