<?php
// track_visit.php
require_once 'config.php';

// تشخیص ربات‌ها
function isBot($userAgent) {
    if (!$userAgent) return true;
    
    $bots = [
        'bot', 'crawl', 'spider', 'curl', 'wget', 'slurp', 
        'facebookexternalhit', 'bing', 'yandex', 'baidu',
        'googlebot', 'semrush', 'ahrefs', 'duckduckgo'
    ];
    
    $ua = strtolower($userAgent);
    foreach($bots as $bot) {
        if (strpos($ua, $bot) !== false) return true;
    }
    
    return false;
}

// گرفتن اطلاعات بازدید
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
$page = $_GET['page'] ?? 'home';
$referrer = $_SERVER['HTTP_REFERER'] ?? '';
$isBot = isBot($userAgent) ? 1 : 0;

if(!$isBot) {
    try {
        // شروع تراکنش
        $pdo->beginTransaction();
        
        // ثبت در لاگ
        $stmt = $pdo->prepare("
            INSERT INTO visit_logs (ip_address, user_agent, page_url, referrer, is_bot) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$ip, $userAgent, $page, $referrer, $isBot]);
        
        // آپدیت آمار کلی
        $today = date('Y-m-d');
        
        // بررسی وجود رکورد برای امروز
        $checkStmt = $pdo->prepare("SELECT id FROM visit_stats WHERE last_visit_date = ?");
        $checkStmt->execute([$today]);
        $exists = $checkStmt->fetch();
        
        if ($exists) {
            // آپدیت رکورد موجود
            $updateStmt = $pdo->prepare("
                UPDATE visit_stats SET 
                total_visits = total_visits + 1,
                today_visits = today_visits + 1,
                last_visit_date = ?
                WHERE last_visit_date = ?
            ");
            $updateStmt->execute([$today, $today]);
        } else {
            // ایجاد رکورد جدید
            $insertStmt = $pdo->prepare("
                INSERT INTO visit_stats (total_visits, today_visits, unique_visitors, last_visit_date) 
                VALUES (1, 1, 0, ?)
            ");
            $insertStmt->execute([$today]);
        }
        
        // بررسی کاربر منحصر به فرد
        $uniqueCheck = $pdo->prepare("
            SELECT COUNT(*) FROM visit_logs 
            WHERE ip_address = ? AND DATE(visit_date) = CURDATE()
        ");
        $uniqueCheck->execute([$ip]);
        $visitCount = $uniqueCheck->fetchColumn();
        
        // اگر اولین بازدید امروز این کاربر است
        if ($visitCount === 1) {
            $uniqueStmt = $pdo->prepare("
                UPDATE visit_stats SET unique_visitors = unique_visitors + 1 
                WHERE last_visit_date = ?
            ");
            $uniqueStmt->execute([$today]);
        }
        
        $pdo->commit();
        
    } catch(PDOException $e) {
        $pdo->rollBack();
        error_log("Visit tracking error: " . $e->getMessage());
    }
}

// برگرداندن پیکسل شفاف
header('Content-Type: image/png');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

echo base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
?>