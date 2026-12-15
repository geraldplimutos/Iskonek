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

$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $otp = trim((string)($_POST['otp'] ?? ''));
    $pendingEmail = (string)($_SESSION['signup_pending_email'] ?? '');
    $expectedOtp = (string)($_SESSION['signup_otp'] ?? '');
    $expiresAt = (int)($_SESSION['signup_otp_expires'] ?? 0);
    $attempts = (int)($_SESSION['signup_otp_attempts'] ?? 0);

    if ($attempts >= 5) {
        unset($_SESSION['signup_otp'], $_SESSION['signup_pending_email'], $_SESSION['signup_otp_expires']);
        $error = 'Too many incorrect attempts. Please register again to get a new code.';
    } elseif ($pendingEmail !== '' && $expectedOtp !== '' && $expiresAt >= time()
        && preg_match('/^\\d{6}$/', $otp) && hash_equals($expectedOtp, $otp)) {
        $stmt = $pdo->prepare(
            "UPDATE users SET account_status = 'Active'
             WHERE LOWER(institutional_email) = LOWER(?) AND account_status = 'Pending'"
        );
        $stmt->execute([$pendingEmail]);

        if ($stmt->rowCount() === 1) {
            unset($_SESSION['signup_otp'], $_SESSION['signup_pending_email'], $_SESSION['signup_otp_expires'], $_SESSION['signup_otp_sent_at'], $_SESSION['signup_otp_attempts']);
            $success = true;
        } else {
            $error = 'We could not find the pending account. Please register again.';
        }
    } else {
        $_SESSION['signup_otp_attempts'] = $attempts + 1;
        $error = $expiresAt < time()
            ? 'Your verification code has expired. Please register again.'
            : 'Invalid verification code. Please try again. ' . max(0, 4 - $attempts) . ' attempt(s) remaining.';
    }
}

$pageTitle = 'Verify Account | ISKONEK';
$activePage = 'signup';
$baseHref = '../';
require __DIR__ . '/../includes/header.php';
?>
<main class="auth-page">
    <div class="auth-overlay"></div>
    <div class="auth-content">
        <section class="auth-card" aria-labelledby="authHeading">
            <div class="auth-card-heading">
                <h1 id="authHeading"><?= $success ? 'Account verified!' : 'Verify your account' ?></h1>
                <p><?= $success
                    ? 'Your ISKONEK account is now active. You can log in.'
                    : 'Enter the 6-digit verification code sent to your email address.' ?></p>
            </div>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger py-2 small" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <a class="btn auth-submit d-block text-center text-decoration-none" href="client/login.php">Continue to Log In</a>
            <?php else: ?>
                <form action="auth/verify.php" method="post">
                    <?= csrfField() ?>
                    <div class="auth-field">
                        <label for="otp">Verification Code</label>
                        <input class="form-control" type="text" id="otp" name="otp"
                               maxlength="6" pattern="[0-9]{6}" placeholder="6-digit code"
                               inputmode="numeric" autocomplete="one-time-code" required>
                    </div>
                    <button class="btn auth-submit" type="submit">Verify Account</button>
                </form>
                <p class="auth-switch">Code expired or wrong email? <a href="signup.php">Register again.</a></p>
            <?php endif; ?>
        </section>
    </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
