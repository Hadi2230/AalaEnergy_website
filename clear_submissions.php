<?php
// clear_submissions.php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'دسترسی غیرمجاز']);
    exit;
}

require_once 'config.php';

try {
    $stmt = $pdo->prepare("TRUNCATE TABLE consultation_requests");
    $stmt->execute();
    
    echo json_encode([
        'status' => 'success', 
        'message' => '✅ تمام درخواست‌ها با موفقیت پاک شدند'
    ]);
    
} catch(PDOException $e) {
    error_log("Clear submissions error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'status' => 'error', 
        'message' => '❌ خطا در پاک کردن داده‌ها: ' . $e->getMessage()
    ]);
}
?>