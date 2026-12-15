<?php
/** Database-backed authorization guard. Include this before rendering any admin page. */
require_once __DIR__ . '/../../config/security.php';
startAppSession();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();
}
require_once __DIR__ . '/../../config/db.php';

$userId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
if (!$userId) {
    header('Location: ../login.php');
    exit;
}

try {
    // Never trust the session role alone: verify the current role and account state in PostgreSQL.
    $stmt = $pdo->prepare('SELECT full_name, role, account_status FROM users WHERE user_id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $account = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('ISKONEK admin authorization check failed: ' . $e->getMessage());
    http_response_code(503);
    exit('Unable to verify your account right now. Please try again later.');
}

if (!$account || $account['role'] !== 'Admin' || $account['account_status'] !== 'Active') {
    unset($_SESSION['user_id'], $_SESSION['full_name'], $_SESSION['role'], $_SESSION['institutional_email']);
    header('Location: ../login.php');
    exit;
}

// Refresh trusted session identity from the database.
$_SESSION['role'] = 'Admin';
$_SESSION['full_name'] = (string)$account['full_name'];

// Make the authenticated administrator available to PostgreSQL audit triggers.
$actorContext = $pdo->prepare("SELECT set_config('app.user_id', ?, false)");
$actorContext->execute([(string)$userId]);
