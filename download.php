<?php
// download.php?key=brochure-2025
session_start();
require 'config.php'; // اتصال $pdo یا تنظیمات DB

$key = $_GET['key'] ?? '';
if(!$key){ http_response_code(400); echo "Bad Request"; exit; }

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
$ref = $_SERVER['HTTP_REFERER'] ?? '';
$sess = session_id() ?: null;

try{
  // لاگ دانلود
  $stmt = $pdo->prepare("INSERT INTO download_logs (file_key, visitor_ip, user_agent, referrer, session_id) VALUES (?, ?, ?, ?, ?)");
  $stmt->execute([$key, $ip, $ua, $ref, $sess]);

  // آپدیت شمارش کلی در جدول catalogs (در صورت وجود)
  $pdo->prepare("UPDATE catalogs SET downloads = downloads + 1 WHERE file_key = ?")->execute([$key]);

  // پیدا کردن مسیر فایل
  $stmt = $pdo->prepare("SELECT storage_path, file_name FROM catalogs WHERE file_key = ?");
  $stmt->execute([$key]);
  $row = $stmt->fetch(PDO::FETCH_ASSOC);
  if($row){
    $path = $row['storage_path'];
    $name = $row['file_name'] ?: basename($path);
    // اگر فایل در سرور است
    if(file_exists($path)){
      header('Content-Type: application/pdf');
      header('Content-Disposition: attachment; filename="'.basename($name).'"');
      header('Content-Length: '.filesize($path));
      readfile($path);
      exit;
    } else {
      // اگر از S3 یا CDN استفاده می‌کنی می‌تونی به URL ریدایرکت کنی
      // $signed = generate_signed_url($path);
      // header('Location: ' . $signed); exit;
      http_response_code(404); echo "File not found"; exit;
    }
  } else {
    http_response_code(404); echo "Catalog not found"; exit;
  }
}catch(PDOException $e){
  error_log($e->getMessage());
  http_response_code(500); echo "Server error"; exit;
}
