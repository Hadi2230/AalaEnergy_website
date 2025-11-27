<?php
// config.php - نسخه اصلاح شده برای رفع مشکل آمار
session_start();

// تنظیمات دیتابیس
define('DB_HOST', 'localhost');
define('DB_NAME', 'aalaniro_aalaenergy_com_db');
define('DB_USER', 'aalaniro_aalaenergy_user');
define('DB_PASS', 'A@laEne2025!#v2');
define('DB_CHARSET', 'utf8mb4');

// تنظیمات پیامک
define('SMS_API_KEY', 'YTA0ZWIyMjctZmJkMy00Y2I0LWFhOGMtOWIzMThiMGY5YWJjM2UyMjYyNDU2OTgyYTBmNzY1MWVjZmFhMDg3Y2YzZTQ=');
define('SMS_SENDER_NUMBER', '3000505');

// تنظیمات آپلود
define('UPLOAD_DIR', 'uploads/gallery/');
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB
define('ALLOWED_TYPES', ['jpg', 'jpeg', 'png', 'gif', 'webp']);
define('UPLOAD_MAX_WIDTH', 1920);
define('UPLOAD_MAX_HEIGHT', 1080);

// تنظیمات سایت
define('SITE_NAME', 'Aala Energy');
define('SITE_URL', 'https://aalaenergy.com');
define('CATALOG_LINK', 'https://aalaenergy.com/catalogs/AE%20EV%20DCAC%20CHARGER%20CATALOG%202025.pdf');

// اتصال به دیتابیس
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET,
        DB_USER, 
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_persian_ci"
        ]
    );
} catch(PDOException $e) {
    error_log("Database Connection Failed: " . $e->getMessage());
    http_response_code(500);
    die(json_encode([
        'status' => 'error',
        'message' => 'خطا در اتصال به پایگاه داده'
    ]));
}

// ایجاد پوشه آپلود اگر وجود ندارد
if (!file_exists(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

// توابع کمکی

/**
 * سانیتایز نام فایل
 */
function sanitizeFileName($filename) {
    $extension = pathinfo($filename, PATHINFO_EXTENSION);
    $name = pathinfo($filename, PATHINFO_FILENAME);
    
    // حذف کاراکترهای غیرمجاز
    $name = preg_replace('/[^a-zA-Z0-9_\x{0600}-\x{06FF}\-]/u', '', $name);
    $name = substr($name, 0, 100); // محدودیت طول نام
    
    $filename = $name . '_' . time() . '.' . $extension;
    return $filename;
}

/**
 * اعتبارسنجی تصویر
 */
function validateImage($file) {
    // بررسی وجود فایل
    if (!isset($file['tmp_name']) || !file_exists($file['tmp_name'])) {
        return "فایل آپلود شده معتبر نیست";
    }
    
    // بررسی حجم فایل
    if ($file['size'] > MAX_FILE_SIZE) {
        return "حجم فایل باید کمتر از " . (MAX_FILE_SIZE / 1024 / 1024) . " مگابایت باشد";
    }
    
    // بررسی نوع MIME
    $allowed_mimes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png', 
        'image/gif' => 'gif',
        'image/webp' => 'webp'
    ];
    
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!array_key_exists($mime, $allowed_mimes)) {
        return "فرمت فایل مجاز نیست. فقط JPG, PNG, GIF, WebP مجاز هستند";
    }
    
    // بررسی ابعاد تصویر
    $image_info = getimagesize($file['tmp_name']);
    if ($image_info === false) {
        return "فایل انتخاب شده یک تصویر معتبر نیست";
    }
    
    list($width, $height) = $image_info;
    if ($width > UPLOAD_MAX_WIDTH || $height > UPLOAD_MAX_HEIGHT) {
        return "ابعاد تصویر باید حداکثر " . UPLOAD_MAX_WIDTH . "x" . UPLOAD_MAX_HEIGHT . " پیکسل باشد";
    }
    
    return [
        'valid' => true,
        'mime' => $mime,
        'extension' => $allowed_mimes[$mime],
        'width' => $width,
        'height' => $height
    ];
}

/**
 * ایجاد تصویر بندانگشتی
 */
