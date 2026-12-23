<?php
/* Berkas ini bisa dibuka DUA cara: lewat router (?module=excel_gaji) yang
   memeriksa kewenangan, dan langsung sebagai berkas
   (admin/module/penggajian/excel_gaji.php?bulan=01-2026) yang melewati
   router sama sekali. Jalur kedua itu sebelumnya tanpa pemeriksaan login
   apa pun, sehingga siapa saja yang tahu alamatnya bisa mengunduh data
   gaji seluruh karyawan. Penjaga di bawah menutupnya: bila bootstrap belum
   dimuat, permintaan dibelokkan ke router. */
if (!function_exists('wajib_masuk')) {
    $p = (string) ($_GET['periode'] ?? $_GET['bulan'] ?? '');
    header('Location: ../../index.php?module=excel_gaji&periode=' . rawurlencode($p));
    exit;
}

wajib_masuk(['Admin']);

require __DIR__ . '/vendor/autoload.php'; // autoload PhpSpreadsheet


use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

/* periode_sah() hanya meloloskan bentuk MM-YYYY. Nilai ini ditempel ke SQL
   di bawah, jadi menyaringnya di sini menutup celah SQL injection tanpa
   harus menulis ulang seluruh berkas warisan ini. */
$periode = periode_sah($_GET['periode'] ?? $_GET['bulan'] ?? null);
$ref     = substr($periode, 0, 2) . substr($periode, 3, 4);

// Buat spreadsheet baru
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Judul
$sheet->setCellValue('A1', "Payroll Karyawan Periode $periode");
$sheet->mergeCells('A1:D1');
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
$sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// Header tabel
$sheet->setCellValue('A3', 'NAMA');
$sheet->setCellValue('B3', 'NO REKENING');
$sheet->setCellValue('C3', 'NOMINAL GAJI');
$sheet->setCellValue('D3', 'KETERANGAN');

// Header bold & center
$sheet->getStyle('A3:D3')->getFont()->setBold(true);
$sheet->getStyle('A3:D3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

/* Query memakai prepared statement lewat qall(), bukan menempel nilai ke
   dalam string SQL. Baris kedua dulu menempel $d[id_karyawan] yang berasal
   dari database — aman hari ini, tapi menjadi celah begitu ada satu nip
   berisi tanda kutip. */
$baris  = qall('SELECT * FROM gaji_rekap WHERE periode = ?', [$periode]);
$rowNum = 4;
foreach ($baris as $d) {
    $dbky = q1('SELECT * FROM karyawan WHERE nip = ? LIMIT 1', [$d['id_karyawan']]) ?: [];

    $sheet->setCellValue("A$rowNum", $dbky['nama'] ?? $d['id_karyawan']);
    $sheet->setCellValueExplicit("B$rowNum", (string) ($dbky['rekening'] ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
    $sheet->setCellValue("C$rowNum", $d['take_home']);
    $sheet->setCellValue("D$rowNum", "Payroll periode $ref");

    // Alignment per kolom
    $sheet->getStyle("A$rowNum")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);    // Nama kiri
    $sheet->getStyle("B$rowNum")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);  // Rekening tengah
    $sheet->getStyle("C$rowNum")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);   // Nominal kanan
    $sheet->getStyle("D$rowNum")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);  // Keterangan tengah

    $rowNum++;
}

// Bikin border tabel rapat
$sheet->getStyle("A3:D" . ($rowNum - 1))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

// Auto size kolom
foreach (range('A', 'D') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

// Simpan output ke browser
$filename = "laporan-payroll-" . $periode . ".xlsx";
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header("Content-Disposition: attachment; filename=\"$filename\"");
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
