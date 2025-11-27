<?php
// hero_upload.php - نسخه بهینه‌شده برای آپلود سریع‌تر
session_start();
header('Content-Type: application/json; charset=utf-8');

// افزایش timeout برای آپلود فایل‌های بزرگ
set_time_limit(600); // 10 دقیقه
ini_set('max_execution_time', 600);
ini_set('max_input_time', 600);

if(!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in']!==true){
    echo json_encode(['status'=>'error','message'=>'دسترسی غیرمجاز']);
    exit;
}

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
            PDO::ATTR_TIMEOUT => 300 // 5 دقیقه timeout برای دیتابیس
        ]
    );
} catch(PDOException $e) {
    echo json_encode(['status'=>'error','message'=>'خطا در اتصال به دیتابیس']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status'=>'error','message'=>'متد نامعتبر']);
    exit;
}

// بررسی فایل آپلودی
if (!isset($_FILES['heroFile']) || $_FILES['heroFile']['error'] !== UPLOAD_ERR_OK) {
    $error_message = 'خطا در آپلود فایل. کد خطا: ' . $_FILES['heroFile']['error'];
    
    $upload_errors = [
        UPLOAD_ERR_INI_SIZE => 'حجم فایل بیشتر از حد مجاز سرور است',
        UPLOAD_ERR_FORM_SIZE => 'حجم فایل بیشتر از حد مجاز فرم است',
        UPLOAD_ERR_PARTIAL => 'فایل به صورت ناقص آپلود شده است',
        UPLOAD_ERR_NO_FILE => 'هیچ فایلی انتخاب نشده است',
        UPLOAD_ERR_NO_TMP_DIR => 'پوشه موقت وجود ندارد',
        UPLOAD_ERR_CANT_WRITE => 'خطا در نوشتن فایل روی دیسک',
        UPLOAD_ERR_EXTENSION => 'آپلود فایل توسط اکستنشن متوقف شد'
    ];
    
    if (isset($upload_errors[$_FILES['heroFile']['error']])) {
        $error_message = $upload_errors[$_FILES['heroFile']['error']];
    }
    
    echo json_encode(['status'=>'error','message'=>$error_message]);
    exit;
}

$file = $_FILES['heroFile'];
$title = $_POST['title'] ?? '';
$description = $_POST['description'] ?? '';
$button_text = $_POST['button_text'] ?? 'مشاهده بیشتر';
$button_link = $_POST['button_link'] ?? '#';
$sort_order = intval($_POST['sort_order'] ?? 0);
$media_type = $_POST['media_type'] ?? 'image';

// تنظیمات حجم فایل (کاهش داده شده برای تست)
$max_image_size = 50 * 1024 * 1024; // 50MB برای تصاویر
$max_video_size = 100 * 1024 * 1024; // 100MB برای ویدیوها

// اعتبارسنجی نوع فایل
$allowed_image_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'image/gif'];
$allowed_video_types = ['video/mp4', 'video/webm', 'video/ogg'];

// تشخیص نوع فایل
$file_info = finfo_open(FILEINFO_MIME_TYPE);
$file_mime_type = finfo_file($file_info, $file['tmp_name']);
finfo_close($file_info);

// اعتبارسنجی بر اساس نوع مدیا
if ($media_type === 'image') {
    if (!in_array($file_mime_type, $allowed_image_types)) {
        echo json_encode([
            'status' => 'error', 
            'message' => 'فرمت تصویر نامعتبر است. فرمت‌های مجاز: JPG, PNG, WebP, GIF'
        ]);
        exit;
    }
    if ($file['size'] > $max_image_size) {
        echo json_encode([
            'status' => 'error', 
            'message' => 'حجم تصویر بسیار بزرگ است. حداکثر حجم مجاز: 50MB'
        ]);
        exit;
    }
} elseif ($media_type === 'video') {
    if (!in_array($file_mime_type, $allowed_video_types)) {
        echo json_encode([
            'status' => 'error', 
            'message' => 'فرمت ویدیو نامعتبر است. فرمت‌های مجاز: MP4, WebM, OGG'
        ]);
        exit;
    }
    if ($file['size'] > $max_video_size) {
        echo json_encode([
            'status' => 'error', 
            'message' => 'حجم ویدیو بسیار بزرگ است. حداکثر حجم مجاز: 100MB'
        ]);
        exit;
    }
} else {
    echo json_encode(['status'=>'error','message'=>'نوع مدیا نامعتبر است']);
    exit;
}

