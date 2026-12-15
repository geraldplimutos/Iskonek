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
require_once __DIR__ . '/../config/mail.php';
require_once __DIR__ . '/../config/lookups.php';

function signupRedirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    signupRedirect('../signup.php');
}

$studentNumber = strtoupper(trim((string)($_POST['student_number'] ?? '')));
$email = strtolower(trim((string)($_POST['institutional_email'] ?? '')));
$firstName = trim((string)($_POST['first_name'] ?? ''));
$lastName = trim((string)($_POST['last_name'] ?? ''));
$contact = trim((string)($_POST['contact_number'] ?? ''));
$program = trim((string)($_POST['program'] ?? ''));
$section = trim((string)($_POST['section'] ?? ''));
$password = (string)($_POST['password'] ?? '');
$confirm = (string)($_POST['confirm_password'] ?? '');

$validName = static fn(string $value): bool =>
    $value !== '' && (bool)preg_match("/^[\\p{L} .'-]+$/u", $value);

if ($studentNumber === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || !$validName($firstName) || !$validName($lastName)
    || !preg_match('/^09\\d{9}$/', $contact)
    || !isset(PROGRAMS[$program]) || !in_array($section, sectionsFor($program), true)
    || strlen($password) < 8 || $password !== $confirm) {
    $_SESSION['error'] = 'Please complete all fields with valid information. Passwords must match and contain at least 8 characters.';
    signupRedirect('../signup.php');
}

try {
    $lookup = $pdo->prepare(
        'SELECT user_id, institutional_email, student_number, account_status
         FROM users
         WHERE LOWER(institutional_email) = LOWER(?) OR UPPER(student_number) = UPPER(?)
         LIMIT 1'
    );
    $lookup->execute([$email, $studentNumber]);
    $existing = $lookup->fetch(PDO::FETCH_ASSOC);

    if ($existing && ($existing['account_status'] ?? '') === 'Active') {
        $_SESSION['error'] = 'That email address or student number is already registered.';
        signupRedirect('../signup.php');
    }

    if ($existing) {
        // Only replace an unverified registration when both identifiers match.
        if (strtolower((string)$existing['institutional_email']) !== $email
            || strtoupper((string)$existing['student_number']) !== $studentNumber) {
            $_SESSION['error'] = 'That email address or student number is already in use.';
            signupRedirect('../signup.php');
        }
    }

    if (isset($_SESSION['signup_otp_sent_at']) && time() - (int)$_SESSION['signup_otp_sent_at'] < 60) {
        $_SESSION['error'] = 'Please wait one minute before requesting another verification code.';
        signupRedirect('../signup.php');
    }

    $otp = random_int(100000, 999999);
    $expiresAt = time() + 600;

    if (!send_otp_email($email, $otp)) {
        $_SESSION['error'] = 'We could not send the verification email. Check the mail configuration and try again.';
        signupRedirect('../signup.php');
    }

    $fullName = trim($firstName . ' ' . $lastName);
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    if ($existing) {
        $save = $pdo->prepare(
            "UPDATE users
             SET full_name = ?, password_hash = ?, role = 'Student', account_status = 'Pending',
                 first_name = ?, last_name = ?, contact = ?, program = ?, section = ?
             WHERE user_id = ?"
        );
        $save->execute([$fullName, $passwordHash, $firstName, $lastName, $contact, $program, $section, $existing['user_id']]);
    } else {
        $save = $pdo->prepare(
            "INSERT INTO users
             (full_name, institutional_email, password_hash, role, account_status,
              student_number, first_name, last_name, contact, program, section)
             VALUES (?, ?, ?, 'Student', 'Pending', ?, ?, ?, ?, ?, ?)"
        );
        $save->execute([$fullName, $email, $passwordHash, $studentNumber, $firstName, $lastName, $contact, $program, $section]);
    }

    $_SESSION['signup_otp'] = (string)$otp;
    $_SESSION['signup_pending_email'] = $email;
    $_SESSION['signup_otp_expires'] = $expiresAt;
    $_SESSION['signup_otp_sent_at'] = time();
    $_SESSION['signup_otp_attempts'] = 0;
    unset($_SESSION['error']);

    signupRedirect('verify.php');
} catch (PDOException $e) {
    error_log('ISKONEK registration failed: ' . $e->getMessage());
    $_SESSION['error'] = 'Registration could not be completed. Please check your information or contact the administrator.';
    signupRedirect('../signup.php');
}
