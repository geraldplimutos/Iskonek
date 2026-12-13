<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/includes/helpers.php';

$pageTitle = 'Activity Logs';
$activePage = 'activity-logs';
$topbarTitle = 'Activity Logs';
$topbarSubtitle = 'Review administrative actions and system events.';

function logCategory($type): string
{
    return match ($type) {
        'report' => 'Reports',
        'custody' => 'Custody',
        'notification' => 'Notifications',
        'user' => 'Users',
        default => ucfirst((string) $type)
    };
}

function logTarget($type, $id): string
{
    $prefix = match ($type) {
        'report' => 'RPT',
        'custody' => 'CUS',
        'notification' => 'NTF',
        'user' => 'USR',
        default => strtoupper((string) $type)
    };

    return logCategory($type) . ' ' . adminCode($prefix, $id);
}

$logs = $pdo->query(
    'SELECT l.log_id, l.activity, l.target_type, l.target_id, l.created_at,
            u.full_name AS actor
     FROM admin_activity_logs l
     LEFT JOIN users u ON u.user_id = l.admin_id
     ORDER BY l.log_id DESC'
)->fetchAll();

require __DIR__ . '/includes/head.php';

?>

<div class="admin-layout">

    <?php require __DIR__ . '/includes/sidebar.php'; ?>

    <div class="admin-main">

        <?php require __DIR__ . '/includes/topbar.php'; ?>

        <main class="admin-content">

            <div class="mb-4">
                <h2 class="h4 fw-bold mb-1">System Activity Logs</h2>
                <p class="text-muted mb-0">A read-only record of actions performed in the administration panel.</p>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body border-bottom">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <input id="activitySearch" class="form-control" placeholder="Search actor, action, target, or log ID...">
                        </div>
                        <div class="col-md-3">
                            <select id="activityCategoryFilter" class="form-select">
                                <option value="">All categories</option>
                                <option>Reports</option>
                                <option>Custody</option>
                                <option>Notifications</option>
                                <option>Users</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button type="button" class="btn btn-outline-secondary w-100" id="clearActivityFilters">
                                <i class="bi bi-arrow-counterclockwise me-1"></i>Clear Filters
                            </button>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Log ID</th>
                                <th>Actor</th>
                                <th>Action</th>
                                <th>Target</th>
                                <th>Category</th>
                                <th>Date & Time</th>
                            </tr>
                        </thead>
                        <tbody id="activityTableBody">
                            <?php foreach ($logs as $log): ?>
                                <?php $category = logCategory($log['target_type']); ?>
                                <tr data-activity-row data-category="<?= adminEscape($category) ?>">
                                    <td class="fw-semibold text-danger"><?= adminEscape(adminCode('LOG', $log['log_id'])) ?></td>
                                    <td><?= adminEscape($log['actor'] ?? 'System') ?></td>
                                    <td><?= adminEscape($log['activity']) ?></td>
                                    <td><?= adminEscape(logTarget($log['target_type'], $log['target_id'])) ?></td>
                                    <td><span class="badge text-bg-light border"><?= adminEscape($category) ?></span></td>
                                    <td>
                                        <?= adminDate($log['created_at']) ?>
                                        <small class="text-muted"><?= adminDate($log['created_at'], 'H:i:s') ?></small>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="card-footer bg-white">
                    <small class="text-muted" id="activityResultCount">Showing <?= count($logs) ?> activities</small>
                </div>
            </div>

        </main>

        <?php require __DIR__ . '/includes/footer.php'; ?>
