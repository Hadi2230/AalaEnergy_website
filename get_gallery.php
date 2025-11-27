<?php
// get_gallery.php - برای گالری تصاویر و ویدیوها
header('Content-Type: application/json; charset=utf-8');

$host = 'localhost';
$dbname = 'aalaniro_aalaenergy_com_db';
$username = 'aalaniro_aalaenergy_user';
$password = 'A@laEne2025!#v2';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username, 
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch(PDOException $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'خطا در اتصال به پایگاه داده',
        'data' => []
    ]);
    exit;
}

try {
    // دریافت پارامترها
    $media_type = $_GET['media_type'] ?? 'all';
    
    // ساخت کوئری
    $sql = "SELECT * FROM gallery_media WHERE is_active = 1";
    $params = [];
    
    if ($media_type !== 'all') {
        $sql .= " AND media_type = ?";
        $params[] = $media_type;
    }
    
    $sql .= " ORDER BY sort_order ASC, upload_date DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $media = $stmt->fetchAll();
    
    // پردازش داده‌ها
    foreach ($media as &$item) {
        $item['file_url'] = $item['file_path'];
        $item['file_exists'] = file_exists($_SERVER['DOCUMENT_ROOT'] . $item['file_path']);
        $item['file_size_formatted'] = formatFileSize($item['file_size']);
    }
    
    echo json_encode([
        'status' => 'success',
        'count' => count($media),
        'data' => $media
    ]);
    
} catch(PDOException $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'خطا در دریافت مدیاها',
        'data' => []
    ]);
}

function formatFileSize($bytes) {
    if ($bytes == 0) return '0 B';
    $units = ['B', 'KB', 'MB', 'GB'];
    $i = floor(log($bytes, 1024));
    return round($bytes / pow(1024, $i), 2) . ' ' . $units[$i];
}
?>