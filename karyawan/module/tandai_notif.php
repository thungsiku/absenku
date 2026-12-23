<?php
wajib_masuk(['Karyawan']);
header('Content-Type: application/json; charset=utf-8');

$nip = nip();
$id  = trim((string) ($_POST['id'] ?? $_GET['id'] ?? ''));
if ($id !== '') {
    notif_tandai($nip, $id);
}

/* Hitung sisa belum dibaca (sumber sama dengan lonceng) */
$ids = [];
try {
    foreach (qall("SELECT id FROM onday_temp WHERE id_karyawan = ? ORDER BY tanggal DESC LIMIT 20", [$nip]) as $r) {
        $ids[] = 'onday-' . (int) $r['id'];
    }
    foreach (qall("SELECT MIN(id) id FROM permohonan_cuti WHERE id_karyawan = ? GROUP BY jenis_pengajuan, tgl_mulai, tgl_selesai ORDER BY tgl_mulai DESC LIMIT 15", [$nip]) as $r) {
        $ids[] = 'cuti-' . (int) $r['id'];
    }
    foreach (qall("SELECT id FROM target WHERE nip = ? ORDER BY tanggal DESC LIMIT 15", [$nip]) as $r) {
        $ids[] = 'target-' . (int) $r['id'];
    }
    $periode = date('m-Y');
    if (q1('SELECT 1 FROM gaji_rekap WHERE id_karyawan = ? AND periode = ? LIMIT 1', [$nip, $periode])) {
        $ids[] = 'slip-' . $periode;
    }
} catch (Throwable $e) {}

$dibaca = notif_map_dibaca($nip);
$sisa = 0;
foreach ($ids as $k) {
    if (empty($dibaca[$k])) $sisa++;
}

echo json_encode(['ok' => true, 'sisa' => $sisa, 'id' => $id]);
exit;
