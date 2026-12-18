<?php
session_start();
$error = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login - AttendEase</title>

<style>
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body{
    font-family: Arial, sans-serif;
    background: url('images/bg.jpg') no-repeat center center fixed;
    background-size: cover;
    min-height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
    position:relative;
}

/* 🔥 BLUR + OVERLAY */
body::before{
    content:"";
    position:absolute;
    top:0;
    left:0;
    width:100%;
    height:100%;
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    background: rgba(0,0,0,0.35);
    z-index:1;
}

/* LOGIN CARD */
.login-box{
    width:420px;
    max-width:92%;
    padding:32px 28px;
    border-radius:20px;

    /* glass effect */
    background: rgba(255,255,255,0.92);
    backdrop-filter: blur(12px);

    box-shadow:0 20px 50px rgba(0,0,0,0.35);
    text-align:center;
    position:relative;
    z-index:2;

    animation:fadeUp .6s ease;
}

@keyframes fadeUp{
    from{opacity:0; transform:translateY(20px);}
    to{opacity:1; transform:translateY(0);}
}

/* LOGO */
.logo{
    width:70px;
    height:70px;
    margin:0 auto 12px;
    border-radius:50%;
    background: linear-gradient(135deg,#0d6efd,#38bdf8);
    color:#fff;
    display:flex;
    justify-content:center;
    align-items:center;
    font-size:28px;
    font-weight:bold;
    box-shadow:0 10px 25px rgba(13,110,253,0.3);
}

/* TEXT */
h1{
    font-size:28px;
    color:#0f172a;
    margin-bottom:5px;
}

.subtitle{
    font-size:14px;
    color:#64748b;
    margin-bottom:20px;
}

h2{
    font-size:22px;
    color:#111827;
    margin-bottom:18px;
}

/* ERROR */
.error{
    background:#fee2e2;
    color:#b91c1c;
    padding:10px;
    border-radius:10px;
    margin-bottom:15px;
    font-size:14px;
    border:1px solid #fecaca;
}

/* INPUT */
.form-group{
    text-align:left;
    margin-bottom:15px;
}

label{
    font-size:14px;
    font-weight:bold;
    margin-bottom:6px;
    display:block;
}

.input-group{
    position:relative;
}

input{
    width:100%;
    padding:12px 14px;
    border-radius:10px;
    border:1px solid #cbd5e1;
    background:#f8fafc;
    font-size:14px;
    outline:none;
    transition:0.3s;
}

input:focus{
    border-color:#2563eb;
    box-shadow:0 0 0 3px rgba(37,99,235,0.15);
    background:#fff;
}

/* PASSWORD TOGGLE */
.password-wrap{
    position:relative;
}

.password-wrap input{
    padding-right:65px;
}

.toggle-btn{
    position:absolute;
    right:12px;
    top:50%;
    transform:translateY(-50%);
    background:none;
    border:none;
    color:#2563eb;
    font-size:13px;
    font-weight:bold;
    cursor:pointer;
}

/* BUTTON */
.login-btn{
    width:100%;
    padding:12px;
    margin-top:5px;
    border:none;
    border-radius:10px;
    background:linear-gradient(135deg,#0d6efd,#0056d6);
    color:#fff;
    font-size:15px;
    font-weight:bold;
    cursor:pointer;
    transition:0.3s;
    box-shadow:0 8px 20px rgba(13,110,253,0.25);
}

.login-btn:hover{
    transform:translateY(-2px);
    box-shadow:0 12px 25px rgba(13,110,253,0.35);
}

/* FOOTER */
.footer-text{
    margin-top:18px;
    font-size:13px;
    color:#64748b;
}

/* MOBILE */
@media(max-width:480px){
    .login-box{
        padding:25px 18px;
    }
}
</style>
</head>

<body>

<div class="login-box">
    <div class="logo">AE</div>

    <h1>AttendEase</h1>
    <div class="subtitle">Secure admin access</div>

    <h2>Admin Login</h2>

    <?php if(!empty($error)) { ?>
        <div class="error"><?php echo htmlspecialchars($error); ?></div>
    <?php } ?>

    <form method="POST" action="authenticate.php">
        
        <div class="form-group">
            <label>Username</label>
            <input type="text" name="username" placeholder="Enter username" required>
        </div>

        <div class="form-group password-wrap">
            <label>Password</label>
            <input type="password" name="password" id="password" placeholder="Enter password" required>
            <button type="button" class="toggle-btn" onclick="togglePassword()">Show</button>
        </div>

        <button type="submit" class="login-btn">Login</button>
    </form>

    <div class="footer-text">
        BCA Final Year Project<br>
        Sanket Kolambkar
    </div>
</div>

<script>
function togglePassword(){
    const input = document.getElementById("password");
    const btn = document.querySelector(".toggle-btn");

    if(input.type === "password"){
        input.type = "text";
        btn.textContent = "Hide";
    } else {
        input.type = "password";
        btn.textContent = "Show";
    }
}
</script>

</body>
</html>