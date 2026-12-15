<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/security.php';
startAppSession();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();
}
// Requirement 5: this endpoint runs before sign-in, so it always uses the pre-login database account.
define('ISKONEK_DB_GUEST_ONLY', true);
require_once __DIR__ . '/../config/db.php';

function loginRedirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    loginRedirect('../client/login.php');
}

$identifier = trim((string)($_POST['identifier'] ?? $_POST['student_number'] ?? $_POST['institutional_email'] ?? ''));
$password = (string)($_POST['password'] ?? '');
$next = (string)($_POST['next'] ?? '');

if ($identifier === '' || $password === '') {
    $_SESSION['auth_error'] = 'Enter your student number or email and password.';
    loginRedirect('../client/login.php' . ($next !== '' ? '?next=' . rawurlencode($next) : ''));
}

// Student accounts use student_number; administrator accounts use institutional_email.
$isEmail = filter_var($identifier, FILTER_VALIDATE_EMAIL) !== false;
$sql = $isEmail
    ? 'SELECT user_id, full_name, institutional_email, student_number, role, account_status, password_hash FROM users WHERE LOWER(institutional_email) = LOWER(?) LIMIT 1'
    : 'SELECT user_id, full_name, institutional_email, student_number, role, account_status, password_hash FROM users WHERE UPPER(student_number) = UPPER(?) LIMIT 1';

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$identifier]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('ISKONEK login lookup failed: ' . $e->getMessage());
    $_SESSION['auth_error'] = 'Sign in is temporarily unavailable. Please try again later.';
    loginRedirect('../client/login.php');
}

if (!$user || !password_verify($password, (string)$user['password_hash'])) {
    $_SESSION['auth_error'] = 'Invalid student number/email or password.';
    loginRedirect('../client/login.php' . ($next !== '' ? '?next=' . rawurlencode($next) : ''));
}

if (($user['account_status'] ?? '') !== 'Active') {
    $_SESSION['auth_error'] = 'Your account is not active. Please complete account verification or contact an administrator.';
    loginRedirect('../client/login.php');
}

if (!in_array($user['role'], ['Admin', 'Student'], true)) {
    $_SESSION['auth_error'] = 'This account does not have a valid access role.';
    loginRedirect('../client/login.php');
}

session_regenerate_id(true);
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$_SESSION['user_id'] = (int)$user['user_id'];
$_SESSION['full_name'] = (string)$user['full_name'];
$_SESSION['role'] = (string)$user['role'];
$_SESSION['institutional_email'] = (string)$user['institutional_email'];
unset($_SESSION['auth_error']);

if ($user['role'] === 'Admin') {
    loginRedirect('../admin/dashboard.php');
}

// Only allow a simple client-side PHP page as a post-login return target.
if ($next !== '' && preg_match('/^[a-zA-Z0-9_-]+\.php(?:\?[a-zA-Z0-9_=&%-]*)?$/', $next)) {
    loginRedirect('../client/' . $next);
}
loginRedirect('../client/browse.php');
