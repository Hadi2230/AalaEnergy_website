<?php
session_start();

// بررسی ورود ادمین
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(401);
    exit('دسترسی غیرمجاز');
}

$host = 'localhost';
$dbname = 'aalaniro_aalaenergy_com_db';
$username = 'aalaenergy_user';
$password = 'PASSWORD_HERE';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e){
    exit('خطا در اتصال به دیتابیس');
}

$format = $_GET['format'] ?? 'csv'; // csv یا excel

$stmt = $pdo->prepare("SELECT * FROM consultation_requests ORDER BY submission_date DESC");
$stmt->execute();
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($format === 'excel') {
    require 'vendor/autoload.php'; // اگر از PhpSpreadsheet استفاده می‌کنید
    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    
    if (count($data) > 0) {
        $sheet->fromArray(array_keys($data[0]), NULL, 'A1');
        $sheet->fromArray(array_map('array_values', $data), NULL, 'A2');
    }
    
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="AalaEnergy_Export.xlsx"');
    $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
    $writer->save('php://output');
} else {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="AalaEnergy_Export.csv"');
    $out = fopen('php://output','w');
    if(count($data)>0) fputcsv($out,array_keys($data[0]));
    foreach($data as $row) fputcsv($out,$row);
    fclose($out);
}
?>
