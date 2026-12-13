<?php
require __DIR__ . '/includes/init.php';
if (currentUser()) redirect('browse.php');

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = postData();
    $errors = validateSignup($in);
    if (!$errors) {
        createUser($in);
        setFlash('success', 'Account created! You can now log in with your student number.');
        redirect('login.php');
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
