<?php
require __DIR__ . '/includes/init.php';
if (currentUser()) redirect('browse.php');

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = findUser('student_number', trim($_POST['student_number'] ?? ''));
    if ($user && password_verify($_POST['password'] ?? '', $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $next = $_POST['next'] ?? '';
        redirect($user['role'] === 'Admin' ? '../admin/dashboard.php'
            : (preg_match('/^[a-z-]+\.php(\?[\w=&-]*)?$/', $next) ? $next : 'browse.php'));
    }
    $loginError = 'Incorrect student number or password.';
}

$pageTitle = 'Log In | ISKONEK';
$activePage = 'login';
$authType = 'login';
require __DIR__ . '/includes/header.php';
?>
<main class="auth-page"><?php require __DIR__ . '/components/auth-form.php'; ?></main>
<?php require __DIR__ . '/includes/footer.php'; ?>
