<?php
// get_submissions.php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'دسترسی غیرمجاز']);
    exit;
}

require_once 'config.php';

try {
    $stmt = $pdo->prepare("
        SELECT 
            id, full_name, phone_number, email, company_name, position, province,
            dispenser_type, wallbox_power, wallbox_count, connector_type, installation_type, 
            installation_location, electric_access, physical_space, total_parking, 
            project_description, timeline, budget_range, contact_method, preferred_time, 
            additional_notes, submission_date, sms_status
        FROM consultation_requests 
        ORDER BY submission_date DESC
    ");
    $stmt->execute();
    $submissions = $stmt->fetchAll();

    // تنظیم مقدار پیش‌فرض برای sms_status
    foreach ($submissions as &$sub) {
        if (!isset($sub['sms_status']) || $sub['sms_status'] === '') {
            $sub['sms_status'] = 'pending';
        }
    }

    echo json_encode([
        'status' => 'success',
        'count' => count($submissions),
        'data' => $submissions
    ]);

} catch(PDOException $e) {
    error_log("Get submissions error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'خطا در دریافت داده‌ها']);
}
?>