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
$authPage = true;
require __DIR__ . '/includes/header.php';
?>
<main class="auth-page">
    <?php if ($flash = pullFlash()): ?><div class="alert alert-<?= e($flash[0]) ?> py-2 small"><?= e($flash[1]) ?></div><?php endif; ?>
    <?php require __DIR__ . '/components/auth-form.php'; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
