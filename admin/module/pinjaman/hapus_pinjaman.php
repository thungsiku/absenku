<?php
/**
 * admin/module/pinjaman/hapus_pinjaman.php — hapus SATU pinjaman beserta
 * riwayat pembayarannya sendiri.
 *
 * Versi lama menjalankan DELETE FROM pinjaman_trx WHERE id_karyawan = ?,
 * yang menghapus SELURUH riwayat pinjaman orang itu — termasuk pinjaman lain
 * yang tidak diminta dihapus. Sekarang yang dihapus hanya baris yang
 * menempel ke id pinjaman ini.
 */

wajib_masuk(['Admin']);
csrf_wajib();

$id = (int) (kirim('id_pinjaman') ?: kirim('id'));
$p  = $id > 0 ? pinjaman_satu($id) : null;

if (!$p) {
    kabar('Pinjaman tidak ditemukan.', 'gagal');
    pergi('?module=pinjaman');
}

$nip = (string) $p['id_karyawan'];

qubah('DELETE FROM pinjaman_trx WHERE id_pinjaman = ?', [$id]);
qubah('DELETE FROM pinjaman WHERE id = ?', [$id]);

catat_jejak('pinjaman_hapus', $nip, 'pinjaman#' . $id . ' ' . $p['judul']);
kabar('Pinjaman "' . $p['judul'] . '" dihapus beserta riwayatnya.', 'sukses');
pergi('?module=detail_pinjaman&id=' . urlencode($nip));
