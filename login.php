<?php
$pageTitle = 'Login | ISKONEK';
$activePage = 'login';
$authType = 'login';
require __DIR__ . '/includes/header.php';
?>
<main class="auth-page">
    <div class="auth-overlay"></div>

    <div class="auth-content">
        <?php require __DIR__ . '/components/auth-form.php'; ?>
    </div>
</main>
