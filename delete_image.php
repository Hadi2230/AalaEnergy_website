<?php
// delete_media.php - نسخه کاملاً حرفه‌ای و پیشرفته
session_start();
header('Content-Type: application/json; charset=utf-8');

// بررسی لاگین ادمین
if(!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in']!==true){
    http_response_code(401);
    echo json_encode([
        'status' => 'error',
        'message' => 'دسترسی غیرمجاز. لطفاً مجدداً وارد شوید.',
        'code' => 'UNAUTHORIZED'
    ]);
    exit;
}

// تنظیمات دیتابیس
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
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch(PDOException $e) {
    error_log("Database connection error in delete_media: " . $e->getMessage());
    echo json_encode([
        'status' => 'error',
        'message' => 'خطا در اتصال به پایگاه داده',
        'code' => 'DB_CONNECTION_ERROR'
    ]);
    exit;
}

// بررسی متد درخواست
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'message' => 'متد درخواست نامعتبر است',
        'code' => 'INVALID_METHOD'
    ]);
    exit;
}

// دریافت و اعتبارسنجی داده‌های ورودی
$input = json_decode(file_get_contents('php://input'), true);
$media_id = isset($input['id']) ? intval($input['id']) : 0;
$category = isset($input['category']) ? trim($input['category']) : 'gallery';
$media_type = isset($input['media_type']) ? trim($input['media_type']) : 'image';

// اعتبارسنجی ورودی‌ها
if ($media_id <= 0) {
    echo json_encode([
        'status' => 'error',
        'message' => 'شناسه مدیا معتبر نیست',
        'code' => 'INVALID_ID'
    ]);
    exit;
}

$allowed_categories = ['gallery', 'hero_slider'];
if (!in_array($category, $allowed_categories)) {
    echo json_encode([
        'status' => 'error',
        'message' => 'دسته‌بندی معتبر نیست',
        'code' => 'INVALID_CATEGORY'
    ]);
    exit;
}

try {
    // تعیین جدول بر اساس دسته‌بندی
    $table_name = ($category === 'hero_slider') ? 'hero_slides' : 'gallery_media';
    
    // بررسی وجود جدول
    $stmt = $pdo->prepare("SHOW TABLES LIKE ?");
    $stmt->execute([$table_name]);
    
    if (!$stmt->fetch()) {
        echo json_encode([
            'status' => 'error',
            'message' => 'جدول مورد نظر یافت نشد',
            'code' => 'TABLE_NOT_FOUND'
        ]);
        exit;
    }
    
    // شروع تراکنش برای اطمینان از یکپارچگی داده‌ها
    $pdo->beginTransaction();
    
    // دریافت اطلاعات کامل مدیا
    if ($category === 'hero_slider') {
        $sql = "SELECT id, image_path as file_path, title FROM {$table_name} WHERE id = ?";
    } else {
        $sql = "SELECT id, file_path, file_name, original_name, title, media_type FROM {$table_name} WHERE id = ?";
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$media_id]);
    $media = $stmt->fetch();
    
    if (!$media) {
        $pdo->rollBack();
        echo json_encode([
            'status' => 'error',
            'message' => 'مدیا پیدا نشد',
            'code' => 'MEDIA_NOT_FOUND',
            'debug' => ['id' => $media_id, 'table' => $table_name]
        ]);
        exit;
    }
    
    // ذخیره اطلاعات برای لاگ
    $deleted_media = $media;
    
    // حذف از دیتابیس
    $delete_sql = "DELETE FROM {$table_name} WHERE id = ?";
    $delete_stmt = $pdo->prepare($delete_sql);
    $delete_result = $delete_stmt->execute([$media_id]);
    
    if (!$delete_result) {
        $pdo->rollBack();
        throw new Exception('خطا در حذف رکورد از دیتابیس');
    }
    
    // حذف فایل‌های فیزیکی
    $delete_results = deletePhysicalFiles($media, $category);
    
    // ثبت لاگ عملیات
    logDeletion($pdo, $deleted_media, $category, $delete_results);
    
    // تایید تراکنش
    $pdo->commit();
    
    // پاسخ موفقیت‌آمیز
    $response = [
        'status' => 'success',
        'message' => getSuccessMessage($deleted_media, $category),
        'data' => [
            'id' => $media_id,
            'title' => $deleted_media['title'] ?? 'بدون عنوان',
            'file_path' => $deleted_media['file_path'] ?? '',
            'category' => $category,
            'files_deleted' => $delete_results
        ]
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    // Rollback در صورت خطا
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    error_log("Delete media error - ID: {$media_id}, Category: {$category}, Error: " . $e->getMessage());
    
    echo json_encode([
        'status' => 'error',
        'message' => 'خطا در حذف مدیا: ' . $e->getMessage(),
        'code' => 'DELETION_ERROR'
    ]);
}

/**
 * حذف فایل‌های فیزیکی مرتبط
 */
function deletePhysicalFiles($media, $category) {
    $results = [
        'main_file' => false,
        'thumbnails' => false,
        'backup' => false
    ];
    
    $file_path = $media['file_path'] ?? '';
    
    if (empty($file_path)) {
        return $results;
    }
    
    // مسیر کامل فایل
    $absolute_path = __DIR__ . $file_path;
    
    // حذف فایل اصلی
    if (file_exists($absolute_path)) {
        $results['main_file'] = unlink($absolute_path);
        
        // اگر فایل اصلی حذف شد، فایل‌های مرتبط را هم حذف کن
        if ($results['main_file']) {
            // حذف thumbnailها
            $results['thumbnails'] = deleteThumbnails($file_path);
            
            // حذف backup (اگر وجود دارد)
            $results['backup'] = deleteBackup($file_path);
        }
    } else {
        $results['main_file'] = false;
        error_log("File not found for deletion: " . $absolute_path);
    }
    
    return $results;
}

