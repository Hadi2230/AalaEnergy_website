<?php
// delete_hero_slide.php - نسخه حرفه‌ای با مدیریت کامل فایل‌ها
session_start();
header('Content-Type: application/json; charset=utf-8');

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
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch(PDOException $e) {
    echo json_encode(['status'=>'error','message'=>'خطا در اتصال به دیتابیس']);
    exit;
}

// دریافت داده‌های JSON
$input = json_decode(file_get_contents('php://input'), true);
$slide_id = $input['id'] ?? null;

if (!$slide_id) {
    echo json_encode(['status'=>'error','message'=>'شناسه اسلاید ارسال نشده']);
    exit;
}

try {
    // شروع تراکنش برای اطمینان از یکپارچگی داده‌ها
    $pdo->beginTransaction();
    
    // دریافت اطلاعات کامل اسلاید
    $stmt = $pdo->prepare("
        SELECT 
            id, image_path, thumbnail_path, title, media_type 
        FROM hero_slides 
        WHERE id = ?
    ");
    $stmt->execute([$slide_id]);
    $slide = $stmt->fetch();
    
    if (!$slide) {
        $pdo->rollBack();
        echo json_encode(['status'=>'error','message'=>'اسلاید پیدا نشد']);
        exit;
    }
    
    $media_type = $slide['media_type'] ?? 'image';
    $title = $slide['title'] ?? 'بدون عنوان';
    
    // حذف از دیتابیس
    $deleteStmt = $pdo->prepare("DELETE FROM hero_slides WHERE id = ?");
    $deleteStmt->execute([$slide_id]);
    
    // مدیریت حذف فایل‌های فیزیکی
    $deleted_files = [];
    
    // حذف فایل اصلی
    if (!empty($slide['image_path'])) {
        $main_file_path = $_SERVER['DOCUMENT_ROOT'] . $slide['image_path'];
        if (file_exists($main_file_path)) {
            if (unlink($main_file_path)) {
                $deleted_files[] = [
                    'type' => 'main_file',
                    'path' => $main_file_path,
                    'success' => true
                ];
            } else {
                $deleted_files[] = [
                    'type' => 'main_file', 
                    'path' => $main_file_path,
                    'success' => false,
                    'error' => 'خطا در حذف فایل اصلی'
                ];
            }
        }
    }
    
    // حذف تامبنیل (مخصوص ویدیوها)
    if (!empty($slide['thumbnail_path'])) {
        $thumb_file_path = $_SERVER['DOCUMENT_ROOT'] . $slide['thumbnail_path'];
        if (file_exists($thumb_file_path)) {
            if (unlink($thumb_file_path)) {
                $deleted_files[] = [
                    'type' => 'thumbnail',
                    'path' => $thumb_file_path,
                    'success' => true
                ];
            } else {
                $deleted_files[] = [
                    'type' => 'thumbnail',
                    'path' => $thumb_file_path,
                    'success' => false,
                    'error' => 'خطا در حذف تامبنیل'
                ];
            }
        }
    }
    
    // تایید تراکنش
    $pdo->commit();
    
    // آماده کردن پیام موفقیت
    $media_type_text = $media_type === 'video' ? 'ویدیو' : 'تصویر';
    $success_message = "{$media_type_text} «{$title}» با موفقیت حذف شد";
    
    // بررسی اگر بعضی فایل‌ها حذف نشدند
    $failed_deletes = array_filter($deleted_files, fn($file) => !$file['success']);
    if (count($failed_deletes) > 0) {
        $success_message .= " (توجه: برخی فایل‌های فیزیکی حذف نشدند)";
    }
    
    echo json_encode([
        'status' => 'success',
        'message' => $success_message,
        'data' => [
            'id' => $slide_id,
            'title' => $title,
            'media_type' => $media_type,
            'files_deletion_report' => $deleted_files,
            'all_files_deleted' => count($failed_deletes) === 0
        ]
    ]);
    
} catch(PDOException $e) {
    // rollback در صورت خطا
    $pdo->rollBack();
    
    echo json_encode([
        'status' => 'error',
        'message' => 'خطا در حذف اسلاید: ' . $e->getMessage(),
        'debug' => [
            'slide_id' => $slide_id,
            'error_info' => $e->getMessage()
        ]
    ]);
} catch(Exception $e) {
    $pdo->rollBack();
    
    echo json_encode([
        'status' => 'error',
        'message' => 'خطای غیرمنتظره: ' . $e->getMessage()
    ]);
}
?>