function createThumbnail($source_path, $dest_path, $max_width = 300, $max_height = 200) {
    list($src_width, $src_height, $src_type) = getimagesize($source_path);
    
    // محاسبه ابعاد جدید
    $ratio = min($max_width / $src_width, $max_height / $src_height);
    $new_width = round($src_width * $ratio);
    $new_height = round($src_height * $ratio);
    
    // ایجاد تصویر جدید
    $thumb = imagecreatetruecolor($new_width, $new_height);
    
    // ایجاد پس‌زمینه شفاف برای PNG و GIF
    if ($src_type === IMAGETYPE_PNG || $src_type === IMAGETYPE_GIF) {
        imagealphablending($thumb, false);
        imagesavealpha($thumb, true);
        $transparent = imagecolorallocatealpha($thumb, 255, 255, 255, 127);
        imagefilledrectangle($thumb, 0, 0, $new_width, $new_height, $transparent);
    }
    
    // بارگذاری تصویر اصلی
    switch ($src_type) {
        case IMAGETYPE_JPEG:
            $source = imagecreatefromjpeg($source_path);
            break;
        case IMAGETYPE_PNG:
            $source = imagecreatefrompng($source_path);
            break;
        case IMAGETYPE_GIF:
            $source = imagecreatefromgif($source_path);
            break;
        case IMAGETYPE_WEBP:
            $source = imagecreatefromwebp($source_path);
            break;
        default:
            return false;
    }
    
    // رندر تصویر
    imagecopyresampled($thumb, $source, 0, 0, 0, 0, $new_width, $new_height, $src_width, $src_height);
    
    // ذخیره تصویر
    switch ($src_type) {
        case IMAGETYPE_JPEG:
            imagejpeg($thumb, $dest_path, 85);
            break;
        case IMAGETYPE_PNG:
            imagepng($thumb, $dest_path, 8);
            break;
        case IMAGETYPE_GIF:
            imagegif($thumb, $dest_path);
            break;
        case IMAGETYPE_WEBP:
            imagewebp($thumb, $dest_path, 85);
            break;
    }
    
    imagedestroy($source);
    imagedestroy($thumb);
    
    return true;
}

/**
 * پاسخ JSON استاندارد
 */
function jsonResponse($status, $message, $data = null) {
    header('Content-Type: application/json; charset=utf-8');
    $response = [
        'status' => $status,
        'message' => $message
    ];
    
    if ($data !== null) {
        $response['data'] = $data;
    }
    
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * لاگ کردن خطاها
 */
function logError($message, $context = []) {
    $log_message = date('Y-m-d H:i:s') . " - " . $message;
    if (!empty($context)) {
        $log_message .= " - " . json_encode($context, JSON_UNESCAPED_UNICODE);
    }
    error_log($log_message);
}

/**
 * بررسی لاگین ادمین
 */
function checkAdminAuth() {
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        http_response_code(401);
        jsonResponse('error', 'دسترسی غیرمجاز. لطفاً مجدداً وارد شوید.');
    }
}

/**
 * گرفتن آمار کلی - نسخه کاملاً اصلاح شده و ایمن
 */
