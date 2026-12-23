<?php
/**
 * Endpoint polling untuk aktivitas baru Admin.
 */

wajib_masuk(['Admin', 'Staff']);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

if (!jejak_pastikan_tabel()) {
    http_response_code(503);
    echo json_encode(['ok' => false, 'error' => 'Log aktivitas belum tersedia.']);
    exit;
}

$after = max(0, (int) ($_GET['after'] ?? 0));
$items = qall(
    "SELECT j.id, j.waktu, j.pelaku, j.peran, j.aksi,
            COALESCE(u.nama, j.pelaku) AS nama_pelaku
       FROM jejak j
  LEFT JOIN user u ON u.username = j.pelaku COLLATE utf8mb4_general_ci
      WHERE j.id > ? AND j.peran IN ('Admin','Staff','Karyawan')
   ORDER BY j.id ASC
      LIMIT 20",
    [$after]
);
foreach ($items as &$item) {
    $item['label'] = label_aksi_jejak((string) $item['aksi']);
}
unset($item);

echo json_encode(
    ['ok' => true, 'items' => $items],
    JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
);
