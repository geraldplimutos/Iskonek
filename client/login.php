<?php
require_once __DIR__ . '/includes/init.php';

$user = currentUser();
if ($user) {
    redirect(($user['role'] ?? '') === 'Admin' ? '../admin/dashboard.php' : 'browse.php');
}

$errors = [];
$loginError = $_SESSION['auth_error'] ?? '';
unset($_SESSION['auth_error']);
$pageTitle = 'Log In | ISKONEK';
$activePage = 'login';
$authType = 'login';
require __DIR__ . '/includes/header.php';
?>
<main class="auth-page"><?php require __DIR__ . '/components/auth-form.php'; ?></main>
<?php require __DIR__ . '/includes/footer.php'; ?>