function getOverallStats($pdo) {
    try {
        // آمار بازدیدها - با مدیریت خطا برای هر کوئری
        $total_visits = 0;
        $today_visits = 0;
        $unique_visitors = 0;
        $unique_today = 0;
        $catalog_downloads = 0;
        $total_downloads = 0;
        $submission_count = 0;
        $gallery_count = 0;
        
        // بازدید کل
        try {
            $total_visits = $pdo->query("SELECT COUNT(*) FROM visit_logs WHERE is_bot = 0")->fetchColumn();
        } catch(Exception $e) {
            logError("Error counting total visits: " . $e->getMessage());
            $total_visits = 0;
        }
        
        // بازدید امروز
        try {
            $today_visits = $pdo->query("SELECT COUNT(*) FROM visit_logs WHERE DATE(visit_date) = CURDATE() AND is_bot = 0")->fetchColumn();
        } catch(Exception $e) {
            logError("Error counting today visits: " . $e->getMessage());
            $today_visits = 0;
        }
        
        // کاربران منحصر به فرد
        try {
            $unique_visitors = $pdo->query("SELECT COUNT(DISTINCT ip_address) FROM visit_logs WHERE is_bot = 0")->fetchColumn();
        } catch(Exception $e) {
            logError("Error counting unique visitors: " . $e->getMessage());
            $unique_visitors = 0;
        }
        
        // کاربران منحصر به فرد امروز
        try {
            $unique_today = $pdo->query("SELECT COUNT(DISTINCT ip_address) FROM visit_logs WHERE DATE(visit_date) = CURDATE() AND is_bot = 0")->fetchColumn();
        } catch(Exception $e) {
            logError("Error counting unique today: " . $e->getMessage());
            $unique_today = 0;
        }
        
        // دانلود کاتالوگ
        try {
            $catalog_downloads = $pdo->query("SELECT COUNT(*) FROM download_logs WHERE file_key = 'catalog-2025'")->fetchColumn();
        } catch(Exception $e) {
            logError("Error counting catalog downloads: " . $e->getMessage());
            $catalog_downloads = 0;
        }
        
        // کل دانلودها
        try {
            $total_downloads = $pdo->query("SELECT COUNT(*) FROM download_logs")->fetchColumn();
        } catch(Exception $e) {
            logError("Error counting total downloads: " . $e->getMessage());
            $total_downloads = 0;
        }
        
        // تعداد درخواست‌ها
        try {
            $submission_count = $pdo->query("SELECT COUNT(*) FROM consultation_requests")->fetchColumn();
        } catch(Exception $e) {
            logError("Error counting submissions: " . $e->getMessage());
            $submission_count = 0;
        }
        
        // تعداد عکس‌های گالری
        try {
            $gallery_count = $pdo->query("SELECT COUNT(*) FROM gallery_images WHERE is_active = 1")->fetchColumn();
        } catch(Exception $e) {
            logError("Error counting gallery images: " . $e->getMessage());
            $gallery_count = 0;
        }
        
        // آمار 30 روز اخیر بازدید - با مدیریت خطا
        $visits_30_days = [];
        try {
            $visits_30_days = $pdo->query("
                SELECT DATE(visit_date) as date, COUNT(*) as visits 
                FROM visit_logs 
                WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) 
                AND is_bot = 0
                GROUP BY DATE(visit_date) 
                ORDER BY date
            ")->fetchAll();
        } catch(Exception $e) {
            logError("Error getting 30 days visits: " . $e->getMessage());
            $visits_30_days = [];
        }
        
        // آمار 30 روز اخیر دانلود - با مدیریت خطا
        $downloads_30_days = [];
        try {
            $downloads_30_days = $pdo->query("
                SELECT DATE(download_date) as date, COUNT(*) as downloads 
                FROM download_logs 
                WHERE download_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) 
                GROUP BY DATE(download_date) 
                ORDER BY date
            ")->fetchAll();
        } catch(Exception $e) {
            logError("Error getting 30 days downloads: " . $e->getMessage());
            $downloads_30_days = [];
        }

        // محبوب‌ترین صفحات - با مدیریت خطا
        $popular_pages = [];
        try {
            $popular_pages = $pdo->query("
                SELECT page_url, COUNT(*) as visits 
                FROM visit_logs 
                WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                AND is_bot = 0
                GROUP BY page_url 
                ORDER BY visits DESC 
                LIMIT 10
            ")->fetchAll();
        } catch(Exception $e) {
            logError("Error getting popular pages: " . $e->getMessage());
            $popular_pages = [];
        }

        return [
            'total_visits' => (int)$total_visits,
            'today_visits' => (int)$today_visits,
            'unique_visitors' => (int)$unique_visitors,
            'unique_today' => (int)$unique_today,
            'catalog_downloads' => (int)$catalog_downloads,
            'total_downloads' => (int)$total_downloads,
            'submission_count' => (int)$submission_count,
            'gallery_count' => (int)$gallery_count,
            'visits_30_days' => $visits_30_days,
            'downloads_30_days' => $downloads_30_days,
            'popular_pages' => $popular_pages
        ];
        
    } catch(PDOException $e) {
        logError("General error in getOverallStats: " . $e->getMessage());
        
        // برگرداندن مقادیر پیش‌فرض در صورت خطای کلی
        return [
            'total_visits' => 0,
            'today_visits' => 0,
            'unique_visitors' => 0,
            'unique_today' => 0,
            'catalog_downloads' => 0,
            'total_downloads' => 0,
            'submission_count' => 0,
            'gallery_count' => 0,
            'visits_30_days' => [],
            'downloads_30_days' => [],
            'popular_pages' => []
        ];
    }
}

// تنظیم هدرهای امنیتی
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('Strict-Transport-Security: max-age=31536000; includeSubDomains');

// تنظیم charset
header('Content-Type: text/html; charset=utf-8');

// تنظیم منطقه زمانی
date_default_timezone_set('Asia/Tehran');

// شروع session اگر شروع نشده
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>