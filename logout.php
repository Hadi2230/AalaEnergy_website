<?php
// logout.php
session_start();

// پاک کردن همه متغیرهای سشن
$_SESSION = array();

// اگر می‌خواهید سشن کاملاً از بین برود، کوکی سشن را نیز پاک کنید
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// نابودی سشن
session_destroy();

// هدایت به صفحه لاگین
header('Location: login.php');
exit;
?>