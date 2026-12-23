<?php
/**
 * Jumlah notifikasi belum dibaca milik karyawan yang sedang masuk.
 */
wajib_masuk(['Karyawan']);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

$nip = nip();
$periode = date('m-Y');
$ids = [];

foreach (qall(
    'SELECT id FROM onday_temp WHERE id_karyawan = ? ORDER BY tanggal DESC LIMIT 20',
    [$nip]
) as $row) {
    $ids[] = 'onday-' . (int) $row['id'];
}
foreach (qall(
    'SELECT MIN(id) AS id FROM permohonan_cuti WHERE id_karyawan = ? GROUP BY jenis_pengajuan, tgl_mulai, tgl_selesai ORDER BY tgl_mulai DESC LIMIT 15',
    [$nip]
) as $row) {
    $ids[] = 'cuti-' . (int) $row['id'];
}
foreach (qall(
    'SELECT id FROM target WHERE nip = ? ORDER BY tanggal DESC LIMIT 15',
    [$nip]
) as $row) {
    $ids[] = 'target-' . (int) $row['id'];
}
if (q1(
    'SELECT 1 FROM gaji_rekap WHERE id_karyawan = ? AND periode = ? LIMIT 1',
    [$nip, $periode]
)) {
    $ids[] = 'slip-' . $periode;
}

$dibaca = notif_map_dibaca($nip);
$belum_dibaca = 0;
foreach ($ids as $id) {
    if (empty($dibaca[$id])) $belum_dibaca++;
}

echo json_encode(['ok' => true, 'unread' => $belum_dibaca]);
