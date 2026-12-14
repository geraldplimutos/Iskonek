<?php
require_once __DIR__ . '/includes/init.php';
if (currentUser()) redirect('browse.php');

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();
    $in = normalizeSignup(postData());
    $errors = validateSignup($in);
    if (!$errors) {
        $in['password_hash'] = password_hash($in['password'], PASSWORD_DEFAULT);
        unset($in['password'], $in['confirm_password'], $in['csrf_token']);
        // The account is only created after the emailed code is confirmed in verify.php.
        if ($error = sendCode('signup', $in['email'], $in)) $errors['email'] = $error;
        else redirect('verify.php');
    }
}

$pageTitle = 'Sign Up | ISKONEK';
$activePage = 'signup';
$authType = 'signup';
$pageScripts = ['auth'];
require __DIR__ . '/includes/header.php';
?>
<main class="auth-page"><?php require __DIR__ . '/components/auth-form.php'; ?></main>
<?php require __DIR__ . '/includes/footer.php'; ?>
