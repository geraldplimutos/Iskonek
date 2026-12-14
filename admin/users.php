<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/includes/helpers.php';

$pageTitle = 'User Management';
$activePage = 'users';
$topbarTitle = 'User Management';
$topbarSubtitle = 'Manage student and administrator accounts.';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $userId = (int) ($_POST['user_id'] ?? 0);
    $role = ($_POST['role'] ?? '') === 'Admin' ? 'Admin' : 'Student';
    $status = ($_POST['status'] ?? '') === 'Active' ? 'Active' : 'Pending';

    if ($action === 'save_user') {
        $name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = (string)($_POST['password'] ?? '');

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['error'] = 'Enter a full name and a valid institutional email.';
        } elseif ($userId === 0 && strlen($password) < 8) {
            $_SESSION['error'] = 'Set an initial password of at least 8 characters for the new account.';
        } else {
            try {
                if ($userId > 0) {
                    // Prevent an administrator from removing their own admin access or disabling their own account.
                    if ($userId === (int)$_SESSION['user_id']) {
                        $role = 'Admin';
                        $status = 'Active';
                    }
                    if ($password !== '' && strlen($password) < 8) {
                        throw new InvalidArgumentException('Password must contain at least 8 characters.');
                    }
                    if ($password !== '') {
                        $pdo->prepare('UPDATE users SET full_name = ?, institutional_email = ?, password_hash = ?, role = ?, account_status = ? WHERE user_id = ?')
                            ->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role, $status, $userId]);
                    } else {
                        $pdo->prepare('UPDATE users SET full_name = ?, institutional_email = ?, role = ?, account_status = ? WHERE user_id = ?')
                            ->execute([$name, $email, $role, $status, $userId]);
                    }
                    adminLog($pdo, 'Updated user account', 'user', $userId);
                } else {
                    $insertUser = $pdo->prepare('INSERT INTO users (full_name, institutional_email, password_hash, role, account_status) VALUES (?, ?, ?, ?, ?) RETURNING user_id');
                    $insertUser->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role, $status]);
                    $newUserId = (int)$insertUser->fetchColumn();
                    adminLog($pdo, 'Created user account', 'user', $newUserId);
                }
                $_SESSION['success'] = 'User saved. The account can sign in using its institutional email and the password set here.';
            } catch (InvalidArgumentException $e) {
                $_SESSION['error'] = $e->getMessage();
            } catch (PDOException $e) {
                $_SESSION['error'] = 'Unable to save the user. Check whether the email is already in use.';
            }
        }
    }

    if ($action === 'toggle_user' && $userId > 0) {
        if ($userId === (int)$_SESSION['user_id']) {
            $_SESSION['error'] = 'You cannot deactivate your own administrator account.';
        } else {
            $pdo->prepare("UPDATE users SET account_status = CASE WHEN account_status = 'Active' THEN 'Pending' ELSE 'Active' END WHERE user_id = ?")
                ->execute([$userId]);
            adminLog($pdo, 'Changed user account status', 'user', $userId);
            $_SESSION['success'] = 'User status updated.';
        }
    }

    header('Location: users.php');
    exit;
}

$users = $pdo->query(
    'SELECT user_id, full_name, institutional_email, role, account_status, created_at
     FROM users
     ORDER BY user_id DESC'
)->fetchAll();

$totalUsers = count($users);
$activeUsers = count(array_filter($users, fn($u) => $u['account_status'] === 'Active'));
$studentUsers = count(array_filter($users, fn($u) => $u['role'] === 'Student'));
$adminUsers = count(array_filter($users, fn($u) => $u['role'] === 'Admin'));

require __DIR__ . '/includes/head.php';

?>

