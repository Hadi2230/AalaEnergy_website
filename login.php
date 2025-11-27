<?php
// login.php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    // اطلاعات ورود مدیر (در نسخه واقعی از دیتابیس استفاده کنید)
    $valid_credentials = [
        'admin' => password_hash('admin123', PASSWORD_DEFAULT),
        'manager' => password_hash('manager456', PASSWORD_DEFAULT)
    ];
    
    if (isset($valid_credentials[$username]) && password_verify($password, $valid_credentials[$username])) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username'] = $username;
        $_SESSION['login_time'] = time();
        
        echo json_encode(['status' => 'success', 'message' => 'ورود موفق']);
        exit;
    } else {
        echo json_encode(['status' => 'error', 'message' => 'نام کاربری یا رمز عبور اشتباه است']);
        exit;
    }
}

// اگر درخواست GET باشد، صفحه لاگین را نمایش بده
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ورود به پنل مدیریت | Aala Energy</title>
<link rel="icon" href="AiD-22.png" type="image/png">
<style>
:root {
    --matrix-green: #00ff41;
    --matrix-dark: #0a0a0a;
    --matrix-black: #000;
    --accent: #00b4d8;
    --light: #fff;
}
body {
    margin:0;
    padding:0;
    font-family:'Courier New', monospace;
    background: var(--matrix-black);
    color: var(--matrix-green);
    display:flex;
    justify-content:center;
    align-items:center;
    height:100vh;
    overflow:hidden;
}
#matrixCanvas {
    position:absolute;
    top:0; left:0;
    width:100%; height:100%;
    z-index:0;
}
.login-container {
    position:relative;
    z-index:1;
    background: rgba(0,255,65,0.05);
    padding:40px;
    border:2px solid var(--matrix-green);
    border-radius:15px;
    width:100%;
    max-width:400px;
    text-align:center;
    box-shadow: 0 0 20px rgba(0,255,65,0.5);
    backdrop-filter: blur(5px);
}
.logo-container {
    width:100px;
    height:100px;
    margin:0 auto 20px;
    border:2px solid var(--matrix-green);
    border-radius:50%;
    display:flex;
    align-items:center;
    justify-content:center;
    background: rgba(0,0,0,0.3);
    animation: pulseLogo 3s ease-in-out infinite;
}
@keyframes pulseLogo {
    0%,100% { box-shadow: 0 0 20px rgba(0,255,65,0.4); transform: scale(1); }
    50% { box-shadow: 0 0 40px rgba(0,255,65,0.8); transform: scale(1.05); }
}
.logo-container img {
    max-width:70%;
    max-height:70%;
}
h2 {
    margin-bottom:20px;
    text-shadow:0 0 10px var(--matrix-green);
}
input[type=text], input[type=password] {
    width:100%;
    padding:12px;
    margin-bottom:15px;
    border:1px solid var(--matrix-green);
    border-radius:8px;
    background:#000;
    color: var(--matrix-green);
    font-family:inherit;
    transition: all 0.3s ease;
}
input:focus {
    outline:none;
    border-color:var(--accent);
    box-shadow:0 0 10px rgba(0,255,65,0.5);
}
button {
    width:100%;
    padding:12px;
    border:none;
    border-radius:8px;
    background: linear-gradient(135deg,var(--matrix-green),var(--accent));
    color:#000;
    font-weight:bold;
    cursor:pointer;
    transition: all 0.3s ease;
    font-family:inherit;
    font-size:1rem;
}
button:hover {
    transform:translateY(-2px);
    box-shadow:0 5px 15px rgba(0,255,65,0.3);
}
.error {
    color:#ff4444;
    margin-bottom:15px;
    padding:10px;
    background:rgba(255,0,0,0.1);
    border:1px solid #ff4444;
    border-radius:6px;
}
.info {
    margin-top:20px;
    font-size:0.9rem;
    color:rgba(0,255,65,0.7);
}
</style>
</head>
<body>
<canvas id="matrixCanvas"></canvas>

<div class="login-container">
    <div class="logo-container">
        <img src="AiD-22.png" alt="Aala Energy Logo">
    </div>
    <h2>ورود به پنل مدیریت</h2>
    <div id="errorMsg" class="error" style="display:none;"></div>
    <form id="loginForm">
        <input type="text" name="username" placeholder="نام کاربری" required autocomplete="username">
        <input type="password" name="password" placeholder="رمز عبور" required autocomplete="current-password">
        <button type="submit">ورود به سیستم</button>
    </form>
   
</div>

<script>
// افکت ماتریکس
const canvas = document.getElementById('matrixCanvas');
const ctx = canvas.getContext('2d');
canvas.width = window.innerWidth;
canvas.height = window.innerHeight;

const letters = "ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_+-=[]{};:<>?/\\|";
const fontSize = 16;
const columns = canvas.width / fontSize;
const drops = [];
for(let x=0;x<columns;x++) drops[x] = Math.random()*canvas.height;

function draw(){
    ctx.fillStyle = "rgba(0,0,0,0.05)";
    ctx.fillRect(0,0,canvas.width,canvas.height);
    ctx.fillStyle = "#00ff41";
    ctx.font = fontSize+"px monospace";
    for(let i=0;i<drops.length;i++){
        const text = letters.charAt(Math.floor(Math.random()*letters.length));
        ctx.fillText(text,i*fontSize,drops[i]*fontSize);
        if(drops[i]*fontSize > canvas.height && Math.random() > 0.975) drops[i]=0;
        drops[i]++;
    }
}
setInterval(draw,50);

window.addEventListener('resize',()=>{
    canvas.width = window.innerWidth;
    canvas.height = window.innerHeight;
});

// مدیریت فرم لاگین
document.getElementById('loginForm').addEventListener('submit', async function(e){
    e.preventDefault();
    
    const formData = new FormData(this);
    const errorMsg = document.getElementById('errorMsg');
    const submitBtn = this.querySelector('button');
    const originalText = submitBtn.textContent;
    
    // نمایش حالت لودینگ
    submitBtn.textContent = 'در حال ورود...';
    submitBtn.disabled = true;
    errorMsg.style.display = 'none';
    
    try {
        const response = await fetch('login.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if(data.status === 'success'){
            window.location.href = 'admin.php';
        } else {
            errorMsg.textContent = data.message;
            errorMsg.style.display = 'block';
        }
    } catch (error) {
        errorMsg.textContent = 'خطا در ارتباط با سرور';
        errorMsg.style.display = 'block';
    } finally {
        submitBtn.textContent = originalText;
        submitBtn.disabled = false;
    }
});

// فوکوس روی فیلد کاربری
document.addEventListener('DOMContentLoaded', function() {
    document.querySelector('input[name="username"]').focus();
});
</script>
</body>
</html>