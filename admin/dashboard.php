
<?php

$pageTitle = 'Dashboard';
$activePage = 'dashboard';

$topbarTitle = 'Dashboard';
$topbarSubtitle = 'Monitor and manage ISKONEK lost and found activities.';

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/includes/helpers.php';

$counts = $pdo->query('SELECT * FROM fn_report_statistics()')->fetch();

$statistics = [
    [
        'label' => 'Total Reports',
        'value' => (int) $counts['total'],
        'icon' => 'bi-clipboard-data',
        'color' => 'maroon',
        'description' => 'All submitted reports'
    ],
    [
        'label' => 'Active Reports',
        'value' => (int) $counts['active'],
        'icon' => 'bi-hourglass-split',
        'color' => 'yellow',
        'description' => 'Currently ongoing'
    ],
    [
        'label' => 'Items at FaMO',
        'value' => (int) $counts['in_custody'],
        'icon' => 'bi-box-seam',
        'color' => 'blue',
        'description' => 'Currently stored items'
    ],
    [
        'label' => 'Resolved Reports',
        'value' => (int) $counts['resolved'],
        'icon' => 'bi-check-circle',
        'color' => 'green',
        'description' => 'Successfully resolved'
    ]
];

$typeCounts = ['Lost' => (int) $counts['lost'], 'Found' => (int) $counts['found']];

$typeTotal = max(1, $typeCounts['Lost'] + $typeCounts['Found']);
$lostPercent = round($typeCounts['Lost'] / $typeTotal * 100, 2);
$foundPercent = round(100 - $lostPercent, 2);

$recentReports = [];

$recentReportRows = $pdo->query(
    "SELECT r.report_id, r.item_name, r.report_type, r.location, r.date_occurred, r.status
     FROM reports r
     ORDER BY r.report_id DESC
     LIMIT 5"
)->fetchAll();

foreach ($recentReportRows as $row) {
    $recentReports[] = [
        'id' => adminCode('RPT', $row['report_id']),
        'item' => $row['item_name'],
        'type' => $row['report_type'],
        'location' => $row['location'],
        'date' => adminDate($row['date_occurred'], 'M d, Y'),
        'status' => $row['status']
    ];
}

$recentActivities = [];

$recentActivityRows = $pdo->query(
    "SELECT activity, target_type, target_id, created_at
     FROM admin_activity_logs
     ORDER BY log_id DESC
     LIMIT 4"
)->fetchAll();

foreach ($recentActivityRows as $row) {
    $recentActivities[] = [
        'icon' => 'bi-journal-text',
        'color' => 'blue',
        'title' => $row['activity'],
        'description' => ucfirst($row['target_type']) . ' #' . $row['target_id'],
        'time' => adminDate($row['created_at'], 'M d, Y g:i A')
    ];
}

/*
|--------------------------------------------------------------------------
| SHARED LAYOUT
|--------------------------------------------------------------------------
*/

// Summary report (defaults to the last 30 days)
$dateParam = function (string $key, string $default): string {
    $value = $_GET[$key] ?? '';
    $date = is_string($value) ? DateTime::createFromFormat('!Y-m-d', $value) : false;
    return $date && $date->format('Y-m-d') === $value ? $value : $default;
};
$from = $dateParam('from', date('Y-m-d', strtotime('-29 days')));
$to = $dateParam('to', date('Y-m-d'));
if ($from > $to) [$from, $to] = [$to, $from];

$summaryStmt = $pdo->prepare('SELECT * FROM fn_report_summary(?, ?)');
$summaryStmt->execute([$from, $to]);
$summaryRows = $summaryStmt->fetchAll();

require __DIR__ . '/includes/head.php';
?>