<div class="admin-layout">

    <?php require __DIR__ . '/includes/sidebar.php'; ?>

    <div class="admin-main">

        <?php require __DIR__ . '/includes/topbar.php'; ?>

        <main class="admin-content">

            <?php adminFlash(); ?>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <h2 class="h4 fw-bold mb-1">Students & Users</h2>
                    <p class="text-muted mb-0">Review accounts, roles, and account access.</p>
                </div>
                <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#userModal" id="addUserBtn">
                    <i class="bi bi-person-plus me-1"></i>Add User
                </button>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-6 col-xl-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <small class="text-muted">Total Users</small>
                            <div class="h3 fw-bold mb-0"><?= $totalUsers ?></div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <small class="text-muted">Active</small>
                            <div class="h3 fw-bold text-success mb-0"><?= $activeUsers ?></div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <small class="text-muted">Students</small>
                            <div class="h3 fw-bold mb-0"><?= $studentUsers ?></div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <small class="text-muted">Administrators</small>
                            <div class="h3 fw-bold mb-0"><?= $adminUsers ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body border-bottom">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <input class="form-control" id="userSearch" placeholder="Search name or email...">
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" id="userRoleFilter">
                                <option value="">All roles</option>
                                <option>Student</option>
                                <option>Admin</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" id="userStatusFilter">
                                <option value="">All statuses</option>
                                <option>Active</option>
                                <option>Pending</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>User</th>
                                <th>Role</th>
                                <th>Joined</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="usersTableBody">
                            <?php foreach ($users as $u): ?>
                                <tr
                                    data-user-row
                                    data-user-id="<?= adminEscape($u['user_id']) ?>"
                                    data-role="<?= adminEscape($u['role']) ?>"
                                    data-status="<?= adminEscape($u['account_status']) ?>">
                                    <td>
                                        <div class="fw-semibold"><?= adminEscape($u['full_name']) ?></div>
                                        <small class="text-muted"><?= adminEscape($u['institutional_email']) ?></small>
                                    </td>
                                    <td><span class="badge text-bg-light border"><?= adminEscape($u['role']) ?></span></td>
                                    <td><?= adminDate($u['created_at']) ?></td>
                                    <td>
                                        <span class="badge <?= $u['account_status'] === 'Active' ? 'text-bg-success' : 'text-bg-secondary' ?> user-status">
                                            <?= adminEscape($u['account_status']) ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <button
                                            class="btn btn-sm btn-outline-primary user-view-btn"
                                            data-bs-toggle="modal"
                                            data-bs-target="#userModal"
                                            data-user-id="<?= adminEscape($u['user_id']) ?>"
                                            data-name="<?= adminEscape($u['full_name']) ?>"
                                            data-email="<?= adminEscape($u['institutional_email']) ?>"
                                            data-role="<?= adminEscape($u['role']) ?>"
                                            data-status="<?= adminEscape($u['account_status']) ?>"
                                            title="View / edit">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <form method="post" action="users.php" class="d-inline">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="toggle_user">
                                            <input type="hidden" name="user_id" value="<?= adminEscape($u['user_id']) ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-secondary" title="Toggle account status">
                                                <i class="bi bi-person-check"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="card-footer bg-white">
                    <small class="text-muted" id="userResultCount">Showing <?= $totalUsers ?> users</small>
                </div>
            </div>

        </main>

        <div class="modal fade" id="userModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" id="userForm" method="post" action="users.php">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="save_user">
                    <input type="hidden" id="userId" name="user_id">

                    <div class="modal-header">
                        <h5 class="modal-title" id="userModalTitle">Add User</h5>
                        <button class="btn-close" data-bs-dismiss="modal" type="button"></button>
                    </div>

                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label" for="userName">Full name</label>
                            <input class="form-control" id="userName" name="full_name" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="userEmail">Email</label>
                            <input type="email" class="form-control" id="userEmail" name="email" autocomplete="email" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="userPassword">Initial / New Password</label>
                            <input type="password" class="form-control" id="userPassword" name="password" minlength="8" autocomplete="new-password">
                            <div class="form-text" id="userPasswordHelp">Required for a new account (at least 8 characters). The new administrator signs in with this email and password.</div>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="userRole">Role</label>
                                <select class="form-select" id="userRole" name="role">
                                    <option>Student</option>
                                    <option>Admin</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="userStatus">Status</label>
                                <select class="form-select" id="userStatus" name="status">
                                    <option>Active</option>
                                    <option>Pending</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                        <button class="btn btn-danger" type="submit" id="userSaveBtn">Create Account</button>
                    </div>
                </form>
            </div>
        </div>

        <?php require __DIR__ . '/includes/footer.php'; ?>
