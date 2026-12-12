
<?php

$pageTitle = 'Dashboard';
$activePage = 'dashboard';

$topbarTitle = 'Dashboard';
$topbarSubtitle = 'Monitor and manage ISKONEK lost and found activities.';

/*
|--------------------------------------------------------------------------
| TEMPORARY DASHBOARD DATA
|--------------------------------------------------------------------------
| These values will eventually come from MySQL queries.
| Keep data retrieval separate from the presentation.
*/

$statistics = [
    [
        'label' => 'Total Reports',
        'value' => 248,
        'icon' => 'bi-clipboard-data',
        'color' => 'maroon',
        'description' => 'All submitted reports'
    ],
    [
        'label' => 'Pending Reports',
        'value' => 18,
        'icon' => 'bi-hourglass-split',
        'color' => 'yellow',
        'description' => 'Awaiting review'
    ],
    [
        'label' => 'Items in Custody',
        'value' => 32,
        'icon' => 'bi-box-seam',
        'color' => 'blue',
        'description' => 'Currently stored items'
    ],
    [
        'label' => 'Returned Items',
        'value' => 156,
        'icon' => 'bi-check-circle',
        'color' => 'green',
        'description' => 'Successfully claimed'
    ]
];

$recentReports = [
    [
        'id' => 'RPT-0248',
        'item' => 'Black Wireless Earbuds',
        'type' => 'Found',
        'category' => 'Electronics',
        'location' => 'Library',
        'date' => 'Dec 12, 2026',
        'status' => 'Pending'
    ],
    [
        'id' => 'RPT-0247',
        'item' => 'Student ID Holder',
        'type' => 'Lost',
        'category' => 'Personal Items',
        'location' => 'Main Building',
        'date' => 'Dec 12, 2026',
        'status' => 'Approved'
    ],
    [
        'id' => 'RPT-0246',
        'item' => 'Blue Water Bottle',
        'type' => 'Found',
        'category' => 'Accessories',
        'location' => 'NALLRC',
        'date' => 'Dec 11, 2026',
        'status' => 'Pending'
    ],
    [
        'id' => 'RPT-0245',
        'item' => 'Scientific Calculator',
        'type' => 'Lost',
        'category' => 'Electronics',
        'location' => 'Engineering Building',
        'date' => 'Dec 11, 2026',
        'status' => 'Rejected'
    ],
    [
        'id' => 'RPT-0244',
        'item' => 'Black Wallet',
        'type' => 'Found',
        'category' => 'Personal Items',
        'location' => 'Canteen',
        'date' => 'Dec 10, 2026',
        'status' => 'Approved'
    ]
];

$recentActivities = [
    [
        'icon' => 'bi-check-circle-fill',
        'color' => 'green',
        'title' => 'Report approved',
        'description' => 'Student ID Holder was approved.',
        'time' => '10 minutes ago'
    ],
    [
        'icon' => 'bi-plus-circle-fill',
        'color' => 'blue',
        'title' => 'New report submitted',
        'description' => 'Black Wireless Earbuds reported found.',
        'time' => '35 minutes ago'
    ],
    [
        'icon' => 'bi-box-seam',
        'color' => 'maroon',
        'title' => 'Item received',
        'description' => 'A water bottle was added to custody.',
        'time' => '1 hour ago'
    ],
    [
        'icon' => 'bi-x-circle-fill',
        'color' => 'red',
        'title' => 'Report rejected',
        'description' => 'Scientific Calculator report was rejected.',
        'time' => '2 hours ago'
    ]
];

/*
|--------------------------------------------------------------------------
| SHARED LAYOUT
|--------------------------------------------------------------------------
*/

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
                                            <span class="status-badge <?= strtolower($report['status']) ?>">
                                                <?= htmlspecialchars($report['status']) ?>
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
                            <strong>112</strong>
                            <small>Lost Items</small>
                        </div>
                    </div>

                    <div class="overview-stat">
                        <span class="overview-dot found-dot"></span>
                        <div>
                            <strong>136</strong>
                            <small>Found Items</small>
                        </div>
                    </div>

                </div>

                <div class="overview-bar progress" role="progressbar" aria-label="Lost and found report distribution">
                    <div class="overview-bar-lost progress-bar" style="width:45.16%" aria-label="Lost reports"></div>
                    <div class="overview-bar-found progress-bar" style="width:54.84%" aria-label="Found reports"></div>
                </div>

                <div class="overview-legend">
                    <span><i class="legend-lost"></i> Lost Reports</span>
                    <span><i class="legend-found"></i> Found Reports</span>
                </div>

            </section>

        </main>

        <?php require __DIR__ . '/includes/footer.php'; ?>
