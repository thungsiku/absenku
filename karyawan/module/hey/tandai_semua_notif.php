<?php
/**
 * Tandai semua notifikasi sudah dibaca.
 */
wajib_masuk(['Karyawan']);
header('Content-Type: application/json; charset=utf-8');

$nip = nip();
$ids = [];
try {
    foreach (qall("SELECT id FROM onday_temp WHERE id_karyawan = ? ORDER BY tanggal DESC LIMIT 40", [$nip]) as $r) {
        $ids[] = 'onday-' . (int) $r['id'];
    }
    foreach (qall("SELECT MIN(id) id FROM permohonan_cuti WHERE id_karyawan = ? GROUP BY jenis_pengajuan, tgl_mulai, tgl_selesai ORDER BY tgl_mulai DESC LIMIT 30", [$nip]) as $r) {
        $ids[] = 'cuti-' . (int) $r['id'];
    }
    foreach (qall("SELECT id FROM target WHERE nip = ? ORDER BY tanggal DESC LIMIT 30", [$nip]) as $r) {
        $ids[] = 'target-' . (int) $r['id'];
    }
    $periode = date('m-Y');
    if (q1('SELECT 1 FROM gaji_rekap WHERE id_karyawan = ? AND periode = ? LIMIT 1', [$nip, $periode])) {
        $ids[] = 'slip-' . $periode;
    }
} catch (Throwable $e) {}

notif_tandai_semua($nip, $ids);

echo json_encode(['ok' => true, 'sisa' => 0, 'jumlah' => count($ids)]);
exit;
