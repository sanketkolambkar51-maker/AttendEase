<?php
session_start();
include("db.php");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.php");
    exit();
}

$username = trim($_POST['username'] ?? '');
$passwordPlain = trim($_POST['password'] ?? '');

if ($username === '' || $passwordPlain === '') {
    $_SESSION['login_error'] = "Username and password are required.";
    header("Location: login.php");
    exit();
}

$password = md5($passwordPlain);
$stmt = mysqli_prepare($conn, "SELECT id, username FROM admins WHERE username = ? AND password = ? LIMIT 1");

if (!$stmt) {
    $_SESSION['login_error'] = "Unable to process login right now.";
    header("Location: login.php");
    exit();
}

mysqli_stmt_bind_param($stmt, "ss", $username, $password);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if ($result && mysqli_num_rows($result) === 1) {
    $admin = mysqli_fetch_assoc($result);
    $_SESSION['admin'] = $admin['username'];
    mysqli_stmt_close($stmt);
    header("Location: dashboard.php");
    exit();
}

mysqli_stmt_close($stmt);
$_SESSION['login_error'] = "Invalid username or password.";
header("Location: login.php");
exit();
?>
