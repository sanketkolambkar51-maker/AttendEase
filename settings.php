<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

$message = "";
$message_type = "";

if (isset($_POST['update_password'])) {
    $current_plain = trim($_POST['current_password'] ?? '');
    $new_plain = trim($_POST['new_password'] ?? '');
    $confirm_plain = trim($_POST['confirm_password'] ?? '');
    $admin = $_SESSION['admin'];

    if ($current_plain === "" || $new_plain === "" || $confirm_plain === "") {
        $message = "All fields are required";
        $message_type = "error";
    } elseif ($new_plain !== $confirm_plain) {
        $message = "New passwords do not match";
        $message_type = "error";
    } elseif (strlen($new_plain) < 4) {
        $message = "New password must be at least 4 characters";
        $message_type = "error";
    } elseif ($current_plain === $new_plain) {
        $message = "New password must be different from the current password";
        $message_type = "error";
    } else {
        $current = md5($current_plain);
        $new = md5($new_plain);

        $stmt = mysqli_prepare($conn, "SELECT password FROM admins WHERE username = ? LIMIT 1");

        if (!$stmt) {
            $message = "Database error";
            $message_type = "error";
        } else {
            mysqli_stmt_bind_param($stmt, "s", $admin);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $row = $result ? mysqli_fetch_assoc($result) : null;
            mysqli_stmt_close($stmt);

            if (!$row) {
                $message = "Admin account not found";
                $message_type = "error";
            } elseif ($row['password'] !== $current) {
                $message = "Current password is incorrect";
                $message_type = "error";
            } else {
                $update = mysqli_prepare($conn, "UPDATE admins SET password = ? WHERE username = ?");

                if (!$update) {
                    $message = "Failed to update password";
                    $message_type = "error";
                } else {
                    mysqli_stmt_bind_param($update, "ss", $new, $admin);
                    if (mysqli_stmt_execute($update)) {
                        $message = "Password updated successfully";
                        $message_type = "success";
                    } else {
                        $message = "Failed to update password";
                        $message_type = "error";
                    }
                    mysqli_stmt_close($update);
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - AttendEase</title>

    <style>
        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
        }

        :root{
            --bg: linear-gradient(135deg, #0f172a 0%, #111827 50%, #1e293b 100%);
            --card:#111827;
            --text:#f8fafc;
            --muted:#cbd5e1;
            --border:#334155;
            --input-bg:#0f172a;
            --input-focus:#1e293b;
            --primary1:#2563eb;
            --primary2:#1d4ed8;
            --shadow:0 12px 30px rgba(0,0,0,0.35);
            --info-bg:#0f172a;
            --info-border:#334155;
        }

        body{
            font-family: Arial, sans-serif;
            background: var(--bg);
            min-height:100vh;
            padding:40px 15px;
            color:var(--text);
        }

        .container{
            width:100%;
            max-width:560px;
            margin:30px auto;
            background:var(--card);
            border-radius:20px;
            padding:28px;
            box-shadow:var(--shadow);
            border:1px solid rgba(255,255,255,0.06);
            animation:fadeUp .4s ease;
        }

        @keyframes fadeUp{
            from{
                opacity:0;
                transform:translateY(15px);
            }
            to{
                opacity:1;
                transform:translateY(0);
            }
        }

        .topbar{
            display:flex;
            justify-content:space-between;
            align-items:flex-start;
            gap:12px;
            margin-bottom:22px;
        }

        .header h2{
            font-size:32px;
            color:var(--text);
            margin-bottom:8px;
        }

        .header p{
            color:var(--muted);
            font-size:14px;
        }

        .back-btn{
            display:inline-block;
            padding:8px 12px;
            border-radius:10px;
            background:rgba(37,99,235,0.14);
            border:1px solid rgba(37,99,235,0.22);
            color:#93c5fd;
            text-decoration:none;
            font-size:12px;
            font-weight:bold;
            transition:.25s ease;
            white-space:nowrap;
        }

        .back-btn:hover{
            transform:translateY(-2px);
            background:rgba(37,99,235,0.22);
        }

        .msg{
            padding:12px 14px;
            border-radius:12px;
            margin-bottom:18px;
            text-align:center;
            font-size:14px;
            font-weight:bold;
        }

        .success{
            background:rgba(34,197,94,0.12);
            color:#86efac;
            border:1px solid rgba(34,197,94,0.20);
        }

        .error{
            background:rgba(239,68,68,0.12);
            color:#fca5a5;
            border:1px solid rgba(239,68,68,0.20);
        }

        .form-group{
            margin-bottom:16px;
        }

        label{
            display:block;
            margin-bottom:8px;
            font-size:15px;
            font-weight:bold;
            color:var(--text);
        }

        .password-wrap{
            position:relative;
        }

        input{
            width:100%;
            padding:13px 70px 13px 14px;
            border:1px solid var(--border);
            border-radius:12px;
            font-size:15px;
            outline:none;
            background:var(--input-bg);
            color:var(--text);
            transition:.25s ease;
        }

        input:focus{
            border-color:#2563eb;
            box-shadow:0 0 0 3px rgba(37,99,235,.12);
            background:var(--input-focus);
        }

        input::placeholder{
            color:var(--muted);
        }

        .toggle-btn{
            position:absolute;
            right:12px;
            top:50%;
            transform:translateY(-50%);
            border:none;
            background:none;
            color:#3b82f6;
            font-size:13px;
            font-weight:bold;
            cursor:pointer;
            padding:0;
            width:auto;
        }

        .submit-btn{
            width:100%;
            padding:14px;
            border:none;
            border-radius:12px;
            background:linear-gradient(135deg, var(--primary1), var(--primary2));
            color:#fff;
            font-size:17px;
            font-weight:bold;
            cursor:pointer;
            transition:.25s ease;
            box-shadow:0 8px 18px rgba(37,99,235,.22);
        }

        .submit-btn:hover{
            transform:translateY(-2px);
        }

        .info{
            margin-top:26px;
            padding:22px;
            background:var(--info-bg);
            border:1px solid var(--info-border);
            border-radius:16px;
            text-align:center;
        }

        .info h3{
            color:var(--text);
            margin-bottom:12px;
            font-size:20px;
        }

        .info p{
            color:var(--muted);
            margin:7px 0;
            font-size:15px;
        }

        @media (max-width: 600px){
            .container{
                padding:22px 18px;
            }

            .topbar{
                flex-direction:column;
                align-items:flex-start;
            }

            .header h2{
                font-size:28px;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="topbar">
        <div class="header">
            <h2>Settings</h2>
            <p>Manage your admin password and system information</p>
        </div>

        <a href="dashboard.php" class="back-btn">← Dashboard</a>
    </div>

    <?php if ($message !== "") { ?>
        <div class="msg <?php echo htmlspecialchars($message_type); ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php } ?>

    <form method="POST" autocomplete="off">
        <div class="form-group">
            <label for="current_password">Current Password</label>
            <div class="password-wrap">
                <input
                    type="password"
                    id="current_password"
                    name="current_password"
                    placeholder="Enter current password"
                    required
                >
                <button type="button" class="toggle-btn" onclick="togglePassword('current_password', this)">Show</button>
            </div>
        </div>

        <div class="form-group">
            <label for="new_password">New Password</label>
            <div class="password-wrap">
                <input
                    type="password"
                    id="new_password"
                    name="new_password"
                    placeholder="Enter new password"
                    required
                >
                <button type="button" class="toggle-btn" onclick="togglePassword('new_password', this)">Show</button>
            </div>
        </div>

        <div class="form-group">
            <label for="confirm_password">Confirm New Password</label>
            <div class="password-wrap">
                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    placeholder="Confirm new password"
                    required
                >
                <button type="button" class="toggle-btn" onclick="togglePassword('confirm_password', this)">Show</button>
            </div>
        </div>

        <button type="submit" name="update_password" class="submit-btn">Update Password</button>
    </form>

    <div class="info">
        <h3>System Information</h3>
        <p><strong>AttendEase</strong></p>
        <p>Version 1.0</p>
    </div>
</div>

<script>
function togglePassword(fieldId, btn){
    const field = document.getElementById(fieldId);

    if(field.type === "password"){
        field.type = "text";
        btn.textContent = "Hide";
    } else {
        field.type = "password";
        btn.textContent = "Show";
    }
}
</script>

</body>
</html>