<div class="admin-layout">

    <?php require __DIR__ . '/includes/sidebar.php'; ?>

    <div class="admin-main">

        <?php require __DIR__ . '/includes/topbar.php'; ?>

        <main class="admin-content">

            <!-- Page Introduction -->
            <section class="dashboard-intro">
                <div>
                    <h2>Overview</h2>
                    <p>Here's what's happening with your lost and found system.</p>
                </div>

                <div class="dashboard-date">
                    <i class="bi bi-calendar3"></i>
                    <?= date('F d, Y') ?>
                </div>
            </section>

            <!-- Statistics -->
            <section class="stats-grid">

                <?php foreach ($statistics as $stat): ?>

                    <?php
                    $statLabel = $stat['label'];
                    $statValue = $stat['value'];
                    $statIcon = $stat['icon'];
                    $statColor = $stat['color'];
                    $statDescription = $stat['description'];

                    require __DIR__ . '/components/stat-card.php';
                    ?>

                <?php endforeach; ?>

            </section>

            <!-- Dashboard Main Grid -->
            <section class="dashboard-grid">

                <!-- Recent Reports -->
                <div class="dashboard-panel reports-panel">

                    <div class="panel-header">
                        <div>
                            <h3>Recent Reports</h3>
                            <p>Latest lost and found submissions</p>
                        </div>

                        <a href="reports.php" class="panel-link">
                            View All <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>

                    <div class="table-responsive">
                        <table class="table admin-table align-middle">

                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th>Type</th>
                                    <th>Location</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($recentReports as $report): ?>

                                    <tr>
                                        <td>
                                            <div class="report-item-name">
                                                <strong>
                                                    <?= htmlspecialchars($report['item']) ?>
                                                </strong>
                                                <small>
                                                    <?= htmlspecialchars($report['id']) ?>
                                                </small>
                                            </div>
                                        </td>

                                        <td>
                                            <span class="report-type <?= strtolower($report['type']) ?>">
                                                <?= htmlspecialchars($report['type']) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($report['location']) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($report['date']) ?>
                                        </td>

                                        <td>
                                            <span class="status-badge <?= adminStatusClass($report['status']) ?>">
                                                <?= adminEscape(adminStatusLabel($report['status'])) ?>
                                            </span>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>
                    </div>

                </div>

                <!-- Recent Activities -->
                <div class="dashboard-panel activity-panel">

                    <div class="panel-header">
                        <div>
                            <h3>Recent Activities</h3>
                            <p>Latest administrative activities</p>
                        </div>

                        <a href="activity-logs.php" class="panel-link">
                            View All
                        </a>
                    </div>

                    <div class="activity-list">

                        <?php foreach ($recentActivities as $activity): ?>

                            <div class="activity-item">

                                <div class="activity-icon <?= htmlspecialchars($activity['color']) ?>">
                                    <i class="bi <?= htmlspecialchars($activity['icon']) ?>"></i>
                                </div>

                                <div class="activity-details">
                                    <strong>
                                        <?= htmlspecialchars($activity['title']) ?>
                                    </strong>

                                    <p>
                                        <?= htmlspecialchars($activity['description']) ?>
                                    </p>

                                    <small>
                                        <?= htmlspecialchars($activity['time']) ?>
                                    </small>
                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                </div>

            </section>

            <!-- Reports Overview -->
            <section class="dashboard-panel overview-panel">

                <div class="panel-header">
                    <div>
                        <h3>Report Overview</h3>
                        <p>Distribution of lost and found reports</p>
                    </div>
                </div>

                <div class="overview-stats">

                    <div class="overview-stat">
                        <span class="overview-dot lost-dot"></span>
                        <div>
                            <strong><?= $typeCounts['Lost'] ?></strong>
                            <small>Lost Items</small>
                        </div>
                    </div>

                    <div class="overview-stat">
                        <span class="overview-dot found-dot"></span>
                        <div>
                            <strong><?= $typeCounts['Found'] ?></strong>
                            <small>Found Items</small>
                        </div>
                    </div>

                </div>

                <div class="overview-bar progress" role="progressbar" aria-label="Lost and found report distribution">
                    <div class="overview-bar-lost progress-bar" style="width:<?= $lostPercent ?>%" aria-label="Lost reports"></div>
                    <div class="overview-bar-found progress-bar" style="width:<?= $foundPercent ?>%" aria-label="Found reports"></div>
                </div>

                <div class="overview-legend">
                    <span><i class="legend-lost"></i> Lost Reports</span>
                    <span><i class="legend-found"></i> Found Reports</span>
                </div>

            </section>

            <!-- Summary Report -->
            <section class="dashboard-panel" id="summary">

                <div class="panel-header">
                    <div>
                        <h3>Summary Report</h3>
                        <p>Reports per category by date lost or found</p>
                    </div>

                    <form method="get" action="dashboard.php#summary" class="d-flex gap-2 flex-wrap">
                        <input type="date" name="from" value="<?= $from ?>" class="form-control form-control-sm w-auto" aria-label="From date">
                        <input type="date" name="to" value="<?= $to ?>" class="form-control form-control-sm w-auto" aria-label="To date">
                        <button type="submit" class="btn btn-sm btn-outline-secondary">Generate</button>
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="table admin-table align-middle">
                        <thead>
                            <tr><th>Category</th><th>Lost</th><th>Found</th><th>Resolved</th><th>Resolution Rate</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($summaryRows as $row): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['category']) ?></td>
                                    <td><?= number_format($row['lost']) ?></td>
                                    <td><?= number_format($row['found']) ?></td>
                                    <td><?= number_format($row['resolved']) ?></td>
                                    <td><?= $row['resolution_rate'] ?>%</td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$summaryRows): ?>
                                <tr><td colspan="5" class="text-center">No reports in this date range.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </section>

        </main>

        <?php require __DIR__ . '/includes/footer.php'; ?>
