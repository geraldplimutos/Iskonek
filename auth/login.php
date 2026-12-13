<?php
session_start();
require __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login.php');
    exit;
}

$email = trim($_POST['institutional_email'] ?? '');
$password = $_POST['password'] ?? '';

$stmt = $pdo->prepare('SELECT * FROM users WHERE LOWER(institutional_email) = LOWER(?)');
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    $_SESSION['error'] = 'Invalid email or password.';
    header('Location: ../login.php');
    exit;
}

if ($user['account_status'] !== 'Active') {
    $_SESSION['error'] = 'Please verify your account first.';
    header('Location: ../login.php');
    exit;
}

$_SESSION['user_id'] = $user['user_id'];
$_SESSION['full_name'] = $user['full_name'];
$_SESSION['role'] = $user['role'];

header('Location: ' . ($user['role'] === 'Admin' ? '../admin/dashboard.php' : '../index.php'));
exit;
