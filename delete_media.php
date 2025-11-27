<?php
// delete_media.php - نسخه ساده‌شده و اصلاح شده
session_start();
header('Content-Type: application/json; charset=utf-8');

// بررسی لاگین ادمین
if(!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in']!==true){
    echo json_encode([
        'status' => 'error',
        'message' => 'دسترسی غیرمجاز. لطفاً مجدداً وارد شوید.'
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
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch(PDOException $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'خطا در اتصال به پایگاه داده'
    ]);
    exit;
}

// دریافت داده‌های ورودی
$input = json_decode(file_get_contents('php://input'), true);
$media_id = $input['id'] ?? 0;
$category = $input['category'] ?? 'gallery';
$media_type = $input['media_type'] ?? 'image';

// اعتبارسنجی
if ($media_id <= 0) {
    echo json_encode([
        'status' => 'error',
        'message' => 'شناسه مدیا معتبر نیست'
    ]);
    exit;
}

try {
    // تعیین جدول
    $table_name = ($category === 'hero_slider') ? 'hero_slides' : 'gallery_media';
    
    // دریافت اطلاعات مدیا
    if ($category === 'hero_slider') {
        $sql = "SELECT id, image_path as file_path, title FROM {$table_name} WHERE id = ?";
    } else {
        $sql = "SELECT id, file_path, title, media_type FROM {$table_name} WHERE id = ?";
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$media_id]);
    $media = $stmt->fetch();
    
    if (!$media) {
        echo json_encode([
            'status' => 'error',
            'message' => 'مدیا پیدا نشد'
        ]);
        exit;
    }
    
    // حذف از دیتابیس
    $delete_sql = "DELETE FROM {$table_name} WHERE id = ?";
    $delete_stmt = $pdo->prepare($delete_sql);
    $delete_result = $delete_stmt->execute([$media_id]);
    
    if (!$delete_result) {
        throw new Exception('خطا در حذف از دیتابیس');
    }
    
    // حذف فایل فیزیکی
    $file_deleted = false;
    $file_path = $_SERVER['DOCUMENT_ROOT'] . $media['file_path'];
    
    if (file_exists($file_path)) {
        $file_deleted = unlink($file_path);
    }
    
    // پیام موفقیت
    $media_type_text = ($category === 'hero_slider') ? 'اسلاید' : ($media['media_type'] === 'video' ? 'ویدیو' : 'تصویر');
    $title = $media['title'] ?? 'بدون عنوان';
    
    echo json_encode([
        'status' => 'success',
        'message' => "{$media_type_text} «{$title}» با موفقیت حذف شد",
        'data' => [
            'id' => $media_id,
            'file_deleted' => $file_deleted,
            'file_path' => $file_path
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'خطا در حذف مدیا: ' . $e->getMessage()
    ]);
}
?>