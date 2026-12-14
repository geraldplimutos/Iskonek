<?php
require_once __DIR__ . '/includes/init.php';
if (currentUser()) redirect('browse.php');
if (isset($_GET['restart'])) {
    unset($_SESSION['otp']['reset']);
    redirect('forgot-password.php');
}

// Step 1 asks for the email and sends a code; step 2 (code pending) asks for the code and a new password.
$pending = $_SESSION['otp']['reset'] ?? null;
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();
    $in = postData();
    if (!$pending) {
        $email = strtolower($in['email'] ?? '');
        if (!$user = findUser('email', $email)) $errors['email'] = 'No account uses this email address.';
        elseif ($error = sendCode('reset', $email, ['user_id' => $user['id']])) $errors['email'] = $error;
        else redirect('forgot-password.php');
    } else {
        $errors = validatePassword($in);
        if (!$errors && ($error = codeError('reset', $in['code'] ?? ''))) $errors['code'] = $error;
        if (!$errors) {
            setPassword((int) $pending['data']['user_id'], $in['password']);
            unset($_SESSION['otp']['reset']);
            setFlash('success', 'Password updated. You can now log in.');
            redirect('login.php');
        }
    }
}

$pageTitle = 'Forgot Password | ISKONEK';
$activePage = 'login';
require __DIR__ . '/includes/header.php';
?>
<main class="auth-page">
    <section class="auth-card">
        <h1>Forgot Password</h1>
        <p class="auth-note"><?= $pending ? 'We sent a 6-digit code to <strong>' . e($pending['email']) . '</strong>. Enter it with your new password.' : 'Enter your account email and we will send you a verification code.' ?></p>
        <form method="post" class="row g-3">
            <?= csrfField() ?>
            <?php if (!$pending): ?>
                <?= field('email', 'Email', ['type' => 'email', 'placeholder' => 'name@email.com']) ?>
            <?php else: ?>
                <?= field('code', 'Verification Code', ['placeholder' => '6-digit code', 'attrs' => 'maxlength="6" pattern="[0-9]{6}" inputmode="numeric" autocomplete="one-time-code"']) ?>
                <?= field('password', 'New Password', ['type' => 'password', 'placeholder' => 'New password', 'hint' => 'At least 8 characters.', 'attrs' => 'minlength="8" autocomplete="new-password"']) ?>
                <?= field('confirm_password', 'Re-Enter New Password', ['type' => 'password', 'placeholder' => 'Re-enter new password', 'attrs' => 'minlength="8" autocomplete="new-password"']) ?>
            <?php endif; ?>
            <div class="col-12"><button class="btn auth-submit" type="submit"><?= $pending ? 'Reset Password' : 'Send Code' ?></button></div>
        </form>
        <p class="auth-switch"><?= $pending ? '<a href="forgot-password.php?restart=1">Wrong email? Start over.</a>' : '<a href="login.php">Back to log in.</a>' ?></p>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
