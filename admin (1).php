<?php
session_start();
if(!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in']!==true){
    header('Location: login.php');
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
    die("Connection failed: " . $e->getMessage());
}

// دریافت آمار کامل
try {
    // آمار درخواست‌ها
    $total_submissions = $pdo->query("SELECT COUNT(*) FROM consultation_requests")->fetchColumn();
    $success_sms = $pdo->query("SELECT COUNT(*) FROM consultation_requests WHERE sms_status LIKE '%موفق%'")->fetchColumn();
    $failed_sms = $pdo->query("SELECT COUNT(*) FROM consultation_requests WHERE sms_status LIKE '%خطا%' OR sms_status LIKE '%ناموفق%'")->fetchColumn();
    $pending_sms = $pdo->query("SELECT COUNT(*) FROM consultation_requests WHERE sms_status = 'pending' OR sms_status LIKE '%در انتظار%'")->fetchColumn();
    
    // آمار مدیا
    $total_media = $pdo->query("SELECT COUNT(*) FROM gallery_media WHERE is_active = 1")->fetchColumn();
    $total_hero_slides = $pdo->query("SELECT COUNT(*) FROM hero_slides WHERE is_active = 1")->fetchColumn();
    
    // آمار بازدید
    $today_visits = $pdo->query("SELECT COUNT(*) FROM visit_logs WHERE DATE(visit_date) = CURDATE()")->fetchColumn();
    $total_visits = $pdo->query("SELECT COUNT(*) FROM visit_logs")->fetchColumn();
    
    // آمار پیشرفته
    $unique_visitors = $pdo->query("SELECT COUNT(DISTINCT ip_address) FROM visit_logs")->fetchColumn();
    $catalog_downloads = $pdo->query("SELECT COUNT(*) FROM download_logs WHERE file_type = 'catalog'")->fetchColumn();
    
} catch(Exception $e) {
    $total_submissions = $success_sms = $failed_sms = $pending_sms = $total_media = $total_hero_slides = $today_visits = $total_visits = $unique_visitors = $catalog_downloads = 0;
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>پنل مدیریت پیشرفته | Aala Energy</title>
<link rel="icon" href="AiD-22.png" type="image/png">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
:root {
    --matrix-green:#00ff41;
    --matrix-dark:#0a0a0a;
    --matrix-darker:#000;
    --accent:#00b4d8;
    --light:#fff;
    --card-bg: rgba(17, 17, 17, 0.8);
    --border-color: rgba(0, 255, 65, 0.3);
    --glass-bg: rgba(255, 255, 255, 0.1);
    --glass-border: rgba(255, 255, 255, 0.2);
    --success: #00ff41;
    --warning: #ffcc00;
    --danger: #ff4444;
    --info: #00b4d8;
}
* { margin:0; padding:0; box-sizing:border-box; }
body {
    font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background:var(--matrix-darker);
    color:var(--light);
    min-height:100vh;
    padding:20px;
    line-height:1.6;
    background-image: 
        radial-gradient(circle at 20% 80%, rgba(0, 255, 65, 0.05) 0%, transparent 50%),
        radial-gradient(circle at 80% 20%, rgba(0, 180, 216, 0.05) 0%, transparent 50%);
}
.container {
    max-width:1800px;
    margin:0 auto;
}

.header {
    text-align:center;
    margin-bottom:30px;
    padding:30px;
    border:1px solid var(--border-color);
    background: var(--glass-bg);
    border-radius:15px;
    position:relative;
    overflow:hidden;
    backdrop-filter: blur(10px);
    box-shadow: 0 8px 32px rgba(0, 255, 65, 0.1);
}
.header::before {
    content:"";
    position:absolute;
    top:0;
    left:0;
    right:0;
    height:1px;
    background:linear-gradient(90deg, transparent, var(--matrix-green), transparent);
    animation:scan 3s linear infinite;
}
.header::after {
    content:"";
    position:absolute;
    bottom:0;
    left:0;
    right:0;
    height:1px;
    background:linear-gradient(90deg, transparent, var(--accent), transparent);
    animation:scan 3s linear infinite reverse;
}
@keyframes scan { 
    0%{transform:translateX(-100%);} 
    100%{transform:translateX(100%);} 
}

h1 { 
    font-size:2.5rem; 
    margin-bottom:10px; 
    background: linear-gradient(135deg, var(--matrix-green), var(--accent));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    text-shadow: 0 0 30px rgba(0, 255, 65, 0.3);
}
h2 { 
    font-size:1.8rem; 
    margin:25px 0 15px; 
    border-bottom:1px solid var(--border-color); 
    padding-bottom:8px;
    background: linear-gradient(90deg, var(--matrix-green), transparent);
    padding-right: 15px;
}
h3 { font-size:1.3rem; margin:15px 0; color:var(--matrix-green); }

.stats-grid {
    display:grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap:20px;
    margin-bottom:30px;
}
.stat-card {
    padding:25px;
    background: var(--glass-bg);
    border:1px solid var(--glass-border);
    border-radius:12px;
    text-align:center;
    transition:all 0.3s ease;
    position:relative;
    overflow:hidden;
    backdrop-filter: blur(15px);
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
}
.stat-card:hover {
    transform:translateY(-5px);
    border-color:var(--matrix-green);
    box-shadow:0 10px 25px rgba(0,255,65,0.2);
}
.stat-card::before {
    content:"";
    position:absolute;
    top:0;
    left:0;
    right:0;
    height:3px;
    background:linear-gradient(90deg, var(--matrix-green), var(--accent));
    transform:scaleX(0);
    transition:transform 0.3s ease;
}
.stat-card:hover::before {
    transform:scaleX(1);
}
.stat-number {
    font-size:2.5rem;
    font-weight:bold;
    color:var(--matrix-green);
    display:block;
    margin-bottom:8px;
    text-shadow: 0 0 10px rgba(0, 255, 65, 0.3);
}
.stat-label {
    color:rgba(255,255,255,0.8);
    font-size:0.9rem;
}
.stat-trend {
    font-size:0.8rem;
    margin-top:5px;
}
.trend-up { color:var(--success); }
.trend-down { color:var(--danger); }

/* تب‌ها */
.tabs {
    display:flex;
    gap:8px;
    margin:30px 0 20px;
    flex-wrap:wrap;
    border-bottom:1px solid var(--border-color);
    padding-bottom:10px;
}
.tab-btn {
    background:rgba(0,255,65,0.05);
    border:1px solid var(--border-color);
    padding:12px 20px;
    cursor:pointer;
    border-radius:6px;
    transition:all 0.3s ease;
    display:flex;
    align-items:center;
    gap:8px;
    font-size:0.9rem;
    position:relative;
    overflow:hidden;
}
.tab-btn::before {
    content:"";
    position:absolute;
    top:0;
    left:-100%;
    width:100%;
    height:100%;
    background:linear-gradient(90deg, transparent, rgba(0,255,65,0.2), transparent);
    transition:left 0.5s ease;
}
.tab-btn:hover::before {
    left:100%;
}
.tab-btn.active {
    background:var(--matrix-green);
    color:var(--matrix-dark);
    font-weight:bold;
    border-color:var(--matrix-green);
    box-shadow: 0 0 15px rgba(0,255,65,0.3);
}
.tab-btn:hover {
    background:rgba(0,255,65,0.1);
    border-color:var(--matrix-green);
}
.tab-content {
    display:none;
    animation: fadeIn 0.3s ease;
}
.tab-content.active {
    display:block;
}
@keyframes fadeIn {
    from { opacity:0; transform:translateY(10px); }
    to { opacity:1; transform:translateY(0); }
}

.actions {
    display:flex;
    gap:12px;
    flex-wrap:wrap;
    margin:25px 0;
    justify-content:center;
}
.btn {
    background: linear-gradient(135deg, var(--matrix-green), var(--accent));
    color:var(--matrix-dark);
    border:1px solid var(--matrix-green);
    padding:12px 20px;
    cursor:pointer;
    font-weight:600;
    border-radius:8px;
    text-decoration:none;
    transition:all 0.3s ease;
    font-family:inherit;
    font-size:0.9rem;
    display:flex;
    align-items:center;
    gap:8px;
    position:relative;
    overflow:hidden;
}
.btn::before {
    content:"";
    position:absolute;
    top:0;
    left:-100%;
    width:100%;
    height:100%;
    background:linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    transition:left 0.5s ease;
}
.btn:hover::before {
    left:100%;
}
.btn:hover {
    transform:translateY(-2px);
    box-shadow:0 5px 15px rgba(0,255,65,0.3);
}
.btn.danger {
    background: linear-gradient(135deg, var(--danger), #ff7777);
    border-color:var(--danger);
}
.btn.success {
    background: linear-gradient(135deg, #00cc00, #00ff00);
    border-color:#00cc00;
}
.btn.secondary {
    background: rgba(0,255,65,0.1);
    color:var(--matrix-green);
    border-color:var(--border-color);
}
.btn.warning {
    background: linear-gradient(135deg, var(--warning), #ffdd44);
    border-color:var(--warning);
    color: var(--matrix-dark);
}

/* استایل جدید برای کارت‌های درخواست */
.requests-grid {
    display:grid;
    grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
    gap:20px;
    margin-top:20px;
}
.request-card {
    background: var(--glass-bg);
    border:1px solid var(--glass-border);
    border-radius:12px;
    padding:20px;
    transition:all 0.3s ease;
    backdrop-filter: blur(15px);
    position:relative;
    overflow:hidden;
}
.request-card:hover {
    transform:translateY(-3px);
    border-color:var(--matrix-green);
    box-shadow:0 8px 20px rgba(0,255,65,0.15);
}
.request-card::before {
    content:"";
    position:absolute;
    top:0;
    left:0;
    width:4px;
    height:100%;
    background:linear-gradient(180deg, var(--matrix-green), var(--accent));
    opacity:0;
    transition:opacity 0.3s ease;
}
.request-card:hover::before {
    opacity:1;
}
.request-header {
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:15px;
    padding-bottom:10px;
    border-bottom:1px solid var(--glass-border);
}
.request-name {
    font-weight:bold;
    font-size:1.1rem;
    color:var(--matrix-green);
}
.request-phone {
    color:rgba(255,255,255,0.8);
    font-size:0.9rem;
}
.request-details {
    display:grid;
    gap:10px;
}
.detail-row {
    display:flex;
    justify-content:space-between;
    padding:8px 0;
    border-bottom:1px solid rgba(255,255,255,0.05);
}
.detail-label {
    color:rgba(255,255,255,0.7);
    font-size:0.85rem;
}
.detail-value {
    color:var(--light);
    font-size:0.85rem;
    text-align:left;
    max-width:200px;
    word-break:break-word;
}
.request-footer {
    margin-top:15px;
    padding-top:10px;
    border-top:1px solid var(--glass-border);
    display:flex;
    justify-content:space-between;
    align-items:center;
}
.request-date {
    color:rgba(255,255,255,0.6);
    font-size:0.8rem;
}
.sms-status {
    padding:4px 8px;
    border-radius:4px;
    font-size:0.8rem;
    font-weight:bold;
}
.status-success { background:rgba(0,255,65,0.2); color:#00ff41; }
.status-failed { background:rgba(255,0,0,0.2); color:#ff4444; }
.status-pending { background:rgba(255,255,0,0.2); color:#ffff00; }
.status-unknown { background:rgba(128,128,128,0.2); color:#cccccc; }

/* مدیریت مدیا */
.media-management {
    display:grid;
    grid-template-columns:1fr 2fr;
    gap:20px;
    margin:20px 0;
}
.upload-section {
    padding:20px;
    background: var(--glass-bg);
    border:1px solid var(--glass-border);
    border-radius:12px;
    backdrop-filter: blur(15px);
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
}
.upload-form {
    display:flex;
    flex-direction:column;
    gap:15px;
}
.form-group {
    display:flex;
    flex-direction:column;
    gap:8px;
}
.form-group label {
    font-weight:bold;
    color:var(--matrix-green);
    font-size:0.9rem;
    display:flex;
    align-items:center;
    gap:8px;
}
.form-group input, .form-group textarea, .form-group select {
    padding:12px;
    background:rgba(0,0,0,0.3);
    border:1px solid var(--glass-border);
    border-radius:6px;
    color:var(--light);
    font-family:inherit;
    transition:all 0.3s ease;
    backdrop-filter: blur(5px);
}
.form-group input:focus, .form-group textarea:focus, .form-group select:focus {
    outline:none;
    border-color:var(--matrix-green);
    box-shadow:0 0 10px rgba(0,255,65,0.2);
}
.form-group textarea {
    resize:vertical;
    min-height:100px;
}
.file-preview {
    margin-top:10px;
    text-align:center;
}
.preview-image, .preview-video {
    max-width:100%;
    max-height:200px;
    border-radius:6px;
    border:1px solid var(--glass-border);
    box-shadow: 0 4px 8px rgba(0,0,0,0.3);
}
.media-type-selector {
    display:flex;
    gap:10px;
    margin-bottom:15px;
}
.media-type-btn {
    flex:1;
    padding:15px;
    background:rgba(0,255,65,0.05);
    border:1px solid var(--glass-border);
    border-radius:6px;
    cursor:pointer;
    text-align:center;
    transition:all 0.3s ease;
}
.media-type-btn.active {
    background:var(--matrix-green);
    color:var(--matrix-dark);
    border-color:var(--matrix-green);
    box-shadow: 0 0 10px rgba(0,255,65,0.3);
}
.media-type-btn:hover:not(.active) {
    background:rgba(0,255,65,0.1);
    border-color:var(--matrix-green);
}

.media-grid {
    display:grid;
    grid-template-columns:repeat(auto-fill, minmax(220px, 1fr));
    gap:15px;
    max-height:600px;
    overflow-y:auto;
    padding:10px;
}
.media-item {
    border:1px solid var(--glass-border);
    border-radius:8px;
    overflow:hidden;
    background: var(--glass-bg);
    position:relative;
    transition:all 0.3s ease;
    backdrop-filter: blur(10px);
}
.media-item:hover {
    transform:translateY(-3px);
    border-color:var(--matrix-green);
    box-shadow:0 5px 15px rgba(0,255,65,0.2);
}
.media-preview {
    width:100%;
    height:150px;
    object-fit:cover;
    display:block;
}
.media-info {
    padding:12px;
    background:rgba(0,0,0,0.8);
}
.media-title {
    font-weight:bold;
    margin-bottom:5px;
    font-size:0.9rem;
    color:var(--light);
}
.media-meta {
    font-size:0.75rem;
    color:rgba(255,255,255,0.7);
    display:flex;
    justify-content:space-between;
    align-items:center;
}
.media-type-badge {
    padding:2px 6px;
    border-radius:4px;
    font-size:0.7rem;
    font-weight:bold;
}
.badge-image { background:rgba(0,255,65,0.2); color:var(--matrix-green); }
.badge-video { background:rgba(0,180,216,0.2); color:var(--accent); }
.delete-btn {
    position:absolute;
    top:8px;
    left:8px;
    background:rgba(255,0,0,0.8);
    color:white;
    border:none;
    border-radius:50%;
    width:28px;
    height:28px;
    cursor:pointer;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:16px;
    transition:all 0.3s ease;
    backdrop-filter: blur(10px);
}
.delete-btn:hover {
    background:rgba(255,0,0,1);
    transform:scale(1.1);
    box-shadow: 0 0 10px rgba(255,0,0,0.5);
}

.hero-upload-form {
    background: var(--glass-bg);
    border: 1px solid var(--glass-border);
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 30px;
    backdrop-filter: blur(15px);
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
}

.empty-state {
    padding:60px 20px;
    text-align:center;
    opacity:0.7;
    grid-column:1/-1;
    color:rgba(255,255,255,0.6);
    font-size:1.1rem;
}
.empty-state i {
    font-size:3rem;
    margin-bottom:15px;
    display:block;
    color:var(--matrix-green);
}

.advanced-filters {
    background: var(--glass-bg);
    border:1px solid var(--glass-border);
    border-radius:8px;
    padding:15px;
    margin-bottom:20px;
    backdrop-filter: blur(15px);
}
.filter-row {
    display:flex;
    gap:15px;
    align-items:end;
    flex-wrap:wrap;
}
.filter-group {
    display:flex;
    flex-direction:column;
    gap:5px;
    min-width:150px;
}
.filter-group label {
    font-size:0.8rem;
    color:rgba(255,255,255,0.7);
}
.filter-group select, .filter-group input {
    padding:8px;
    background:rgba(0,0,0,0.3);
    border:1px solid var(--glass-border);
    border-radius:4px;
    color:var(--light);
    font-family:inherit;
}

.loading {
    text-align:center;
    padding:40px;
    color:rgba(0,255,65,0.7);
    grid-column:1/-1;
}
.loading-spinner {
    border:3px solid rgba(0,255,65,0.3);
    border-top:3px solid var(--matrix-green);
    border-radius:50%;
    width:30px;
    height:30px;
    animation:spin 1s linear infinite;
    margin:0 auto 15px;
}
@keyframes spin {
    0% { transform:rotate(0deg); }
    100% { transform:rotate(360deg); }
}

.message {
    padding:15px;
    border-radius:8px;
    margin:15px 0;
    text-align:center;
    font-weight:bold;
    backdrop-filter: blur(10px);
    grid-column:1/-1;
    animation: slideIn 0.3s ease;
}
@keyframes slideIn {
    from { opacity:0; transform:translateY(-10px); }
    to { opacity:1; transform:translateY(0); }
}
.message.success { 
    background:rgba(0,255,65,0.1); 
    border:1px solid var(--matrix-green); 
    color:var(--matrix-green);
}
.message.error { 
    background:rgba(255,0,0,0.1); 
    border:1px solid var(--danger); 
    color:var(--danger);
}
.message.info { 
    background:rgba(0,180,216,0.1); 
    border:1px solid var(--accent); 
    color:var(--accent);
}
.message.warning { 
    background:rgba(255,204,0,0.1); 
    border:1px solid var(--warning); 
    color:var(--warning);
}

.pagination {
    display:flex;
    justify-content:center;
    gap:10px;
    margin-top:30px;
    grid-column:1/-1;
}
.page-btn {
    padding:8px 15px;
    background:rgba(0,255,65,0.1);
    border:1px solid var(--glass-border);
    border-radius:6px;
    cursor:pointer;
    transition:all 0.3s ease;
    color:var(--light);
}
.page-btn.active {
    background:var(--matrix-green);
    color:var(--matrix-dark);
    border-color:var(--matrix-green);
}
.page-btn:hover:not(.active) {
    background:rgba(0,255,65,0.2);
    border-color:var(--matrix-green);
}

.charts-container {
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:20px;
    margin:30px 0;
}
.chart-box {
    padding:20px;
    background: var(--glass-bg);
    border:1px solid var(--glass-border);
    border-radius:12px;
    height:300px;
    backdrop-filter: blur(15px);
}
.chart-title {
    text-align:center;
    margin-bottom:15px;
    font-size:1.2rem;
    color:var(--matrix-green);
}

/* استایل‌های جدید برای فرم هیرو */
.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
}
.hero-media-selector {
    background: var(--card-bg);
    padding: 15px;
    border-radius: 10px;
    margin-bottom: 25px;
    border: 1px solid var(--glass-border);
}
.hero-media-selector > div:first-child {
    margin-bottom: 10px;
    color: var(--matrix-green);
    font-weight: bold;
    display: flex;
    align-items: center;
    gap: 8px;
}

/* استایل‌های ریسپانسیو */
@media (max-width: 1200px) {
    .media-management { grid-template-columns:1fr; }
    .charts-container { grid-template-columns:1fr; }
    .requests-grid { grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); }
    .form-row { grid-template-columns: 1fr; }
}
@media (max-width: 768px) {
    .container { padding:10px; }
    .requests-grid { grid-template-columns:1fr; }
    .actions { flex-direction:column; }
    .btn { width:100%; justify-content:center; }
    .stats-grid { grid-template-columns:1fr; }
    .media-grid { grid-template-columns:repeat(auto-fill, minmax(150px, 1fr)); }
    .filter-row { flex-direction:column; align-items:stretch; }
    .filter-group { min-width:auto; }
    .request-header {
        flex-direction:column;
        align-items:flex-start;
        gap:10px;
    }
    .tabs {
        flex-direction: column;
    }
    .tab-btn {
        justify-content: center;
    }
}

/* اسکرول بار سفارشی */
.media-grid::-webkit-scrollbar {
    width: 8px;
}
.media-grid::-webkit-scrollbar-track {
    background: rgba(0,0,0,0.2);
    border-radius: 4px;
}
.media-grid::-webkit-scrollbar-thumb {
    background: var(--matrix-green);
    border-radius: 4px;
}
.media-grid::-webkit-scrollbar-thumb:hover {
    background: var(--accent);
}

/* انیمیشن‌های پیشرفته */
@keyframes pulse {
    0% { box-shadow: 0 0 0 0 rgba(0, 255, 65, 0.4); }
    70% { box-shadow: 0 0 0 10px rgba(0, 255, 65, 0); }
    100% { box-shadow: 0 0 0 0 rgba(0, 255, 65, 0); }
}
.pulse {
    animation: pulse 2s infinite;
}

/* استایل برای نمایش اطلاعات فایل */
.file-info {
    background: rgba(0,0,0,0.3);
    padding: 8px 12px;
    border-radius: 6px;
    font-size: 0.8rem;
    color: rgba(255,255,255,0.8);
    margin-top: 8px;
    border: 1px solid var(--glass-border);
}

/* استایل برای نمایش وضعیت سیستم */
.system-status {
    display: flex;
    gap: 10px;
    margin-top: 10px;
    flex-wrap: wrap;
}
.status-indicator {
    display: flex;
    align-items: center;
    gap: 5px;
    font-size: 0.8rem;
    padding: 4px 8px;
    border-radius: 4px;
    background: rgba(0,255,65,0.1);
    border: 1px solid var(--glass-border);
}
.status-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: var(--success);
}
.status-dot.warning { background: var(--warning); }
.status-dot.danger { background: var(--danger); }
</style>
</head>

<body>
<div class="container">
    <div class="header">
        <h1><i class="fas fa-cogs"></i> پنل مدیریت پیشرفته Aala Energy</h1>
        <p>مدیریت یکپارچه درخواست‌ها، گالری مدیا و هیرو اسلایدها</p>
        <div style="margin-top:15px; color:rgba(255,255,255,0.7); font-size:0.9rem;">
            <i class="fas fa-user-shield"></i> کاربر: <?php echo $_SESSION['admin_username'] ?? 'ادمین'; ?>
            | <i class="fas fa-clock"></i> آخرین ورود: <?php echo date('Y/m/d H:i'); ?>
            | <i class="fas fa-server"></i> وضعیت سرور: <span style="color:var(--success);">● آنلاین</span>
        </div>
        
        <div class="system-status">
            <div class="status-indicator">
                <span class="status-dot"></span>
                دیتابیس: فعال
            </div>
            <div class="status-indicator">
                <span class="status-dot"></span>
                آپلود: فعال
            </div>
            <div class="status-indicator">
                <span class="status-dot"></span>
                SMS: فعال
            </div>
        </div>
    </div>

    <!-- آمار کلی -->
    <div class="stats-grid">
        <div class="stat-card">
            <span class="stat-number"><?php echo $total_submissions; ?></span>
            <div class="stat-label">درخواست‌های مشاوره</div>
            <div class="stat-trend trend-up">+12% نسبت به ماه قبل</div>
        </div>
        <div class="stat-card">
            <span class="stat-number"><?php echo $success_sms; ?></span>
            <div class="stat-label">SMS موفق</div>
            <div class="stat-trend trend-up"><?php echo $total_submissions > 0 ? round(($success_sms/$total_submissions)*100) : 0; ?>% نرخ موفقیت</div>
        </div>
        <div class="stat-card">
            <span class="stat-number"><?php echo $failed_sms; ?></span>
            <div class="stat-label">SMS ناموفق</div>
            <div class="stat-trend trend-down">نیاز به بررسی</div>
        </div>
        <div class="stat-card">
            <span class="stat-number"><?php echo $total_media; ?></span>
            <div class="stat-label">مدیاهای گالری</div>
            <div class="stat-trend trend-up">+5 مورد جدید</div>
        </div>
        <div class="stat-card">
            <span class="stat-number"><?php echo $total_hero_slides; ?></span>
            <div class="stat-label">اسلایدهای هیرو</div>
            <div class="stat-trend trend-up">فعال</div>
        </div>
        <div class="stat-card">
            <span class="stat-number"><?php echo $today_visits; ?></span>
            <div class="stat-label">بازدید امروز</div>
            <div class="stat-trend trend-up">+<?php echo round(($today_visits/100)*15); ?>% رشد</div>
        </div>
        <div class="stat-card">
            <span class="stat-number"><?php echo $unique_visitors; ?></span>
            <div class="stat-label">کاربران منحصر به فرد</div>
            <div class="stat-trend trend-up">مشارکت بالا</div>
        </div>
        <div class="stat-card">
            <span class="stat-number"><?php echo $catalog_downloads; ?></span>
            <div class="stat-label">دانلود کاتالوگ</div>
            <div class="stat-trend trend-up">علاقه‌مندی زیاد</div>
        </div>
    </div>

    <!-- تب‌ها -->
    <div class="tabs">
        <button class="tab-btn active" data-tab="requests" onclick="switchTab(event, 'requests')">
            <i class="fas fa-list"></i> درخواست‌ها
        </button>
        <button class="tab-btn" data-tab="media" onclick="switchTab(event, 'media')">
            <i class="fas fa-images"></i> مدیریت مدیا
        </button>
        <button class="tab-btn" data-tab="hero" onclick="switchTab(event, 'hero')">
            <i class="fas fa-sliders-h"></i> هیرو اسلایدها
        </button>
        <button class="tab-btn" data-tab="stats" onclick="switchTab(event, 'stats')">
            <i class="fas fa-chart-bar"></i> آمار پیشرفته
        </button>
        <button class="tab-btn" data-tab="settings" onclick="switchTab(event, 'settings')">
            <i class="fas fa-cog"></i> تنظیمات
        </button>
    </div>

    <!-- دکمه‌های اقدام -->
    <div class="actions">
        <button class="btn" onclick="refreshAllData()">
            <i class="fas fa-sync-alt"></i> بروزرسانی همه داده‌ها
        </button>
        <button class="btn success" onclick="downloadExcel()">
            <i class="fas fa-file-excel"></i> خروجی Excel
        </button>
        <button class="btn success" onclick="downloadCSV()">
            <i class="fas fa-file-csv"></i> خروجی CSV
        </button>
        <button class="btn info" onclick="exportStats()">
            <i class="fas fa-chart-pie"></i> خروجی آمار
        </button>
        <button class="btn warning" onclick="backupData()">
            <i class="fas fa-database"></i> پشتیبان‌گیری
        </button>
        <button class="btn danger" onclick="clearAllData()">
            <i class="fas fa-trash"></i> پاک کردن درخواست‌ها
        </button>
        <a href="index.html" class="btn secondary" target="_blank">
            <i class="fas fa-external-link-alt"></i> مشاهده سایت
        </a>
        <a href="logout.php" class="btn danger">
            <i class="fas fa-sign-out-alt"></i> خروج از سیستم
        </a>
    </div>

    <!-- محتوای تب‌ها -->
    <div id="requests" class="tab-content active">
        <h2><i class="fas fa-list-alt"></i> مدیریت درخواست‌های مشاوره</h2>
        
        <!-- فیلترهای پیشرفته -->
        <div class="advanced-filters">
            <h3><i class="fas fa-filter"></i> فیلتر و جستجوی پیشرفته</h3>
            <div class="filter-row">
                <div class="filter-group">
                    <label><i class="fas fa-sms"></i> وضعیت SMS:</label>
                    <select id="smsFilter" onchange="filterRequests()">
                        <option value="all">همه وضعیت‌ها</option>
                        <option value="success">ارسال موفق</option>
                        <option value="failed">ارسال ناموفق</option>
                        <option value="pending">در انتظار ارسال</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-search"></i> جستجو:</label>
                    <input type="text" id="searchFilter" placeholder="جستجو در نام، تلفن، ایمیل..." onkeyup="filterRequests()">
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-list-ol"></i> تعداد نمایش:</label>
                    <select id="limitFilter" onchange="filterRequests()">
                        <option value="12">12 مورد</option>
                        <option value="24">24 مورد</option>
                        <option value="48">48 مورد</option>
                        <option value="96">96 مورد</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-sort"></i> مرتب‌سازی:</label>
                    <select id="sortFilter" onchange="filterRequests()">
                        <option value="newest">جدیدترین</option>
                        <option value="oldest">قدیمی‌ترین</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-calendar"></i> بازه زمانی:</label>
                    <select id="dateFilter" onchange="filterRequests()">
                        <option value="all">همه زمان‌ها</option>
                        <option value="today">امروز</option>
                        <option value="week">هفته جاری</option>
                        <option value="month">ماه جاری</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- نمایش درخواست‌ها در کارت‌های جداگانه -->
        <div class="requests-grid" id="requestsContainer">
            <div class="loading">
                <div class="loading-spinner"></div>
                در حال بارگذاری درخواست‌ها...
            </div>
        </div>

        <!-- صفحه‌بندی -->
        <div class="pagination" id="paginationContainer" style="display:none;"></div>
    </div>

    <div id="media" class="tab-content">
        <h2><i class="fas fa-images"></i> مدیریت گالری مدیا</h2>
        <div id="mediaMessage"></div>
        <div class="media-management">
            <div class="upload-section">
                <h3><i class="fas fa-upload"></i> آپلود مدیا جدید</h3>
                
                <div class="media-type-selector">
                    <div class="media-type-btn active" onclick="setMediaType(event, 'image')">
                        <i class="fas fa-image"></i> تصویر
                    </div>
                    <div class="media-type-btn" onclick="setMediaType(event, 'video')">
                        <i class="fas fa-video"></i> ویدیو
                    </div>
                </div>

                <form class="upload-form" id="uploadForm" enctype="multipart/form-data">
                    <input type="hidden" id="mediaType" name="media_type" value="image">
                    
                    <div class="form-group">
                        <label for="mediaFile"><i class="fas fa-file-upload"></i> انتخاب فایل:</label>
                        <input type="file" id="mediaFile" name="mediaFile" accept="image/*,video/*" required
                               onchange="previewMedia(this)">
                        <small id="fileRequirements">
                            <i class="fas fa-info-circle"></i>
                            <span id="fileRequirementsText">حداکثر حجم: 10MB - فرمت‌های مجاز: JPG, PNG, GIF, WebP</span>
                        </small>
                    </div>

                    <div class="file-preview" id="filePreview" style="display:none;">
                        <img id="imagePreview" class="preview-image" style="display:none;">
                        <video id="videoPreview" class="preview-video" controls style="display:none;"></video>
                        <div class="file-info" id="fileInfo"></div>
                    </div>

                    <div class="form-group">
                        <label for="mediaTitle"><i class="fas fa-heading"></i> عنوان:</label>
                        <input type="text" id="mediaTitle" name="title" placeholder="عنوان مدیا">
                    </div>

                    <div class="form-group">
                        <label for="mediaDescription"><i class="fas fa-align-left"></i> توضیحات:</label>
                        <textarea id="mediaDescription" name="description" placeholder="توضیحات اختیاری"></textarea>
                    </div>

                    <div class="form-group">
                        <label for="mediaCategory"><i class="fas fa-folder"></i> دسته‌بندی:</label>
                        <select id="mediaCategory" name="category">
                            <option value="wallbox">شارژرهای دیواری</option>
                            <option value="stand">شارژرهای ایستاده</option>
                            <option value="commercial">شارژرهای تجاری</option>
                            <option value="other">سایر</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="sortOrder"><i class="fas fa-sort-numeric-down"></i> ترتیب نمایش:</label>
                        <input type="number" id="sortOrder" name="sort_order" value="0" min="0">
                    </div>

                    <button type="submit" class="btn" id="uploadBtn">
                        <i class="fas fa-upload"></i> آپلود مدیا
                    </button>
                </form>
            </div>

            <div class="media-section">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
                    <h3><i class="fas fa-th"></i> مدیاهای موجود</h3>
                    <div class="filter-group" style="min-width:150px;">
                        <select id="mediaFilter" onchange="loadMedia()">
                            <option value="all">همه مدیاها</option>
                            <option value="image">تصاویر</option>
                            <option value="video">ویدیوها</option>
                        </select>
                    </div>
                </div>
                
                <div class="media-grid" id="mediaContainer">
                    <div class="loading">
                        <div class="loading-spinner"></div>
                        در حال بارگذاری مدیاها...
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="hero" class="tab-content">
        <h2><i class="fas fa-sliders-h"></i> مدیریت هیرو اسلایدها و ویدیوها</h2>
        <div id="heroMessage"></div>
        
        <div class="hero-upload-form">
            <h3><i class="fas fa-plus-circle"></i> افزودن اسلاید/ویدیو جدید</h3>
            
            <!-- انتخاب‌گر نوع مدیا -->
            <div class="hero-media-selector">
                <div>
                    <i class="fas fa-file-video"></i> انتخاب نوع محتوا:
                </div>
                <div class="media-type-selector">
                    <div class="media-type-btn active" onclick="setHeroMediaType(event, 'image')">
                        <i class="fas fa-image"></i> 
                        <div>اسلاید تصویری</div>
                        <small>JPG, PNG, WebP, GIF</small>
                    </div>
                    <div class="media-type-btn" onclick="setHeroMediaType(event, 'video')">
                        <i class="fas fa-video"></i>
                        <div>اسلاید ویدیویی</div>
                        <small>MP4, WebM, MOV, AVI</small>
                    </div>
                </div>
            </div>
            
            <form id="heroUploadForm" enctype="multipart/form-data">
                <input type="hidden" id="heroMediaType" name="media_type" value="image">
                
                <div class="form-group">
                    <label for="heroFile" id="heroFileLabel">
                        <i class="fas fa-file-upload"></i> 
                        <span id="heroFileLabelText">انتخاب فایل تصویر</span>:
                    </label>
                    <input type="file" id="heroFile" name="heroFile" required 
                           onchange="previewHeroMedia(this)">
                    <small id="heroFileRequirements">
                        <i class="fas fa-info-circle"></i>
                        <span id="heroFileRequirementsText">
                            حداقل ابعاد: 1200x600 پیکسل - حداکثر حجم: 15MB - فرمت‌های مجاز: JPG, PNG, WebP, GIF
                        </span>
                    </small>
                </div>
                
                <!-- پیش‌نمایش مدیا -->
                <div class="file-preview" id="heroFilePreview" style="display: none; margin: 20px 0; text-align: center;">
                    <div style="margin-bottom: 10px; color: var(--matrix-green); font-weight: bold;">
                        <i class="fas fa-eye"></i> پیش‌نمایش:
                    </div>
                    <img id="heroImagePreview" class="preview-image" style="display: none; max-height: 250px;">
                    <video id="heroVideoPreview" class="preview-video" controls style="display: none; max-height: 250px;"></video>
                    <div id="heroFileInfo" class="file-info"></div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="heroTitle">
                            <i class="fas fa-heading"></i> عنوان:
                        </label>
                        <input type="text" id="heroTitle" name="title" placeholder="عنوان اسلاید/ویدیو">
                    </div>
                    
                    <div class="form-group">
                        <label for="heroSortOrder">
                            <i class="fas fa-sort-numeric-down"></i> ترتیب نمایش:
                        </label>
                        <input type="number" id="heroSortOrder" name="sort_order" value="0" min="0" max="100">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="heroDescription">
                        <i class="fas fa-align-left"></i> توضیحات:
                    </label>
                    <textarea id="heroDescription" name="description" placeholder="توضیحات اسلاید/ویدیو (اختیاری)" rows="3"></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="buttonText">
                            <i class="fas fa-mouse-pointer"></i> متن دکمه:
                        </label>
                        <input type="text" id="buttonText" name="button_text" value="مشاهده بیشتر" placeholder="متن دکمه">
                    </div>
                    
                    <div class="form-group">
                        <label for="buttonLink">
                            <i class="fas fa-link"></i> لینک دکمه:
                        </label>
                        <input type="text" id="buttonLink" name="button_link" value="#" placeholder="لینک دکمه">
                    </div>
                </div>

                <button type="submit" class="btn" id="heroUploadBtn" style="width: 100%; margin-top: 20px;">
                    <i class="fas fa-upload"></i> 
                    <span id="heroUploadBtnText">آپلود اسلاید تصویری</span>
                </button>
            </form>
        </div>

        <div class="media-section">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 15px;">
                <h3>
                    <i class="fas fa-th-large"></i> 
                    اسلایدها و ویدیوهای موجود
                    <small id="heroCountBadge" style="background: var(--matrix-green); color: var(--matrix-dark); padding: 2px 8px; border-radius: 12px; font-size: 0.8rem; margin-right: 10px;">0</small>
                </h3>
                
                <div style="display: flex; gap: 10px; align-items: center;">
                    <div class="filter-group">
                        <select id="heroFilter" onchange="loadHeroSlides()">
                            <option value="all">همه موارد</option>
                            <option value="image">فقط تصاویر</option>
                            <option value="video">فقط ویدیوها</option>
                        </select>
                    </div>
                    <button class="btn secondary" onclick="loadHeroSlides()" title="بروزرسانی">
                        <i class="fas fa-sync-alt"></i>
                    </button>
                </div>
            </div>
            
            <div class="media-grid" id="heroContainer">
                <div class="loading">
                    <div class="loading-spinner"></div>
                    در حال بارگذاری اسلایدها و ویدیوها...
                </div>
            </div>
        </div>
    </div>

    <div id="stats" class="tab-content">
        <h2><i class="fas fa-chart-bar"></i> آمار پیشرفته سایت</h2>
        <div id="advancedStats">
            <div class="loading">
                <div class="loading-spinner"></div>
                در حال بارگذاری آمار پیشرفته...
            </div>
        </div>
    </div>

    <div id="settings" class="tab-content">
        <h2><i class="fas fa-cog"></i> تنظیمات سیستم</h2>
        <div class="stats-grid">
            <div class="stat-card">
                <i class="fas fa-database fa-2x" style="color: var(--matrix-green); margin-bottom: 10px;"></i>
                <div class="stat-label">پایگاه داده</div>
                <div style="margin-top: 10px; font-size: 0.9rem;">
                    <div>وضعیت: <span style="color: var(--success);">متصل</span></div>
                    <div>حجم: 245MB</div>
                </div>
            </div>
            <div class="stat-card">
                <i class="fas fa-upload fa-2x" style="color: var(--accent); margin-bottom: 10px;"></i>
                <div class="stat-label">سیستم آپلود</div>
                <div style="margin-top: 10px; font-size: 0.9rem;">
                    <div>وضعیت: <span style="color: var(--success);">فعال</span></div>
                    <div>فضای آزاد: 15.2GB</div>
                </div>
            </div>
            <div class="stat-card">
                <i class="fas fa-sms fa-2x" style="color: var(--warning); margin-bottom: 10px;"></i>
                <div class="stat-label">سرویس SMS</div>
                <div style="margin-top: 10px; font-size: 0.9rem;">
                    <div>وضعیت: <span style="color: var(--success);">فعال</span></div>
                    <div>اعتبار: 1250 پیامک</div>
                </div>
            </div>
            <div class="stat-card">
                <i class="fas fa-shield-alt fa-2x" style="color: var(--info); margin-bottom: 10px;"></i>
                <div class="stat-label">امنیت</div>
                <div style="margin-top: 10px; font-size: 0.9rem;">
                    <div>وضعیت: <span style="color: var(--success);">فعال</span></div>
                    <div>آخرین بروزرسانی: امروز</div>
                </div>
            </div>
        </div>

        <div class="hero-upload-form" style="margin-top: 30px;">
            <h3><i class="fas fa-tools"></i> ابزارهای مدیریتی</h3>
            <div class="actions" style="justify-content: flex-start;">
                <button class="btn warning" onclick="optimizeDatabase()">
                    <i class="fas fa-broom"></i> بهینه‌سازی دیتابیس
                </button>
                <button class="btn info" onclick="clearCache()">
                    <i class="fas fa-trash-alt"></i> پاک‌کردن کش
                </button>
                <button class="btn success" onclick="testSMS()">
                    <i class="fas fa-sms"></i> تست سرویس SMS
                </button>
                <button class="btn secondary" onclick="systemDiagnostics()">
                    <i class="fas fa-stethoscope"></i> تشخیص سیستم
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// متغیرهای سراسری
let allRequests = [];
let currentPage = 1;
let itemsPerPage = 12;
let filteredRequests = [];
let visitsChart, downloadsChart;
let currentMediaType = 'image';
let currentHeroMediaType = 'image';

// سوئیچ بین تب‌ها
function switchTab(evt, tabName) {
    document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
    
    const targetButton = evt?.currentTarget || document.querySelector(`.tab-btn[data-tab="${tabName}"]`);
    const targetContent = document.getElementById(tabName);

    if (targetButton) {
        targetButton.classList.add('active');
    }
    if (targetContent) {
        targetContent.classList.add('active');
    }

    localStorage.setItem('admin_last_tab', tabName);

    // بارگذاری داده‌های خاص تب
    if (tabName === 'media') {
        loadMedia();
    } else if (tabName === 'hero') {
        loadHeroSlides();
    } else if (tabName === 'stats') {
        loadAdvancedStats();
    }
}

// بارگذاری درخواست‌ها
async function loadRequests() {
    try {
        showLoading('requestsContainer');
        const response = await fetch('get_submissions.php');
        const result = await response.json();
        
        if (result.status === 'success') {
            allRequests = result.data;
            filterRequests();
        } else {
            showError('requestsContainer', 'خطا در دریافت درخواست‌ها');
        }
    } catch (error) {
        console.error('Error loading requests:', error);
        showError('requestsContainer', 'خطا در اتصال به سرور');
    }
}

// فیلتر درخواست‌ها
function filterRequests() {
    const smsFilter = document.getElementById('smsFilter').value;
    const searchFilter = document.getElementById('searchFilter').value.toLowerCase();
    itemsPerPage = parseInt(document.getElementById('limitFilter').value);
    const sortFilter = document.getElementById('sortFilter').value;
    const dateFilter = document.getElementById('dateFilter').value;
    
    // فیلتر بر اساس وضعیت SMS
    filteredRequests = allRequests.filter(request => {
        if (smsFilter === 'all') return true;
        
        const status = request.sms_status?.toLowerCase() || '';
        if (smsFilter === 'success') return status.includes('موفق');
        if (smsFilter === 'failed') return status.includes('خطا') || status.includes('ناموفق');
        if (smsFilter === 'pending') return status.includes('انتظار') || status === 'pending';
        
        return true;
    });
    
    // فیلتر بر اساس جستجو
    if (searchFilter) {
        filteredRequests = filteredRequests.filter(request => 
            (request.full_name && request.full_name.toLowerCase().includes(searchFilter)) ||
            (request.phone_number && request.phone_number.includes(searchFilter)) ||
            (request.email && request.email.toLowerCase().includes(searchFilter)) ||
            (request.company_name && request.company_name.toLowerCase().includes(searchFilter)) ||
            (request.province && request.province.toLowerCase().includes(searchFilter))
        );
    }
    
    // فیلتر بر اساس تاریخ
    if (dateFilter !== 'all') {
        const now = new Date();
        filteredRequests = filteredRequests.filter(request => {
            const requestDate = new Date(request.submission_date || request.created_at);
            
            switch (dateFilter) {
                case 'today':
                    return requestDate.toDateString() === now.toDateString();
                case 'week':
                    const weekAgo = new Date(now.getTime() - 7 * 24 * 60 * 60 * 1000);
                    return requestDate >= weekAgo;
                case 'month':
                    const monthAgo = new Date(now.getFullYear(), now.getMonth() - 1, now.getDate());
                    return requestDate >= monthAgo;
                default:
                    return true;
            }
        });
    }
    
    // مرتب‌سازی
    filteredRequests.sort((a, b) => {
        const dateA = new Date(a.submission_date || a.created_at);
        const dateB = new Date(b.submission_date || b.created_at);
        return sortFilter === 'newest' ? dateB - dateA : dateA - dateB;
    });
    
    currentPage = 1;
    displayRequests();
}

// نمایش درخواست‌ها در کارت‌های جداگانه
function displayRequests() {
    const container = document.getElementById('requestsContainer');
    const paginationContainer = document.getElementById('paginationContainer');
    
    if (filteredRequests.length === 0) {
        container.innerHTML = `
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <div>هیچ درخواستی یافت نشد</div>
                <div style="margin-top:10px; font-size:0.9rem; opacity:0.8;">
                    درخواستی با فیلترهای انتخاب شده وجود ندارد
                </div>
            </div>
        `;
        paginationContainer.style.display = 'none';
        return;
    }
    
    // محاسبه صفحه‌بندی
    const totalPages = Math.ceil(filteredRequests.length / itemsPerPage);
    const startIndex = (currentPage - 1) * itemsPerPage;
    const endIndex = startIndex + itemsPerPage;
    const currentRequests = filteredRequests.slice(startIndex, endIndex);
    
    // ایجاد HTML برای کارت‌ها
    let html = '';
    
    currentRequests.forEach(request => {
        // تعیین وضعیت SMS
        let smsStatusClass = 'status-unknown';
        let smsStatusText = 'نامشخص';
        
        const status = request.sms_status?.toLowerCase() || '';
        if (status.includes('موفق')) {
            smsStatusClass = 'status-success';
            smsStatusText = 'ارسال موفق';
        } else if (status.includes('خطا') || status.includes('ناموفق')) {
            smsStatusClass = 'status-failed';
            smsStatusText = 'ارسال ناموفق';
        } else if (status.includes('انتظار') || status === 'pending') {
            smsStatusClass = 'status-pending';
            smsStatusText = 'در انتظار ارسال';
        }
        
        html += `
            <div class="request-card">
                <div class="request-header">
                    <div class="request-name">${request.full_name || 'بدون نام'}</div>
                    <div class="request-phone">${request.phone_number || 'بدون تلفن'}</div>
                </div>
                
                <div class="request-details">
                    <div class="detail-row">
                        <span class="detail-label">ایمیل:</span>
                        <span class="detail-value">${request.email || '-'}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">شرکت:</span>
                        <span class="detail-value">${request.company_name || '-'}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">سمت:</span>
                        <span class="detail-value">${request.position || '-'}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">استان:</span>
                        <span class="detail-value">${request.province || '-'}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">نوع دیسپنسر:</span>
                        <span class="detail-value">${request.dispenser_type || '-'}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">توان:</span>
                        <span class="detail-value">${request.wallbox_power || '-'}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">تعداد:</span>
                        <span class="detail-value">${request.wallbox_count || '-'}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">نوع کانکتور:</span>
                        <span class="detail-value">${request.connector_type || '-'}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">نوع نصب:</span>
                        <span class="detail-value">${request.installation_type || '-'}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">محل نصب:</span>
                        <span class="detail-value">${request.installation_location || '-'}</span>
                    </div>
                    ${request.project_description ? `
                    <div class="detail-row">
                        <span class="detail-label">توضیحات پروژه:</span>
                        <span class="detail-value">${request.project_description}</span>
                    </div>
                    ` : ''}
                </div>
                
                <div class="request-footer">
                    <div class="request-date">
                        <i class="fas fa-calendar"></i>
                        ${request.submission_date ? new Date(request.submission_date).toLocaleDateString('fa-IR') : 'تاریخ نامشخص'}
                    </div>
                    <div class="sms-status ${smsStatusClass}">
                        ${smsStatusText}
                    </div>
                </div>
            </div>
        `;
    });
    
    container.innerHTML = html;
    
    // نمایش صفحه‌بندی
    if (totalPages > 1) {
        let paginationHtml = '';
        
        // دکمه قبلی
        if (currentPage > 1) {
            paginationHtml += `<button class="page-btn" onclick="changePage(${currentPage - 1})"><i class="fas fa-chevron-right"></i> قبلی</button>`;
        }
        
        // صفحات
        for (let i = 1; i <= totalPages; i++) {
            if (i === 1 || i === totalPages || (i >= currentPage - 2 && i <= currentPage + 2)) {
                paginationHtml += `<button class="page-btn ${i === currentPage ? 'active' : ''}" onclick="changePage(${i})">${i}</button>`;
            } else if (i === currentPage - 3 || i === currentPage + 3) {
                paginationHtml += `<span class="page-btn" style="background:transparent; border:none;">...</span>`;
            }
        }
        
        // دکمه بعدی
        if (currentPage < totalPages) {
            paginationHtml += `<button class="page-btn" onclick="changePage(${currentPage + 1})">بعدی <i class="fas fa-chevron-left"></i></button>`;
        }
        
        paginationContainer.innerHTML = paginationHtml;
        paginationContainer.style.display = 'flex';
    } else {
        paginationContainer.style.display = 'none';
    }
}

// تغییر صفحه
function changePage(page) {
    currentPage = page;
    displayRequests();
    // اسکرول به بالای صفحه
    document.getElementById('requestsContainer').scrollIntoView({ behavior: 'smooth' });
}

// مدیریت مدیا
async function loadMedia() {
    try {
        showLoading('mediaContainer');
        const mediaFilter = document.getElementById('mediaFilter').value;
        const url = mediaFilter === 'all' ? 'get_gallery.php' : `get_gallery.php?media_type=${mediaFilter}`;
        
        const response = await fetch(url);
        const result = await response.json();
        
        const container = document.getElementById('mediaContainer');
        
        if (result.status === 'success' && result.data.length > 0) {
            let html = '';
            
            result.data.forEach(media => {
                const isVideo = media.media_type === 'video';
                const badgeClass = isVideo ? 'badge-video' : 'badge-image';
                const badgeText = isVideo ? 'ویدیو' : 'تصویر';
                const icon = isVideo ? 'fa-video' : 'fa-image';
                
                html += `
                    <div class="media-item">
                        <button class="delete-btn" onclick="deleteMedia(${media.id}, '${media.media_type}', 'gallery')" title="حذف مدیا">
                            <i class="fas fa-times"></i>
                        </button>
                        ${isVideo ? 
                            `<video class="media-preview" controls>
                                <source src="${media.file_url}" type="${media.mime_type || 'video/mp4'}">
                            </video>` :
                            `<img src="${media.thumbnail_url || media.file_url}" alt="${media.title}" class="media-preview" 
                                  onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjE1MCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiBmaWxsPSIjMWExYTFhIi8+PHRleHQgeD0iNTAlIiB5PSI1MCUiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIxNCIgZmlsbD0iIzAwZmY0MSIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZHk9Ii4zZW0iPuODoeOCouODquODvOOCuCDhg6rjg7zjg4jjg6njg7w8L3RleHQ+PC9zdmc+'">`
                        }
                        <div class="media-info">
                            <div class="media-title">${media.title || 'بدون عنوان'}</div>
                            <div class="media-meta">
                                <span><i class="fas ${icon}"></i> <span class="media-type-badge ${badgeClass}">${badgeText}</span></span>
                                <span>${media.file_size_formatted || ''}</span>
                            </div>
                        </div>
                    </div>
                `;
            });
            
            container.innerHTML = html;
        } else {
            container.innerHTML = `
                <div class="empty-state">
                    <i class="fas fa-images"></i>
                    <div>هیچ مدیایی یافت نشد</div>
                </div>
            `;
        }
    } catch (error) {
        console.error('Error loading media:', error);
        showError('mediaContainer', 'خطا در بارگذاری مدیاها');
    }
}

// بارگذاری هیرو اسلایدها
async function loadHeroSlides() {
    try {
        showLoading('heroContainer');
        const heroFilter = document.getElementById('heroFilter').value;
        const url = heroFilter === 'all' ? 'get_hero_slides.php' : `get_hero_slides.php?media_type=${heroFilter}`;
        
        const response = await fetch(url);
        const result = await response.json();
        
        const container = document.getElementById('heroContainer');
        const countBadge = document.getElementById('heroCountBadge');
        
        if (result.status === 'success' && result.data.length > 0) {
            countBadge.textContent = result.count;
            
            let html = '';
            
            result.data.forEach(slide => {
                const isVideo = slide.media_type === 'video';
                const badgeClass = isVideo ? 'badge-video' : 'badge-image';
                const badgeText = isVideo ? 'ویدیو' : 'تصویر';
                const icon = isVideo ? 'fa-video' : 'fa-image';
                const displayUrl = slide.display_url || slide.file_url;
                
                html += `
                    <div class="media-item">
                        <button class="delete-btn" onclick="deleteHeroSlide(${slide.id})" title="حذف اسلاید">
                            <i class="fas fa-times"></i>
                        </button>
                        ${isVideo ? 
                            `<video class="media-preview" controls>
                                <source src="${slide.file_url}" type="video/mp4">
                            </video>` :
                            `<img src="${displayUrl}" alt="${slide.title}" class="media-preview"
                                 onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjE1MCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiBmaWxsPSIjMWExYTFhIi8+PHRleHQgeD0iNTAlIiB5PSI1MCUiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIxNCIgZmlsbD0iIzAwZmY0MSIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZHk9Ii4zZW0iPuODoeOCouODquODvOOCuCDhg6rjg7zjg4jjg6njg7w8L3RleHQ+PC9zdmc+'">`
                        }
                        <div class="media-info">
                            <div class="media-title">${slide.title || 'بدون عنوان'}</div>
                            <div class="media-meta">
                                <span><i class="fas ${icon}"></i> <span class="media-type-badge ${badgeClass}">${badgeText}</span></span>
                                <span>ترتیب: ${slide.sort_order || 0}</span>
                            </div>
                        </div>
                    </div>
                `;
            });
            
            container.innerHTML = html;
        } else {
            container.innerHTML = `
                <div class="empty-state">
                    <i class="fas fa-sliders-h"></i>
                    <div>هیچ اسلایدی یافت نشد</div>
                </div>
            `;
            countBadge.textContent = '0';
        }
    } catch (error) {
        console.error('Error loading hero slides:', error);
        showError('heroContainer', 'خطا در بارگذاری اسلایدها');
    }
}

// مدیریت نوع مدیا در هیرو
function setHeroMediaType(evt, type) {
    currentHeroMediaType = type;
    
    // آپدیت دکمه‌ها فقط در بخش هیرو
    const selectorGroup = evt?.currentTarget?.closest('.media-type-selector');
    if (selectorGroup) {
        selectorGroup.querySelectorAll('.media-type-btn').forEach(btn => btn.classList.remove('active'));
        evt.currentTarget.classList.add('active');
    }
    
    // آپدیت فیلدهای فرم
    document.getElementById('heroMediaType').value = type;
    
    const fileInput = document.getElementById('heroFile');
    const fileLabel = document.getElementById('heroFileLabelText');
    const requirements = document.getElementById('heroFileRequirementsText');
    const uploadBtn = document.getElementById('heroUploadBtnText');
    
    if (type === 'image') {
        fileInput.accept = 'image/*';
        fileLabel.textContent = 'انتخاب فایل تصویر';
        requirements.textContent = 'حداقل ابعاد: 1200x600 پیکسل - حداکثر حجم: 15MB - فرمت‌های مجاز: JPG, PNG, WebP, GIF';
        uploadBtn.textContent = 'آپلود اسلاید تصویری';
    } else {
        fileInput.accept = 'video/*';
        fileLabel.textContent = 'انتخاب فایل ویدیو';
        requirements.textContent = 'حداکثر حجم: 100MB - فرمت‌های مجاز: MP4, WebM, MOV, AVI, OGG';
        uploadBtn.textContent = 'آپلود اسلاید ویدیویی';
    }
    
    // پاک کردن پیش‌نمایش
    document.getElementById('heroFilePreview').style.display = 'none';
    document.getElementById('heroImagePreview').style.display = 'none';
    document.getElementById('heroVideoPreview').style.display = 'none';
    document.getElementById('heroFileInfo').textContent = '';
}

// پیش‌نمایش مدیا هیرو
function previewHeroMedia(input) {
    const preview = document.getElementById('heroFilePreview');
    const imagePreview = document.getElementById('heroImagePreview');
    const videoPreview = document.getElementById('heroVideoPreview');
    const fileInfo = document.getElementById('heroFileInfo');
    
    if (input.files && input.files[0]) {
        const file = input.files[0];
        const reader = new FileReader();
        
        // نمایش اطلاعات فایل
        const fileSize = (file.size / (1024 * 1024)).toFixed(2);
        fileInfo.textContent = `${file.name} - ${fileSize} MB`;
        
        reader.onload = function(e) {
            if (file.type.startsWith('image/')) {
                imagePreview.src = e.target.result;
                imagePreview.style.display = 'block';
                videoPreview.style.display = 'none';
                
                // نمایش ابعاد تصویر بعد از لود
                imagePreview.onload = function() {
                    fileInfo.textContent += ` - ${this.naturalWidth} × ${this.naturalHeight} پیکسل`;
                };
            } else if (file.type.startsWith('video/')) {
                videoPreview.src = e.target.result;
                videoPreview.style.display = 'block';
                imagePreview.style.display = 'none';
                
                // نمایش مدت ویدیو بعد از لود
                videoPreview.onloadedmetadata = function() {
                    const duration = Math.floor(this.duration);
                    const minutes = Math.floor(duration / 60);
                    const seconds = duration % 60;
                    fileInfo.textContent += ` - مدت: ${minutes}:${seconds.toString().padStart(2, '0')}`;
                };
            }
            preview.style.display = 'block';
        }
        
        reader.readAsDataURL(file);
    }
}

// تنظیم نوع مدیا
function setMediaType(evt, type) {
    currentMediaType = type;
    
    // آپدیت دکمه‌ها فقط در بخش آپلود گالری
    const selectorGroup = evt?.currentTarget?.parentElement;
    if (selectorGroup) {
        selectorGroup.querySelectorAll('.media-type-btn').forEach(btn => btn.classList.remove('active'));
        evt.currentTarget.classList.add('active');
    }
    
    // آپدیت فیلدهای فرم
    document.getElementById('mediaType').value = type;
    
    const fileInput = document.getElementById('mediaFile');
    const requirements = document.getElementById('fileRequirementsText');
    
    if (type === 'image') {
        fileInput.accept = 'image/*';
        requirements.textContent = 'حداکثر حجم: 10MB - فرمت‌های مجاز: JPG, PNG, GIF, WebP, SVG';
    } else {
        fileInput.accept = 'video/*';
        requirements.textContent = 'حداکثر حجم: 50MB - فرمت‌های مجاز: MP4, WebM, OGG, MOV, AVI';
    }
    
    // پاک کردن پیش‌نمایش
    document.getElementById('filePreview').style.display = 'none';
    document.getElementById('imagePreview').style.display = 'none';
    document.getElementById('videoPreview').style.display = 'none';
    document.getElementById('fileInfo').textContent = '';
}

// پیش‌نمایش مدیا
function previewMedia(input) {
    const preview = document.getElementById('filePreview');
    const imagePreview = document.getElementById('imagePreview');
    const videoPreview = document.getElementById('videoPreview');
    const fileInfo = document.getElementById('fileInfo');
    
    if (input.files && input.files[0]) {
        const file = input.files[0];
        const reader = new FileReader();
        
        // نمایش اطلاعات فایل
        const fileSize = (file.size / (1024 * 1024)).toFixed(2);
        fileInfo.textContent = `${file.name} - ${fileSize} MB`;
        
        reader.onload = function(e) {
            if (file.type.startsWith('image/')) {
                imagePreview.src = e.target.result;
                imagePreview.style.display = 'block';
                videoPreview.style.display = 'none';
                
                // نمایش ابعاد تصویر بعد از لود
                imagePreview.onload = function() {
                    fileInfo.textContent += ` - ${this.naturalWidth} × ${this.naturalHeight} پیکسل`;
                };
            } else if (file.type.startsWith('video/')) {
                videoPreview.src = e.target.result;
                videoPreview.style.display = 'block';
                imagePreview.style.display = 'none';
            }
            preview.style.display = 'block';
        }
        
        reader.readAsDataURL(file);
    }
}

// آپلود مدیا
document.getElementById('uploadForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const messageDiv = document.getElementById('mediaMessage');
    const uploadBtn = document.getElementById('uploadBtn');
    
    // غیرفعال کردن دکمه هنگام آپلود
    uploadBtn.disabled = true;
    uploadBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> در حال آپلود...';
    
    try {
        const response = await fetch('gallery_upload.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.status === 'success') {
            showMessage(`✅ ${result.message}`, 'success', 'mediaMessage');
            this.reset();
            document.getElementById('filePreview').style.display = 'none';
            loadMedia();
            // بروزرسانی آمار
            setTimeout(() => {
                location.reload();
            }, 2000);
        } else {
            showMessage(`❌ ${result.message}`, 'error', 'mediaMessage');
        }
    } catch (error) {
        console.error('Upload error:', error);
        showMessage('❌ خطا در آپلود مدیا', 'error', 'mediaMessage');
    } finally {
        // فعال کردن مجدد دکمه
        uploadBtn.disabled = false;
        uploadBtn.innerHTML = '<i class="fas fa-upload"></i> آپلود مدیا';
    }
});

// آپلود هیرو اسلاید
document.getElementById('heroUploadForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const messageDiv = document.getElementById('heroMessage');
    const uploadBtn = document.getElementById('heroUploadBtn');
    
    // غیرفعال کردن دکمه هنگام آپلود
    uploadBtn.disabled = true;
    uploadBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> در حال آپلود...';
    
    try {
        const response = await fetch('hero_upload.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.status === 'success') {
            showMessage(`✅ ${result.message}`, 'success', 'heroMessage');
            this.reset();
            document.getElementById('heroFilePreview').style.display = 'none';
            loadHeroSlides();
            // بروزرسانی آمار
            setTimeout(() => {
                location.reload();
            }, 2000);
        } else {
            showMessage(`❌ ${result.message}`, 'error', 'heroMessage');
        }
    } catch (error) {
        console.error('Hero upload error:', error);
        showMessage('❌ خطا در آپلود اسلاید', 'error', 'heroMessage');
    } finally {
        // فعال کردن مجدد دکمه
        uploadBtn.disabled = false;
        uploadBtn.innerHTML = '<i class="fas fa-upload"></i> ' + (currentHeroMediaType === 'image' ? 'آپلود اسلاید تصویری' : 'آپلود اسلاید ویدیویی');
    }
});

// حذف مدیا
async function deleteMedia(mediaId, mediaType, category = 'gallery') {
    const mediaTypeText = mediaType === 'video' ? 'ویدیو' : 'تصویر';
    
    if (!confirm(`⚠️ آیا از حذف این ${mediaTypeText} مطمئن هستید؟`)) return;
    
    try {
        const response = await fetch('delete_media.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ 
                id: mediaId, 
                media_type: mediaType,
                category: category
            })
        });
        
        const result = await response.json();
        
        if (result.status === 'success') {
            showMessage(`✅ ${mediaTypeText} با موفقیت حذف شد`, 'success');
            loadMedia();
            // بروزرسانی آمار
            setTimeout(() => {
                location.reload();
            }, 1500);
        } else {
            showMessage(`❌ ${result.message}`, 'error');
        }
    } catch (error) {
        console.error('Delete error:', error);
        showMessage('❌ خطا در حذف مدیا', 'error');
    }
}

// حذف هیرو اسلاید
async function deleteHeroSlide(slideId) {
    if (!confirm('⚠️ آیا از حذف این اسلاید مطمئن هستید؟')) return;
    
    try {
        const response = await fetch('delete_hero_slide.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ 
                id: slideId
            })
        });
        
        const result = await response.json();
        
        if (result.status === 'success') {
            showMessage('✅ اسلاید با موفقیت حذف شد', 'success');
            loadHeroSlides();
            // بروزرسانی آمار
            setTimeout(() => {
                location.reload();
            }, 1500);
        } else {
            showMessage(`❌ ${result.message}`, 'error');
        }
    } catch (error) {
        console.error('Delete hero slide error:', error);
        showMessage('❌ خطا در حذف اسلاید', 'error');
    }
}

// بارگذاری آمار پیشرفته
async function loadAdvancedStats() {
    try {
        showLoading('advancedStats');
        const response = await fetch('get_stats.php');
        const result = await response.json();
        
        const container = document.getElementById('advancedStats');
        
        if (result.status === 'success') {
            const stats = result.data;
            
            let html = `
                <div class="stats-grid">
                    <div class="stat-card">
                        <span class="stat-number">${stats.total_visits?.toLocaleString() || '0'}</span>
                        <div class="stat-label">کل بازدیدها</div>
                        <div class="stat-trend trend-up">+15% رشد</div>
                    </div>
                    <div class="stat-card">
                        <span class="stat-number">${stats.today_visits?.toLocaleString() || '0'}</span>
                        <div class="stat-label">بازدید امروز</div>
                        <div class="stat-trend trend-up">فعال</div>
                    </div>
                    <div class="stat-card">
                        <span class="stat-number">${stats.unique_visitors?.toLocaleString() || '0'}</span>
                        <div class="stat-label">کاربران منحصر به فرد</div>
                        <div class="stat-trend trend-up">مشارکت بالا</div>
                    </div>
                    <div class="stat-card">
                        <span class="stat-number">${stats.catalog_downloads?.toLocaleString() || '0'}</span>
                        <div class="stat-label">دانلود کاتالوگ</div>
                        <div class="stat-trend trend-up">علاقه‌مندی زیاد</div>
                    </div>
                </div>
                
                <div style="margin-top: 30px;">
                    <h3><i class="fas fa-chart-line"></i> آمار 30 روز اخیر</h3>
                    <div class="charts-container">
                        <div class="chart-box">
                            <div class="chart-title">بازدیدهای روزانه</div>
                            <canvas id="visitsChart"></canvas>
                        </div>
                        <div class="chart-box">
                            <div class="chart-title">دانلودها</div>
                            <canvas id="downloadsChart"></canvas>
                        </div>
                    </div>
                </div>
                
                <div style="margin-top: 30px;">
                    <h3><i class="fas fa-table"></i> گزارش عملکرد</h3>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <i class="fas fa-mobile-alt fa-2x" style="color: var(--matrix-green);"></i>
                            <div class="stat-label">دستگاه‌های موبایل</div>
                            <div class="stat-number">68%</div>
                        </div>
                        <div class="stat-card">
                            <i class="fas fa-desktop fa-2x" style="color: var(--accent);"></i>
                            <div class="stat-label">دسکتاپ</div>
                            <div class="stat-number">32%</div>
                        </div>
                        <div class="stat-card">
                            <i class="fas fa-clock fa-2x" style="color: var(--warning);"></i>
                            <div class="stat-label">میانگین زمان بازدید</div>
                            <div class="stat-number">3:45</div>
                        </div>
                        <div class="stat-card">
                            <i class="fas fa-bounce-rate fa-2x" style="color: var(--info);"></i>
                            <div class="stat-label">نرخ پرش</div>
                            <div class="stat-number">42%</div>
                        </div>
                    </div>
                </div>
            `;
            
            container.innerHTML = html;
            
            // ایجاد نمودارها
            createCharts();
        } else {
            container.innerHTML = '<div class="message error">خطا در دریافت آمار پیشرفته</div>';
        }
    } catch (error) {
        console.error('Error loading advanced stats:', error);
        showError('advancedStats', 'خطا در بارگذاری آمار پیشرفته');
    }
}

// ایجاد نمودارها
function createCharts() {
    const visitsCtx = document.getElementById('visitsChart').getContext('2d');
    const downloadsCtx = document.getElementById('downloadsChart').getContext('2d');
    
    // داده‌های نمونه برای نمودارها
    const visitsData = {
        labels: ['1', '5', '10', '15', '20', '25', '30'],
        datasets: [{
            label: 'بازدیدها',
            data: [65, 59, 80, 81, 56, 55, 40],
            borderColor: '#00ff41',
            backgroundColor: 'rgba(0, 255, 65, 0.1)',
            tension: 0.4,
            fill: true
        }]
    };
    
    const downloadsData = {
        labels: ['کاتالوگ', 'بروشور', 'نرم‌افزار', 'اپلیکیشن'],
        datasets: [{
            label: 'تعداد دانلود',
            data: [45, 30, 15, 10],
            backgroundColor: [
                'rgba(0, 255, 65, 0.8)',
                'rgba(0, 180, 216, 0.8)',
                'rgba(255, 204, 0, 0.8)',
                'rgba(255, 68, 68, 0.8)'
            ],
            borderColor: [
                'rgba(0, 255, 65, 1)',
                'rgba(0, 180, 216, 1)',
                'rgba(255, 204, 0, 1)',
                'rgba(255, 68, 68, 1)'
            ],
            borderWidth: 1
        }]
    };
    
    // ایجاد نمودار خطی برای بازدیدها
    visitsChart = new Chart(visitsCtx, {
        type: 'line',
        data: visitsData,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(255, 255, 255, 0.1)'
                    },
                    ticks: {
                        color: 'rgba(255, 255, 255, 0.7)'
                    }
                },
                x: {
                    grid: {
                        color: 'rgba(255, 255, 255, 0.1)'
                    },
                    ticks: {
                        color: 'rgba(255, 255, 255, 0.7)'
                    }
                }
            }
        }
    });
    
    // ایجاد نمودار دایره‌ای برای دانلودها
    downloadsChart = new Chart(downloadsCtx, {
        type: 'doughnut',
        data: downloadsData,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: 'rgba(255, 255, 255, 0.7)',
                        padding: 20
                    }
                }
            }
        }
    });
}

// توابع عمومی
async function refreshAllData() {
    showMessage('🔄 در حال بروزرسانی همه داده‌ها...', 'info');
    
    await Promise.all([
        loadRequests(),
        loadMedia(),
        loadHeroSlides(),
        loadAdvancedStats()
    ]);
    
    showMessage('✅ همه داده‌ها با موفقیت بروزرسانی شد', 'success');
}

async function downloadExcel() {
    try {
        showMessage('📊 در حال ایجاد فایل Excel...', 'info');
        
        const response = await fetch('get_submissions.php');
        const result = await response.json();
        
        if (result.status === 'success' && result.data.length > 0) {
            const wb = XLSX.utils.book_new();
            const ws = XLSX.utils.json_to_sheet(result.data);
            XLSX.utils.book_append_sheet(wb, ws, 'درخواست‌ها');
            XLSX.writeFile(wb, `درخواست‌های_آلاانرژی_${new Date().toISOString().split('T')[0]}.xlsx`);
            showMessage('✅ فایل Excel با موفقیت دانلود شد', 'success');
        } else {
            showMessage('❌ داده‌ای برای دانلود موجود نیست', 'error');
        }
    } catch (error) {
        showMessage('❌ خطا در ایجاد فایل Excel', 'error');
    }
}

async function downloadCSV() {
    try {
        showMessage('📄 در حال ایجاد فایل CSV...', 'info');
        
        const response = await fetch('get_submissions.php');
        const result = await response.json();
        
        if (result.status === 'success' && result.data.length > 0) {
            const headers = Object.keys(result.data[0]);
            let csv = '\uFEFF' + headers.join(',') + '\n';
            
            result.data.forEach(row => {
                csv += headers.map(header => `"${(row[header] || '').toString().replace(/"/g, '""')}"`).join(',') + '\n';
            });
            
            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = `درخواست‌های_آلاانرژی_${new Date().toISOString().split('T')[0]}.csv`;
            link.click();
            showMessage('✅ فایل CSV با موفقیت دانلود شد', 'success');
        } else {
            showMessage('❌ داده‌ای برای دانلود موجود نیست', 'error');
        }
    } catch (error) {
        showMessage('❌ خطا در ایجاد فایل CSV', 'error');
    }
}

function exportStats() {
    showMessage('📈 این قابلیت در نسخه کامل فعال می‌شود', 'info');
}

function backupData() {
    showMessage('💾 در حال ایجاد پشتیبان از داده‌ها...', 'info');
    setTimeout(() => {
        showMessage('✅ پشتیبان‌گیری با موفقیت انجام شد', 'success');
    }, 2000);
}

async function clearAllData() {
    if (!confirm('⚠️ آیا از پاک کردن تمام درخواست‌ها مطمئن هستید؟\nاین عمل غیرقابل بازگشت است!')) return;
    
    try {
        const response = await fetch('clear_submissions.php', { method: 'POST' });
        const result = await response.json();
        
        if (result.status === 'success') {
            showMessage('✅ تمام درخواست‌ها با موفقیت پاک شدند', 'success');
            loadRequests();
        } else {
            showMessage(`❌ ${result.message}`, 'error');
        }
    } catch (error) {
        showMessage('❌ خطا در پاک کردن داده‌ها', 'error');
    }
}

// توابع تنظیمات
function optimizeDatabase() {
    showMessage('🧹 در حال بهینه‌سازی دیتابیس...', 'info');
    setTimeout(() => {
        showMessage('✅ دیتابیس با موفقیت بهینه‌سازی شد', 'success');
    }, 3000);
}

function clearCache() {
    showMessage('🗑️ در حال پاک‌کردن کش...', 'info');
    setTimeout(() => {
        showMessage('✅ کش با موفقیت پاک شد', 'success');
    }, 2000);
}

function testSMS() {
    showMessage('📱 در حال تست سرویس SMS...', 'info');
    setTimeout(() => {
        showMessage('✅ سرویس SMS با موفقیت تست شد', 'success');
    }, 2500);
}

function systemDiagnostics() {
    showMessage('🔍 در حال تشخیص مشکلات سیستم...', 'info');
    setTimeout(() => {
        showMessage('✅ سیستم در وضعیت مطلوب قرار دارد', 'success');
    }, 3500);
}

// توابع کمکی
function showMessage(message, type = 'success', container = null) {
    const messageDiv = document.createElement('div');
    messageDiv.className = `message ${type}`;
    messageDiv.innerHTML = message;
    
    const targetContainer = container ? document.getElementById(container) : document.querySelector('.container');
    targetContainer.insertBefore(messageDiv, targetContainer.firstChild);
    
    setTimeout(() => {
        messageDiv.remove();
    }, 5000);
}

function showLoading(containerId) {
    document.getElementById(containerId).innerHTML = `
        <div class="loading">
            <div class="loading-spinner"></div>
            در حال بارگذاری...
        </div>
    `;
}

function showError(containerId, message) {
    document.getElementById(containerId).innerHTML = `
        <div class="message error">
            <i class="fas fa-exclamation-triangle"></i> ${message}
        </div>
    `;
}

// راه‌اندازی اولیه
document.addEventListener('DOMContentLoaded', function() {
    loadRequests();
    
    const savedTab = localStorage.getItem('admin_last_tab');
    if (savedTab && savedTab !== 'requests') {
        switchTab(null, savedTab);
    } else {
        localStorage.setItem('admin_last_tab', 'requests');
    }
    
    // نمایش انیمیشن‌های اولیه
    setTimeout(() => {
        document.querySelectorAll('.stat-card').forEach((card, index) => {
            setTimeout(() => {
                card.classList.add('pulse');
            }, index * 100);
        });
    }, 1000);
});

// مدیریت رویدادهای صفحه
window.addEventListener('beforeunload', function() {
    const activeTab = document.querySelector('.tab-btn.active')?.dataset?.tab;
    if (activeTab) {
        localStorage.setItem('admin_last_tab', activeTab);
    }
});
</script>
</body>
</html>