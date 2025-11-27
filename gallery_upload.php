<?php
// gallery_upload.php - نسخه کاملاً حرفه‌ای و بدون خطا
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
    error_log("Database connection error: " . $e->getMessage());
    echo json_encode([
        'status' => 'error',
        'message' => 'خطا در اتصال به پایگاه داده',
        'code' => 'DB_CONNECTION_ERROR',
        'debug' => $e->getMessage()
    ]);
    exit;
}

// بررسی متد درخواست
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'message' => 'متد درخواست نامعتبر است',
        'code' => 'INVALID_METHOD'
    ]);
    exit;
}

// بررسی وجود فایل
if (!isset($_FILES['mediaFile']) && !isset($_FILES['imageFile'])) {
    echo json_encode([
        'status' => 'error',
        'message' => 'هیچ فایلی انتخاب نشده است',
        'code' => 'NO_FILE'
    ]);
    exit;
}

// پشتیبانی از هر دو نام فایل (برای سازگاری)
$fileInput = isset($_FILES['mediaFile']) ? 'mediaFile' : 'imageFile';
$file = $_FILES[$fileInput];

// بررسی خطاهای آپلود
if ($file['error'] !== UPLOAD_ERR_OK) {
    $errorMessages = [
        UPLOAD_ERR_INI_SIZE => 'حجم فایل بیش از حد مجاز سرور است.',
        UPLOAD_ERR_FORM_SIZE => 'حجم فایل بیش از حد مجاز فرم است.',
        UPLOAD_ERR_PARTIAL => 'فایل به طور کامل آپلود نشد.',
        UPLOAD_ERR_NO_FILE => 'هیچ فایلی انتخاب نشده است.',
        UPLOAD_ERR_NO_TMP_DIR => 'پوشه موقت پیدا نشد.',
        UPLOAD_ERR_CANT_WRITE => 'خطا در نوشتن فایل روی دیسک.',
        UPLOAD_ERR_EXTENSION => 'آپلود فایل توسط extension متوقف شد.'
    ];
    
    $error_msg = $errorMessages[$file['error']] ?? 'خطای ناشناخته در آپلود فایل.';
    
    echo json_encode([
        'status' => 'error',
        'message' => $error_msg,
        'code' => 'UPLOAD_ERROR_' . $file['error']
    ]);
    exit;
}

// دریافت داده‌های فرم
$title = trim($_POST['title'] ?? $_POST['imageTitle'] ?? '');
$description = trim($_POST['description'] ?? $_POST['imageDescription'] ?? '');
$media_type = $_POST['media_type'] ?? 'image';
$sort_order = intval($_POST['sort_order'] ?? $_POST['sortOrder'] ?? 0);
$category = $_POST['category'] ?? 'gallery';

// تنظیمات آپلود
define('UPLOAD_MAX_SIZE', 50 * 1024 * 1024); // 50MB برای ویدیو
define('IMAGE_MAX_SIZE', 10 * 1024 * 1024); // 10MB برای تصاویر
define('UPLOAD_BASE_DIR', $_SERVER['DOCUMENT_ROOT'] . '/uploads/');

// تعیین پوشه مقصد بر اساس نوع مدیا
$upload_dirs = [
    'image' => 'gallery/images/',
    'video' => 'gallery/videos/',
    'hero' => 'hero/slides/'
];

$upload_dir = UPLOAD_BASE_DIR . ($upload_dirs[$media_type] ?? 'gallery/');
$public_path = '/uploads/' . ($upload_dirs[$media_type] ?? 'gallery/');

// ایجاد پوشه‌های مورد نیاز
if (!file_exists($upload_dir)) {
    if (!mkdir($upload_dir, 0755, true)) {
        echo json_encode([
            'status' => 'error',
            'message' => 'خطا در ایجاد پوشه آپلود',
            'code' => 'DIRECTORY_CREATION_ERROR'
        ]);
        exit;
    }
}

// بررسی دسترسی نوشتن
if (!is_writable($upload_dir)) {
    echo json_encode([
        'status' => 'error',
        'message' => 'پوشه آپلود قابل نوشتن نیست. لطفاً دسترسی 755 تنظیم کنید.',
        'code' => 'DIRECTORY_NOT_WRITABLE'
    ]);
    exit;
}

