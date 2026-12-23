<?php
/**
 * admin/module/absen/hapus_absen.php — hapus satu baris absensi.
 *
 * Dulu berupa tautan GET yang hanya dijaga confirm() di browser (temuan T-7).
 * Kini POST bertoken, dan fotonya ikut dibersihkan supaya tidak menumpuk.
 */

wajib_masuk(['Admin']);
csrf_wajib();

$id      = angka('id');
$nip     = kirim('nip');
$periode = periode_sah(kirim('periode'));
$balik   = '?module=detail_absen&id=' . urlencode($nip) . '&periode=' . urlencode($periode);

$a = q1('SELECT * FROM absen_log WHERE id = ? LIMIT 1', [$id]);
if (!$a) {
    kabar('Catatan absensi sudah tidak ada.', 'awas');
    pergi($balik);
}

$dir = dirname(__DIR__, 2) . '/../karyawan/module/absen_log/upload';
foreach (['foto_masuk', 'foto_keluar'] as $kolom) {
    $nama = (string) $a[$kolom];
    if ($nama === '' || str_contains($nama, '/')) continue;
    $path = realpath($dir . '/' . $nama);
    if ($path && str_starts_with($path, realpath($dir) . DIRECTORY_SEPARATOR)) {
        @unlink($path);
    }
}

qubah('DELETE FROM absen_log WHERE id = ?', [$id]);

kabar('Absensi ' . tgl($a['tanggal'], 'sedang') . ' dihapus. '
    . 'Rekap perlu disimpan ulang agar angkanya ikut berubah.', 'sukses');
pergi($balik);
