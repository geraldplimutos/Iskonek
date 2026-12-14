<?php

$pageTitle = 'Admin Settings';
$activePage = 'settings';
$topbarTitle = 'Admin Settings';
$topbarSubtitle = 'Configure general portal preferences and administrator profile details.';

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = (int) $_SESSION['user_id'];
    $name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['institutional_email'] ?? '');
    $password = $_POST['new_password'] ?? '';

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = 'Display name and email address are required.';
    } elseif ($password !== '' && strlen($password) < 8) {
        $_SESSION['error'] = 'A new password must contain at least 8 characters.';
    } else {
        try {
            $pdo->prepare('UPDATE users SET full_name = ?, institutional_email = ? WHERE user_id = ?')
                ->execute([$name, $email, $userId]);

            if ($password !== '') {
                $pdo->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')
                    ->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);
            }

            $_SESSION['full_name'] = $name;
            adminLog($pdo, 'Updated admin profile', 'user', $userId);
            $_SESSION['success'] = 'Admin profile updated.';
        } catch (PDOException $e) {
            $_SESSION['error'] = 'That email address is already in use.';
        }
    }

    header('Location: settings.php');
    exit;
}

$stmt = $pdo->prepare('SELECT full_name, institutional_email FROM users WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$admin = $stmt->fetch() ?: ['full_name' => '', 'institutional_email' => ''];

require __DIR__ . '/includes/head.php';
?>
<div class="admin-layout">
    <?php require __DIR__ . '/includes/sidebar.php'; ?>
    <div class="admin-main">
        <?php require __DIR__ . '/includes/topbar.php'; ?>
        <main class="admin-content">

            <?php adminFlash(); ?>

            <div class="mb-4">
                <h2 class="h4 fw-bold mb-1">System Settings</h2>
                <p class="text-muted mb-0">Manage general information and interface preferences.</p>
            </div>

            <form id="adminSettingsForm" class="row g-4" method="post" action="settings.php">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="save_profile">

                <div class="col-lg-7">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white py-3">
                            <h5 class="mb-0 fw-semibold">General Information</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label" for="systemName">System Name</label>
                                <input class="form-control" id="systemName" value="ISKONEK" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="systemDescription">System Description</label>
                                <textarea class="form-control" id="systemDescription" rows="3">PUP Lost and Found Management System</textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="officeLocation">Office Location</label>
                                <input class="form-control" id="officeLocation" value="PUP Main Campus">
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="officeEmail">Office Contact Email</label>
                                <input type="email" class="form-control" id="officeEmail" value="lostandfound@pup.edu.ph">
                            </div>
                            <div class="mb-0">
                                <label class="form-label" for="officeHours">Office Hours</label>
                                <input class="form-control" id="officeHours" value="Monday–Friday, 8:00 AM–5:00 PM">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white py-3">
                            <h5 class="mb-0 fw-semibold">Administrator Profile</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label" for="adminDisplayName">Display Name</label>
                                <input class="form-control" id="adminDisplayName" name="full_name" value="<?= adminEscape($admin['full_name']) ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="adminProfileEmail">Email Address</label>
                                <input type="email" class="form-control" id="adminProfileEmail" name="institutional_email" value="<?= adminEscape($admin['institutional_email']) ?>">
                            </div>
                            <div class="mb-0">
                                <label class="form-label" for="adminNewPassword">New Password</label>
                                <input type="password" class="form-control" id="adminNewPassword" name="new_password" placeholder="Leave blank to keep current password" autocomplete="new-password">
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white py-3">
                            <h5 class="mb-0 fw-semibold">Preferences</h5>
                        </div>
                        <div class="card-body">
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" role="switch" id="emailNotifications" checked>
                                <label class="form-check-label" for="emailNotifications">Enable email notification preference</label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="maintenanceMode">
                                <label class="form-check-label" for="maintenanceMode">Maintenance mode (display preference only)</label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 d-flex justify-content-end gap-2">
                    <button type="reset" class="btn btn-light border">Reset Form</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-check2 me-1"></i>Save Settings
                    </button>
                </div>
            </form>

            <div class="alert alert-warning small mt-4 mb-0">
                Interface preferences are stored in this browser (localStorage); the administrator
                profile and password are saved to the database.
            </div>
        </main>
        <?php require __DIR__ . '/includes/footer.php'; ?>