// اعتبارسنجی فایل
if (!isset($file['tmp_name']) || !file_exists($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
    echo json_encode([
        'status' => 'error',
        'message' => 'فایل آپلود شده معتبر نیست',
        'code' => 'INVALID_FILE'
    ]);
    exit;
}

// بررسی حجم فایل بر اساس نوع
$max_size = ($media_type === 'video') ? UPLOAD_MAX_SIZE : IMAGE_MAX_SIZE;
if ($file['size'] > $max_size) {
    $max_size_mb = round($max_size / 1024 / 1024, 1);
    echo json_encode([
        'status' => 'error',
        'message' => "حجم فایل باید کمتر از {$max_size_mb} مگابایت باشد",
        'code' => 'FILE_TOO_LARGE'
    ]);
    exit;
}

if ($file['size'] == 0) {
    echo json_encode([
        'status' => 'error',
        'message' => 'فایل خالی است',
        'code' => 'EMPTY_FILE'
    ]);
    exit;
}

// بررسی نوع فایل
$allowed_types = [
    'image' => [
        'image/jpeg' => 'jpg',
        'image/jpg' => 'jpg',
        'image/png' => 'png', 
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        'image/svg+xml' => 'svg'
    ],
    'video' => [
        'video/mp4' => 'mp4',
        'video/webm' => 'webm',
        'video/ogg' => 'ogv',
        'video/quicktime' => 'mov',
        'video/x-msvideo' => 'avi'
    ],
    'hero' => [
        'image/jpeg' => 'jpg',
        'image/jpg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ]
];

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime_type = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

// تعیین خودکار نوع مدیا اگر مشخص نشده
if ($media_type === 'auto') {
    if (strpos($mime_type, 'image/') === 0) {
        $media_type = 'image';
    } elseif (strpos($mime_type, 'video/') === 0) {
        $media_type = 'video';
    } else {
        $media_type = 'image'; // پیش‌فرض
    }
}

// بررسی مجاز بودن نوع فایل
if (!isset($allowed_types[$media_type][$mime_type])) {
    $allowed_formats = implode(', ', array_values($allowed_types[$media_type]));
    echo json_encode([
        'status' => 'error',
        'message' => "فرمت فایل مجاز نیست. فرمت‌های مجاز برای {$media_type}: {$allowed_formats}",
        'code' => 'INVALID_FILE_TYPE',
        'debug' => [
            'received_mime' => $mime_type,
            'expected_types' => array_keys($allowed_types[$media_type])
        ]
    ]);
    exit;
}

// بررسی اضافی برای تصاویر
if ($media_type === 'image' || $media_type === 'hero') {
    $image_info = @getimagesize($file['tmp_name']);
    if ($image_info === false) {
        echo json_encode([
            'status' => 'error', 
            'message' => 'فایل انتخاب شده یک تصویر معتبر نیست',
            'code' => 'INVALID_IMAGE'
        ]);
        exit;
    }
    
    // بررسی ابعاد تصویر برای هیرو
    if ($media_type === 'hero') {
        $min_width = 1200;
        $min_height = 600;
        
        if ($image_info[0] < $min_width || $image_info[1] < $min_height) {
            echo json_encode([
                'status' => 'error',
                'message' => "ابعاد تصویر هیرو باید حداقل {$min_width}x{$min_height} پیکسل باشد",
                'code' => 'INVALID_HERO_DIMENSIONS',
                'debug' => [
                    'current_width' => $image_info[0],
                    'current_height' => $image_info[1]
                ]
            ]);
            exit;
        }
    }
}

// تولید نام فایل امن و منحصر به فرد
function generateSafeFilename($original_name, $media_type) {
    $extension = pathinfo($original_name, PATHINFO_EXTENSION);
    $name = pathinfo($original_name, PATHINFO_FILENAME);
    
    // حذف کاراکترهای غیرمجاز و ناامن
    $name = preg_replace('/[^a-zA-Z0-9_\x{0600}-\x{06FF}\-\s]/u', '', $name);
    $name = preg_replace('/\s+/', '_', $name);
    $name = substr($name, 0, 100);
    
    // اضافه کردن timestamp و random string برای منحصر به فرد بودن
    $random_str = bin2hex(random_bytes(4));
    $timestamp = time();
    
    return "{$media_type}_{$timestamp}_{$random_str}.{$extension}";
}

$original_name = $file['name'];
$safe_filename = generateSafeFilename($original_name, $media_type);
$upload_path = $upload_dir . $safe_filename;
$public_file_path = $public_path . $safe_filename;

// آپلود فایل
try {
    // شروع تراکنش برای اطمینان از یکپارچگی داده‌ها
    $pdo->beginTransaction();
    
    if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
        throw new Exception('خطا در ذخیره فایل روی سرور');
    }
    
    // بررسی نهایی ذخیره فایل
    if (!file_exists($upload_path)) {
        throw new Exception('فایل پس از آپلود پیدا نشد');
    }
    
    // تعیین جدول بر اساس دسته‌بندی
    $table_name = ($category === 'hero_slider') ? 'hero_slides' : 'gallery_media';
    
    // 🔥 **بررسی و ایجاد جدول به روش امن**
    if (!tableExists($pdo, $table_name)) {
        createMediaTable($pdo, $table_name, $category);
    }
    
    // درج اطلاعات در دیتابیس
    if ($category === 'hero_slider') {
        $button_text = $_POST['button_text'] ?? 'مشاهده بیشتر';
        $button_link = $_POST['button_link'] ?? '#';
        
        $stmt = $pdo->prepare("
            INSERT INTO {$table_name} 
            (image_path, title, description, button_text, button_link, sort_order, is_active) 
            VALUES (?, ?, ?, ?, ?, ?, 1)
        ");
        
        $stmt->execute([
            $public_file_path,
            $title,
            $description,
            $button_text,
            $button_link,
            $sort_order
        ]);
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO {$table_name} 
            (file_path, file_name, original_name, title, description, media_type, file_size, mime_type, sort_order, is_active) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
        ");
        
        $stmt->execute([
            $public_file_path,
            $safe_filename,
            $original_name,
            $title,
            $description,
            $media_type,
            $file['size'],
            $mime_type,
            $sort_order
        ]);
    }
    
    $insert_id = $pdo->lastInsertId();
    
    // ایجاد thumbnail برای تصاویر
    if (($media_type === 'image' || $category === 'hero_slider') && function_exists('imagecreatetruecolor')) {
        createImageThumbnail($upload_path, $upload_dir . 'thumbs/' . $safe_filename, 300, 200);
    }
    
    // تایید تراکنش
    $pdo->commit();
    
    // پاسخ موفقیت‌آمیز
    $response = [
        'status' => 'success',
        'message' => getSuccessMessage($media_type, $category),
        'data' => [
            'id' => $insert_id,
            'filename' => $safe_filename,
            'original_name' => $original_name,
            'file_path' => $public_file_path,
            'file_url' => $public_file_path,
            'media_type' => $media_type,
            'file_size' => $file['size'],
            'file_size_formatted' => formatFileSize($file['size']),
            'mime_type' => $mime_type,
            'title' => $title,
            'description' => $description,
            'category' => $category,
            'upload_time' => date('Y-m-d H:i:s'),
            'dimensions' => isset($image_info) ? [
                'width' => $image_info[0],
                'height' => $image_info[1]
            ] : null
        ]
    ];
    
    // اطلاعات اضافی برای هیرو اسلاید
    if ($category === 'hero_slider') {
        $response['data']['button_text'] = $button_text ?? '';
        $response['data']['button_link'] = $button_link ?? '';
    }
    
    // ثبت لاگ موفقیت‌آمیز
    logUploadActivity($pdo, [
        'admin_id' => $_SESSION['admin_id'] ?? 'unknown',
        'action' => 'upload',
        'media_type' => $media_type,
        'category' => $category,
        'file_name' => $safe_filename,
        'file_size' => $file['size'],
        'status' => 'success'
    ]);
    
    echo json_encode($response);
    
} catch (Exception $e) {
    // Rollback در صورت خطا
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    // حذف فایل آپلود شده در صورت خطا
    if (isset($upload_path) && file_exists($upload_path)) {
        @unlink($upload_path);
    }
    
    // ثبت لاگ خطا
    logUploadActivity($pdo, [
        'admin_id' => $_SESSION['admin_id'] ?? 'unknown',
        'action' => 'upload',
        'media_type' => $media_type,
        'category' => $category,
        'file_name' => $safe_filename,
        'file_size' => $file['size'],
        'status' => 'error',
        'error_message' => $e->getMessage()
    ]);
    
    error_log("Media upload error: " . $e->getMessage());
    
    echo json_encode([
        'status' => 'error',
        'message' => 'خطا در آپلود فایل: ' . $e->getMessage(),
        'code' => 'UPLOAD_PROCESS_ERROR'
    ]);
}

/**
 * بررسی وجود جدول
 */
function tableExists($pdo, $table_name) {
    try {
        $result = $pdo->query("SHOW TABLES LIKE '$table_name'");
        return $result->rowCount() > 0;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * ایجاد جدول اگر وجود ندارد
 */
function createMediaTable($pdo, $table_name, $category) {
    if ($category === 'hero_slider') {
        $sql = "
            CREATE TABLE IF NOT EXISTS `{$table_name}` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `image_path` VARCHAR(500) NOT NULL,
                `title` VARCHAR(255),
                `description` TEXT,
                `button_text` VARCHAR(100) DEFAULT 'مشاهده بیشتر',
                `button_link` VARCHAR(500) DEFAULT '#',
                `sort_order` INT DEFAULT 0,
                `is_active` TINYINT DEFAULT 1,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_sort_order` (`sort_order`),
                INDEX `idx_is_active` (`is_active`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";
    } else {
        $sql = "
            CREATE TABLE IF NOT EXISTS `{$table_name}` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `file_path` VARCHAR(500) NOT NULL,
                `file_name` VARCHAR(255) NOT NULL,
                `original_name` VARCHAR(255),
                `title` VARCHAR(255),
                `description` TEXT,
                `media_type` ENUM('image', 'video') NOT NULL DEFAULT 'image',
                `file_size` INT,
                `mime_type` VARCHAR(100),
                `sort_order` INT DEFAULT 0,
                `is_active` TINYINT DEFAULT 1,
                `upload_date` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_media_type` (`media_type`),
                INDEX `idx_sort_order` (`sort_order`),
                INDEX `idx_is_active` (`is_active`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";
    }
    
    try {
        $pdo->exec($sql);
        return true;
    } catch (Exception $e) {
        error_log("Table creation error for {$table_name}: " . $e->getMessage());
        throw new Exception('خطا در ایجاد جدول دیتابیس: ' . $e->getMessage());
    }
}

/**
 * ایجاد thumbnail برای تصاویر
 */
function createImageThumbnail($source_path, $thumb_path, $max_width, $max_height) {
    if (!file_exists($source_path)) {
        return false;
    }
    
    $image_info = getimagesize($source_path);
    if (!$image_info) {
        return false;
    }
    
    list($width, $height, $type) = $image_info;
    
    // محاسبه ابعاد جدید
    $ratio = min($max_width / $width, $max_height / $height);
    $new_width = round($width * $ratio);
    $new_height = round($height * $ratio);
    
    // ایجاد تصویر جدید
    $thumb = imagecreatetruecolor($new_width, $new_height);
    
    // ایجاد تصویر از source بر اساس نوع
    switch ($type) {
        case IMAGETYPE_JPEG:
            $source = imagecreatefromjpeg($source_path);
            break;
        case IMAGETYPE_PNG:
            $source = imagecreatefrompng($source_path);
            imagealphablending($thumb, false);
            imagesavealpha($thumb, true);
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
    
    if (!$source) {
        return false;
    }
    
    // تغییر سایز
    imagecopyresampled($thumb, $source, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
    
    // ایجاد پوشه thumbnail اگر وجود ندارد
    $thumb_dir = dirname($thumb_path);
    if (!file_exists($thumb_dir)) {
        mkdir($thumb_dir, 0755, true);
    }
    
    // ذخیره thumbnail
    $success = false;
    switch ($type) {
        case IMAGETYPE_JPEG:
            $success = imagejpeg($thumb, $thumb_path, 85);
            break;
        case IMAGETYPE_PNG:
            $success = imagepng($thumb, $thumb_path, 8);
            break;
        case IMAGETYPE_GIF:
            $success = imagegif($thumb, $thumb_path);
            break;
        case IMAGETYPE_WEBP:
            $success = imagewebp($thumb, $thumb_path, 85);
            break;
    }
    
    imagedestroy($source);
    imagedestroy($thumb);
    
    return $success;
}

/**
 * فرمت‌دهی سایز فایل
 */
function formatFileSize($bytes) {
    if ($bytes == 0) return '0 B';
    $units = ['B', 'KB', 'MB', 'GB'];
    $i = floor(log($bytes, 1024));
    return round($bytes / pow(1024, $i), 2) . ' ' . $units[$i];
}

/**
 * تولید پیام موفقیت
 */
function getSuccessMessage($media_type, $category) {
    $messages = [
        'gallery' => [
            'image' => 'تصویر با موفقیت آپلود شد',
            'video' => 'ویدیو با موفقیت آپلود شد'
        ],
        'hero_slider' => [
            'image' => 'اسلاید هیرو با موفقیت اضافه شد'
        ]
    ];
    
    return $messages[$category][$media_type] ?? 'فایل با موفقیت آپلود شد';
}

/**
 * ثبت لاگ فعالیت
 */
function logUploadActivity($pdo, $data) {
    try {
        // ایجاد جدول لاگ اگر وجود ندارد
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `upload_logs` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `admin_id` VARCHAR(100),
                `action` VARCHAR(50),
                `media_type` VARCHAR(50),
                `category` VARCHAR(50),
                `file_name` VARCHAR(255),
                `file_size` INT,
                `status` VARCHAR(20),
                `error_message` TEXT,
                `ip_address` VARCHAR(45),
                `user_agent` TEXT,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_created_at` (`created_at`),
                INDEX `idx_status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
        
        // درج لاگ
        $stmt = $pdo->prepare("
            INSERT INTO `upload_logs` 
            (admin_id, action, media_type, category, file_name, file_size, status, error_message, ip_address, user_agent) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $data['admin_id'],
            $data['action'],
            $data['media_type'],
            $data['category'],
            $data['file_name'],
            $data['file_size'],
            $data['status'],
            $data['error_message'] ?? null,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ]);
        
    } catch (Exception $e) {
        // اگر خطایی در ثبت لاگ پیش آمد، کار اصلی متوقف نشود
        error_log("Failed to log upload activity: " . $e->getMessage());
    }
}
?>