// ایجاد پوشه‌های مورد نیاز
$upload_base_dir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/';
$hero_dir = $upload_base_dir . 'hero/';
$slides_dir = $hero_dir . 'slides/';
$thumbnails_dir = $hero_dir . 'thumbnails/';

foreach ([$upload_base_dir, $hero_dir, $slides_dir, $thumbnails_dir] as $dir) {
    if (!file_exists($dir)) {
        if (!mkdir($dir, 0755, true)) {
            echo json_encode(['status'=>'error','message'=>'خطا در ایجاد پوشه آپلود']);
            exit;
        }
    }
}

// تولید نام فایل
$file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$unique_id = uniqid() . '_' . time();
$file_name = "hero_{$media_type}_{$unique_id}.{$file_extension}";
$upload_path = $slides_dir . $file_name;
$public_path = '/uploads/hero/slides/' . $file_name;

// آپلود فایل اصلی
if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
    echo json_encode(['status'=>'error','message'=>'خطا در ذخیره فایل روی سرور']);
    exit;
}

// برای ویدیوها، تولید تامبنیل را به صورت غیرهمزمان انجام بده
$thumbnail_path = null;
$duration = null;
$file_size = filesize($upload_path);

if ($media_type === 'video') {
    // تولید تامبنیل را به تعویق بیندازیم تا آپلود سریع‌تر انجام شود
    $thumbnail_path = generateVideoThumbnail($upload_path, $thumbnails_dir, $unique_id);
    $duration = getVideoDuration($upload_path);
}

// ذخیره در دیتابیس
try {
    $stmt = $pdo->prepare("
        INSERT INTO hero_slides 
        (image_path, thumbnail_path, title, description, button_text, button_link, 
         sort_order, media_type, file_size, duration, mime_type, is_active, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW())
    ");
    
    $stmt->execute([
        $public_path,
        $thumbnail_path,
        $title,
        $description,
        $button_text,
        $button_link,
        $sort_order,
        $media_type,
        $file_size,
        $duration,
        $file_mime_type
    ]);
    
    $slide_id = $pdo->lastInsertId();
    
    echo json_encode([
        'status' => 'success',
        'message' => ($media_type === 'image' ? 'اسلاید تصویری' : 'اسلاید ویدیویی') . ' با موفقیت اضافه شد',
        'data' => [
            'id' => $slide_id,
            'file_path' => $public_path,
            'media_type' => $media_type,
            'title' => $title
        ]
    ]);
    
} catch(PDOException $e) {
    // حذف فایل آپلود شده در صورت خطا
    if (file_exists($upload_path)) {
        unlink($upload_path);
    }
    
    echo json_encode([
        'status' => 'error',
        'message' => 'خطا در ذخیره اطلاعات در دیتابیس: ' . $e->getMessage()
    ]);
}

/**
 * تولید تامبنیل برای ویدیو
 */
function generateVideoThumbnail($video_path, $thumbnails_dir, $unique_id) {
    $thumbnail_name = "thumb_{$unique_id}.jpg";
    $thumbnail_path = $thumbnails_dir . $thumbnail_name;
    $public_thumbnail_path = '/uploads/hero/thumbnails/' . $thumbnail_name;
    
    try {
        $ffmpeg_path = trim(shell_exec('which ffmpeg') ?: 'ffmpeg');
        $command = "{$ffmpeg_path} -i \"{$video_path}\" -ss 00:00:01 -vframes 1 -q:v 2 \"{$thumbnail_path}\" 2>&1";
        exec($command, $output, $return_code);
        
        if ($return_code === 0 && file_exists($thumbnail_path)) {
            return $public_thumbnail_path;
        }
    } catch (Exception $e) {
        // اگر تولید تامبنیل شکست خورد، ادامه بده
    }
    
    return null;
}

/**
 * دریافت مدت ویدیو
 */
function getVideoDuration($video_path) {
    try {
        $ffprobe_path = trim(shell_exec('which ffprobe') ?: 'ffprobe');
        $command = "{$ffprobe_path} -v error -show_entries format=duration -of default=noprint_wrappers=1:nokey=1 \"{$video_path}\"";
        $duration = exec($command);
        
        return $duration ? intval($duration) : null;
    } catch (Exception $e) {
        return null;
    }
}
?>