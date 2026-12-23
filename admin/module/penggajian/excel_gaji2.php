<?php
    include '../../../koneksi.php';
    include '../../../dist/heysoyam.php';
    
    $periode = $_GET['bulan'];
    $ref     = substr($periode,0,2).substr($periode,3,4);
    
require 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
 
$sheet->setCellValue('A1', 'NAMA');
$sheet->setCellValue('B1', 'NO REKENING');
$sheet->setCellValue('C1', 'NOMINAL GAJI');
$sheet->setCellValue('D1', 'KETERANGAN');

$data = mysqli_query($koneksi,"SELECT * FROM gaji_rekap WHERE periode='$periode'");
$i = 2;

while($d = mysqli_fetch_array($data))
{
 $dbky = mysqli_fetch_array(mysqli_query($koneksi,"SELECT * FROM karyawan WHERE nip='$d[id_karyawan]'"));

    $sheet->setCellValue('A'.$i, $dbky['nama']);
    $sheet->setCellValue('B'.$i, $dbky['rekening']);
    $sheet->setCellValue('C'.$i, $d['take_home']); 
    $sheet->setCellValue('D'.$i, 'Payroll periode'.$ref); 
    $i++;
}
 
$writer = new Xlsx($spreadsheet);
// $writer->save('Payroll.xlsx');
echo "<script>window.location = 'Payroll.xlsx'</script>";
?>