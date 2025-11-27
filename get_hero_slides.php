<?php
// get_hero_slides.php - نسخه آپدیت شده با اطلاعات جدید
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
        'message' => 'خطا در اتصال به پایگاه داده'
    ]);
    exit;
}

try {
    // دریافت اسلایدها با اطلاعات کامل
    $stmt = $pdo->prepare("
        SELECT 
            id,
            image_path,
            thumbnail_path,
            title,
            description,
            button_text,
            button_link,
            sort_order,
            media_type,
            file_size,
            duration,
            mime_type,
            is_active,
            created_at,
            updated_at
        FROM hero_slides 
        WHERE is_active = 1 
        ORDER BY sort_order ASC, created_at DESC
    ");
    $stmt->execute();
    $slides = $stmt->fetchAll();
    
    // پردازش و بهبود داده‌ها
    $processed_slides = [];
    foreach ($slides as $slide) {
        // تعیین نوع مدیا (برای فایل‌های قدیمی)
        $media_type = $slide['media_type'] ?? 'image';
        if (!$media_type || $media_type === 'image') {
            // برای فایل‌های قدیمی که media_type ندارند، بر اساس پسوند تشخیص بده
            $extension = strtolower(pathinfo($slide['image_path'], PATHINFO_EXTENSION));
            $video_extensions = ['mp4', 'webm', 'ogg', 'mov', 'avi', 'mpeg', 'mkv'];
            if (in_array($extension, $video_extensions)) {
                $media_type = 'video';
            }
        }
        
        // بررسی وجود فایل فیزیکی
        $file_exists = file_exists($_SERVER['DOCUMENT_ROOT'] . $slide['image_path']);
        $thumbnail_exists = $slide['thumbnail_path'] ? file_exists($_SERVER['DOCUMENT_ROOT'] . $slide['thumbnail_path']) : false;
        
        // تولید URL نمایش
        $display_url = $media_type === 'video' && $thumbnail_exists ? 
            $slide['thumbnail_path'] : $slide['image_path'];
        
        // فرمت کردن اطلاعات
        $file_size_formatted = $slide['file_size'] ? formatFileSize($slide['file_size']) : null;
        $duration_formatted = $slide['duration'] ? formatDuration($slide['duration']) : null;
        
        $processed_slides[] = [
            'id' => $slide['id'],
            'file_path' => $slide['image_path'],
            'file_url' => $slide['image_path'],
            'thumbnail_path' => $slide['thumbnail_path'],
            'display_url' => $display_url,
            'title' => $slide['title'] ?? 'بدون عنوان',
            'description' => $slide['description'] ?? '',
            'button_text' => $slide['button_text'] ?? 'مشاهده بیشتر',
            'button_link' => $slide['button_link'] ?? '#',
            'sort_order' => $slide['sort_order'] ?? 0,
            'media_type' => $media_type,
            'file_size' => $slide['file_size'],
            'file_size_formatted' => $file_size_formatted,
            'duration' => $slide['duration'],
            'duration_formatted' => $duration_formatted,
            'mime_type' => $slide['mime_type'],
            'is_active' => $slide['is_active'] ?? 1,
            'file_exists' => $file_exists,
            'thumbnail_exists' => $thumbnail_exists,
            'created_at' => $slide['created_at'],
            'updated_at' => $slide['updated_at'],
            'type' => 'hero_slide',
            'badge_class' => $media_type === 'video' ? 'badge-video' : 'badge-image',
            'badge_text' => $media_type === 'video' ? 'ویدیو' : 'تصویر',
            'icon' => $media_type === 'video' ? 'fa-video' : 'fa-image'
        ];
    }
    
    echo json_encode([
        'status' => 'success',
        'count' => count($processed_slides),
        'data' => $processed_slides
    ]);
    
} catch(PDOException $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'خطا در دریافت اسلایدها'
    ]);
}

// توابع کمکی
function formatFileSize($bytes) {
    if ($bytes == 0) return '0 B';
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $base = 1024;
    $class = min((int)log($bytes, $base), count($units) - 1);
    return sprintf('%1.2f %s', $bytes / pow($base, $class), $units[$class]);
}

function formatDuration($seconds) {
    $hours = floor($seconds / 3600);
    $minutes = floor(($seconds % 3600) / 60);
    $seconds = $seconds % 60;
    
    if ($hours > 0) {
        return sprintf("%02d:%02d:%02d", $hours, $minutes, $seconds);
    } else {
        return sprintf("%02d:%02d", $minutes, $seconds);
    }
}
?>