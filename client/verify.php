<?php
define('ISKONEK_DB_GUEST_ONLY', true); // Requirement 5: account creation uses the pre-login database account.
require_once __DIR__ . '/includes/init.php';
if (!$pending = $_SESSION['otp']['signup'] ?? null) redirect('signup.php');

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();
    if ($error = codeError('signup', postData()['code'] ?? '')) {
        $errors['code'] = $error;
    } else {
        createUser($pending['data']);
        unset($_SESSION['otp']['signup']);
        setFlash('success', 'Account verified! You can now log in.');
        redirect('login.php');
    }
}

$pageTitle = 'Verify Account | ISKONEK';
$activePage = 'signup';
require __DIR__ . '/includes/header.php';
?>
<main class="auth-page">
    <section class="auth-card">
        <h1>Verify your email</h1>
        <p class="auth-note">We sent a 6-digit code to <strong><?= e($pending['email']) ?></strong>. It expires in 10 minutes.</p>
        <form method="post" class="row g-3">
            <?= csrfField() ?>
            <?= field('code', 'Verification Code', ['placeholder' => '6-digit code', 'attrs' => 'maxlength="6" pattern="[0-9]{6}" inputmode="numeric" autocomplete="one-time-code"']) ?>
            <div class="col-12"><button class="btn auth-submit" type="submit">Verify Account</button></div>
        </form>
        <p class="auth-switch">Wrong email or expired code? <a href="signup.php">Sign up again.</a></p>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
