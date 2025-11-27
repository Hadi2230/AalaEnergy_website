<?php
// get_stats.php
session_start();
header('Content-Type: application/json; charset=utf-8');

if(!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in']!==true){
    http_response_code(401);
    echo json_encode(['status'=>'error','message'=>'دسترسی غیرمجاز']);
    exit;
}

require_once 'config.php';

try {
    // آمار بازدیدها
    $visit_stats = $pdo->query("
        SELECT 
            COALESCE(SUM(total_visits), 0) as total_visits,
            COALESCE(SUM(today_visits), 0) as today_visits, 
            COALESCE(SUM(unique_visitors), 0) as unique_visitors
        FROM visit_stats
    ")->fetch();

    // آمار دانلودها
    $download_stats = $pdo->query("
        SELECT 
            COALESCE(SUM(catalog_downloads), 0) as catalog_downloads,
            COALESCE(SUM(total_downloads), 0) as total_downloads
        FROM download_stats
    ")->fetch();

    // تعداد درخواست‌ها
    $submission_count = $pdo->query("SELECT COUNT(*) as count FROM consultation_requests")->fetchColumn();

    // تعداد عکس‌های گالری
    $gallery_count = $pdo->query("SELECT COUNT(*) as count FROM gallery_images WHERE is_active = 1")->fetchColumn();

    // آمار 30 روز اخیر بازدید
    $visits_30_days = $pdo->query("
        SELECT DATE(visit_date) as date, COUNT(*) as visits 
        FROM visit_logs 
        WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) 
        AND is_bot = 0
        GROUP BY DATE(visit_date) 
        ORDER BY date
    ")->fetchAll();

    // آمار 30 روز اخیر دانلود
    $downloads_30_days = $pdo->query("
        SELECT DATE(download_date) as date, COUNT(*) as downloads 
        FROM download_logs 
        WHERE download_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) 
        GROUP BY DATE(download_date) 
        ORDER BY date
    ")->fetchAll();

    // محبوب‌ترین صفحات
    $popular_pages = $pdo->query("
        SELECT page_url, COUNT(*) as visits 
        FROM visit_logs 
        WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        AND is_bot = 0
        GROUP BY page_url 
        ORDER BY visits DESC 
        LIMIT 10
    ")->fetchAll();

    // آمار کاربران منحصر به فرد امروز
    $unique_today = $pdo->query("
        SELECT COUNT(DISTINCT ip_address) as unique_today 
        FROM visit_logs 
        WHERE DATE(visit_date) = CURDATE() 
        AND is_bot = 0
    ")->fetchColumn();

    echo json_encode([
        'status' => 'success',
        'data' => [
            'total_visits' => (int)$visit_stats['total_visits'],
            'today_visits' => (int)$visit_stats['today_visits'],
            'unique_visitors' => (int)$visit_stats['unique_visitors'],
            'unique_today' => (int)$unique_today,
            'catalog_downloads' => (int)$download_stats['catalog_downloads'],
            'total_downloads' => (int)$download_stats['total_downloads'],
            'submission_count' => (int)$submission_count,
            'gallery_count' => (int)$gallery_count,
            'visits_30_days' => $visits_30_days,
            'downloads_30_days' => $downloads_30_days,
            'popular_pages' => $popular_pages
        ]
    ]);

} catch(PDOException $e) {
    error_log("Get stats error: " . $e->getMessage());
    echo json_encode(['status'=>'error','message'=>'خطا در دریافت آمار']);
}
?>