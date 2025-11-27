<?php
// track_download.php
require_once 'config.php';

$file_key = $_GET['file'] ?? 'default';
$allowed_files = [
    'catalog-2025' => [
        'filename' => 'AE EV DCAC CHARGER CATALOG 2025.pdf',
        'path' => 'catalogs/AE EV DCAC CHARGER CATALOG 2025.pdf'
    ]
];

if(isset($allowed_files[$file_key])) {
    $file_info = $allowed_files[$file_key];
    $filename = $file_info['filename'];
    $filepath = $file_info['path'];
    
    if(file_exists($filepath)) {
        // ثبت دانلود
        try {
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            
            // شروع تراکنش
            $pdo->beginTransaction();
            
            // ثبت در لاگ دانلود
            $stmt = $pdo->prepare("INSERT INTO download_logs (file_key, ip_address) VALUES (?, ?)");
            $stmt->execute([$file_key, $ip]);
            
            // آپدیت آمار کلی دانلودها
            $today = date('Y-m-d');
            
            // بررسی وجود رکورد برای امروز
            $checkStmt = $pdo->prepare("SELECT id FROM download_stats WHERE last_updated LIKE ?");
            $checkStmt->execute([$today . '%']);
            $exists = $checkStmt->fetch();
            
            if ($exists) {
                // آپدیت رکورد موجود
                $updateStmt = $pdo->prepare("
                    UPDATE download_stats SET 
                    catalog_downloads = catalog_downloads + 1,
                    total_downloads = total_downloads + 1,
                    last_updated = NOW()
                    WHERE last_updated LIKE ?
                ");
                $updateStmt->execute([$today . '%']);
            } else {
                // ایجاد رکورد جدید
                $insertStmt = $pdo->prepare("
                    INSERT INTO download_stats (catalog_downloads, total_downloads, last_updated) 
                    VALUES (1, 1, NOW())
                ");
                $insertStmt->execute();
            }
            
            $pdo->commit();
            
        } catch(PDOException $e) {
            $pdo->rollBack();
            error_log("Download tracking error: " . $e->getMessage());
        }
        
        // ارسال فایل به کاربر
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($filepath));
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        readfile($filepath);
        exit;
        
    } else {
        http_response_code(404);
        echo "فایل پیدا نشد";
        exit;
    }
} else {
    http_response_code(400);
    echo "درخواست نامعتبر";
    exit;
}
?>