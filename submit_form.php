<?php
// submit_form.php - نسخه نهایی با رفع خطای نوع داده
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

// دریافت و پردازش داده‌های فرم
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = $_POST;
error_log("📋 فرم درخواست مشاوره ارسال شد");

// اعتبارسنجی فیلدهای ضروری
$required = ['fullName', 'phoneNumber', 'province'];
foreach ($required as $field) {
    if (empty(trim($input[$field] ?? ''))) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => "فیلد {$field} الزامی است"]);
        exit;
    }
}

// اعتبارسنجی شماره تلفن
$phone_number = preg_replace('/\D/', '', $input['phoneNumber']);
if (strlen($phone_number) !== 11 || !preg_match('/^09[0-9]{9}$/', $input['phoneNumber'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'شماره تلفن معتبر نیست']);
    exit;
}

// آماده‌سازی داده‌ها
$full_name = trim($input['fullName']);
$email = trim($input['email'] ?? '');
$company_name = trim($input['companyName'] ?? '');
$position = trim($input['position'] ?? '');
$province = trim($input['province'] ?? '');

// پردازش فیلدهای آرایه‌ای
function processArrayField($data, $field) {
    if (!isset($data[$field])) return '';
    if (is_array($data[$field])) {
        return implode(', ', array_filter($data[$field]));
    }
    return trim($data[$field]);
}

// پردازش داده‌ها
$dispenser_type = processArrayField($input, 'dispenserType');
$wallbox_power = trim($input['wallboxPower'] ?? '');
$wallbox_count = intval($input['wallboxCount'] ?? 0);
$connector_type = processArrayField($input, 'connectorType');
$installation_type = trim($input['installationType'] ?? '');
$installation_location = processArrayField($input, 'installationLocation');
$electric_access = processArrayField($input, 'electricAccess');
$physical_space = processArrayField($input, 'physicalSpace');
$total_parking = intval($input['totalParking'] ?? 0);
$project_description = trim($input['projectDescription'] ?? '');
$timeline = trim($input['timeline'] ?? '');
$budget_range = trim($input['budgetRange'] ?? '');
$contact_method = processArrayField($input, 'contactMethod');
$preferred_time = trim($input['preferredTime'] ?? '');
$additional_notes = trim($input['additionalNotes'] ?? '');

// فیلدهای اضافی
$ac_power = '';
$ac_count = 0;
$dc_power = '';
$dc_count = 0;
$parking_type = '';

// شماره پیگیری - فقط عدد
$tracking_number = rand(1000, 9999); // فقط عدد
$tracking_id = 'ALA-' . date('Ymd') . '-' . $tracking_number; // برای نمایش به کاربر

try {
    // درج در دیتابیس
    $stmt = $pdo->prepare("
        INSERT INTO consultation_requests 
        (full_name, phone_number, email, company_name, position, province,
         dispenser_type, wallbox_power, wallbox_count, ac_power, ac_count, 
         dc_power, dc_count, connector_type, installation_type, installation_location,
         parking_type, electric_access, physical_space, total_parking, 
         project_description, timeline, budget_range, contact_method, preferred_time, 
         additional_notes, submission_date, sms_status)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),'pending')
    ");

    $stmt->execute([
        $full_name, $phone_number, $email, $company_name, $position, $province,
        $dispenser_type, $wallbox_power, $wallbox_count, $ac_power, $ac_count,
        $dc_power, $dc_count, $connector_type, $installation_type, $installation_location,
        $parking_type, $electric_access, $physical_space, $total_parking,
        $project_description, $timeline, $budget_range, $contact_method, $preferred_time,
        $additional_notes
    ]);

    $insert_id = $pdo->lastInsertId();
    
    error_log("✅ داده‌ها با موفقیت ذخیره شد - ID: " . $insert_id);
    
    // ارسال پیامک با endpoint صحیح
    $sms_result = sendPatternSMS($full_name, $phone_number, $tracking_number, $tracking_id, $insert_id);
    
    echo json_encode([
        'success' => true,
        'message' => "✅ درخواست شما با شماره پیگیری {$tracking_id} ثبت شد.",
        'sms_status' => $sms_result,
        'tracking_id' => $tracking_id
    ]);

} catch(PDOException $e) {
    $error_message = $e->getMessage();
    error_log("❌ خطا در ثبت اطلاعات: " . $error_message);
    
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => '❌ خطا در ثبت اطلاعات']);
}

// تابع ارسال پیامک با endpoint صحیح از پشتیبان
function sendPatternSMS($name, $phone, $tracking_number, $tracking_id, $insert_id) {
    $mobile = '+98' . substr($phone, 1); // فرمت بین‌المللی با +
    
    // تنظیمات براساس نمونه کد پشتیبان
    $api_key = "YTA0ZWIyMjctZmJkMy00Y2I0LWFhOGMtOWIzMThiMGY5YWJjM2UyMjYyNDU2OTgyYTBmNzY1MWVjZmFhMDg3Y2YzZTQ=";
    $pattern_code = "ncijxf4nta4z6rj";
    $originator = "+983000505"; // با + و کد کشور
    
    // 🔥 اصلاح نهایی: tracking باید عددی باشد
    $post_data = [
        "sending_type" => "pattern",
        "from_number" => $originator,
        "code" => $pattern_code,
        "recipients" => [
            $mobile
        ],
        "params" => [
            "name" => $name,
            "tracking" => (int)$tracking_number // عددی!
        ]
    ];
    
    $url = "https://edge.ippanel.com/v1/api/send";
    
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($post_data, JSON_UNESCAPED_UNICODE),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            "Content-Type: application/json",
            "Authorization: " . $api_key
        ],
        CURLOPT_TIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => false
    ]);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);
    
    error_log("📱 API پترن - URL: " . $url . " - HTTP: " . $http_code . " - Response: " . $response);
    
    // تحلیل پاسخ
    $sms_status = 'نامشخص';
    
    if ($curl_error) {
        $sms_status = 'خطا در اتصال: ' . $curl_error;
    } else {
        $result = json_decode($response, true);
        if ($result && isset($result['meta']['status']) && $result['meta']['status'] === true) {
            $sms_status = 'ارسال موفق';
        } elseif ($result && isset($result['meta']['message'])) {
            $sms_status = $result['meta']['message'];
        } else {
            $sms_status = 'پاسخ: ' . substr($response, 0, 100);
        }
    }
    
    // ذخیره وضعیت در دیتابیس
    try {
        global $pdo;
        $updateStmt = $pdo->prepare("UPDATE consultation_requests SET sms_status = ? WHERE id = ?");
        $updateStmt->execute([$sms_status, $insert_id]);
        
        error_log("📱 وضعیت SMS ذخیره شد: " . $sms_status);
    } catch (PDOException $e) {
        error_log("❌ خطا در ذخیره وضعیت SMS: " . $e->getMessage());
    }
    
    return $sms_status;
}
?>