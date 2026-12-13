<?php
session_start();
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../config/mail.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../signup.php');
    exit;
}

$fullName = trim(($_POST['first_name'] ?? '') . ' ' . ($_POST['last_name'] ?? ''));
$email = trim($_POST['institutional_email'] ?? '');
$password = $_POST['password'] ?? '';
$confirm = $_POST['confirm_password'] ?? '';

if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8 || $password !== $confirm) {
    $_SESSION['error'] = 'Please provide your name, a valid email, and matching passwords of at least 8 characters.';
    header('Location: ../signup.php');
    exit;
}

$stmt = $pdo->prepare('SELECT account_status FROM users WHERE LOWER(institutional_email) = LOWER(?)');
$stmt->execute([$email]);
$existing = $stmt->fetch();

if ($existing && $existing['account_status'] === 'Active') {
    $_SESSION['error'] = 'That email is already registered.';
    header('Location: ../signup.php');
    exit;
}

if ($existing) {
    $pdo->prepare('DELETE FROM users WHERE LOWER(institutional_email) = LOWER(?)')->execute([$email]);
}

$otp = random_int(100000, 999999);
$_SESSION['otp'] = $otp;
$_SESSION['pending_email'] = strtolower($email);

if (!send_otp_email($email, $otp)) {
    $_SESSION['error'] = 'Could not send the verification email. Please try again.';
    header('Location: ../signup.php');
    exit;
}

$stmt = $pdo->prepare("INSERT INTO users (full_name, institutional_email, password_hash, role, account_status) VALUES (?, ?, ?, 'Student', 'Pending')");
$stmt->execute([$fullName, strtolower($email), password_hash($password, PASSWORD_DEFAULT)]);

header('Location: verify.php');
exit;
