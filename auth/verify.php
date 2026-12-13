<?php
session_start();
require __DIR__ . '/../config/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $otp = trim($_POST['otp'] ?? '');

    if (isset($_SESSION['otp'], $_SESSION['pending_email']) && $otp === (string) $_SESSION['otp']) {
        $stmt = $pdo->prepare("UPDATE users SET account_status = 'Active' WHERE LOWER(institutional_email) = LOWER(?)");
        $stmt->execute([$_SESSION['pending_email']]);

        unset($_SESSION['otp'], $_SESSION['pending_email']);

        header('Location: ../login.php');
        exit;
    }

    $error = 'Invalid or expired verification code.';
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
                <h1 id="authHeading">Verify your account</h1>
                <p>Enter the 6-digit code we sent to your institutional email.</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger py-2 small" role="alert"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form action="auth/verify.php" method="post">
                <div class="auth-field">
                    <label for="otp">Verification Code</label>
                    <input class="form-control" type="text" id="otp" name="otp"
                           maxlength="6" pattern="[0-9]{6}" placeholder="6-digit code"
                           inputmode="numeric" autocomplete="one-time-code" required>
                </div>

                <button class="btn auth-submit" type="submit">Verify</button>
            </form>

            <p class="auth-switch">
                Wrong email? <a href="signup.php">Register again.</a>
            </p>
        </section>
    </div>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