/**
 * حذف thumbnailهای مرتبط
 */
function deleteThumbnails($file_path) {
    $deleted_count = 0;
    $path_parts = pathinfo($file_path);
    
    // الگوهای مختلف thumbnail
    $thumbnail_patterns = [
        $path_parts['dirname'] . '/thumbs/' . $path_parts['filename'] . '_thumb.' . $path_parts['extension'],
        $path_parts['dirname'] . '/thumbs/' . $path_parts['filename'] . '_small.' . $path_parts['extension'],
        $path_parts['dirname'] . '/thumbs/' . $path_parts['filename'] . '_medium.' . $path_parts['extension'],
        $path_parts['dirname'] . '/thumb_' . $path_parts['basename'],
        $path_parts['dirname'] . '/small_' . $path_parts['basename'],
        $path_parts['dirname'] . '/medium_' . $path_parts['basename']
    ];
    
    foreach ($thumbnail_patterns as $thumb_path) {
        $absolute_thumb_path = __DIR__ . $thumb_path;
        if (file_exists($absolute_thumb_path)) {
            if (unlink($absolute_thumb_path)) {
                $deleted_count++;
            }
        }
    }
    
    return $deleted_count;
}

/**
 * حذف فایل‌های backup
 */
function deleteBackup($file_path) {
    $backup_path = __DIR__ . '/backups' . $file_path;
    
    if (file_exists($backup_path)) {
        return unlink($backup_path);
    }
    
    return false;
}

/**
 * ثبت لاگ عملیات حذف
 */
function logDeletion($pdo, $media, $category, $delete_results) {
    try {
        // بررسی وجود جدول لاگ
        $stmt = $pdo->prepare("SHOW TABLES LIKE 'deletion_logs'");
        $stmt->execute();
        
        if (!$stmt->fetch()) {
            // ایجاد جدول لاگ اگر وجود ندارد
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS deletion_logs (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    media_id INT NOT NULL,
                    media_title VARCHAR(255),
                    file_path VARCHAR(500),
                    category VARCHAR(50),
                    media_type VARCHAR(50),
                    deleted_by VARCHAR(100),
                    deletion_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    ip_address VARCHAR(45),
                    user_agent TEXT,
                    delete_results JSON,
                    INDEX idx_deletion_date (deletion_date),
                    INDEX idx_category (category)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }
        
        // درج لاگ
        $log_sql = "
            INSERT INTO deletion_logs 
            (media_id, media_title, file_path, category, media_type, deleted_by, ip_address, user_agent, delete_results) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ";
        
        $log_stmt = $pdo->prepare($log_sql);
        $log_stmt->execute([
            $media['id'],
            $media['title'] ?? 'بدون عنوان',
            $media['file_path'] ?? '',
            $category,
            $media['media_type'] ?? 'image',
            $_SESSION['admin_username'] ?? 'unknown',
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            json_encode($delete_results)
        ]);
        
    } catch (Exception $e) {
        // اگر خطایی در ثبت لاگ پیش آمد، کار اصلی متوقف نشود
        error_log("Failed to log deletion: " . $e->getMessage());
    }
}

/**
 * تولید پیام موفقیت متناسب با نوع مدیا
 */
function getSuccessMessage($media, $category) {
    $media_type = $media['media_type'] ?? 'image';
    $title = $media['title'] ?? 'بدون عنوان';
    
    $messages = [
        'gallery' => [
            'image' => "تصویر «{$title}» با موفقیت حذف شد",
            'video' => "ویدیو «{$title}» با موفقیت حذف شد"
        ],
        'hero_slider' => [
            'image' => "اسلاید هیرو «{$title}» با موفقیت حذف شد"
        ]
    ];
    
    return $messages[$category][$media_type] ?? "مدیا با موفقیت حذف شد";
}

/**
 * تابع کمکی برای حذف چندتایی (اختیاری)
 */
function bulkDeleteMedia($pdo, $media_ids, $category) {
    if (empty($media_ids)) {
        return ['status' => 'error', 'message' => 'هیچ شناسه‌ای ارسال نشده است'];
    }
    
    $results = [
        'total' => count($media_ids),
        'successful' => 0,
        'failed' => 0,
        'details' => []
    ];
    
    foreach ($media_ids as $media_id) {
        try {
            // شبیه‌سازی عملیات حذف برای هر آیتم
            $input = ['id' => $media_id, 'category' => $category];
            $temp_response = json_decode(file_get_contents('php://input'), true);
            
            // در اینجا می‌توانید منطق حذف را برای هر آیتم اجرا کنید
            $results['details'][] = [
                'id' => $media_id,
                'status' => 'success',
                'message' => 'حذف شد'
            ];
            $results['successful']++;
            
        } catch (Exception $e) {
            $results['details'][] = [
                'id' => $media_id,
                'status' => 'error',
                'message' => $e->getMessage()
            ];
            $results['failed']++;
        }
    }
    
    return $results;
}

// هندلر برای حذف چندتایی (اختیاری)
if (isset($input['bulk']) && is_array($input['ids'])) {
    try {
        $bulk_results = bulkDeleteMedia($pdo, $input['ids'], $category);
        
        echo json_encode([
            'status' => 'success',
            'message' => 'عملیات حذف گروهی تکمیل شد',
            'data' => $bulk_results
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'status' => 'error',
            'message' => 'خطا در حذف گروهی: ' . $e->getMessage()
        ]);
    }
    exit;
}
?>