<?php

$pageTitle = 'Report Management';
$activePage = 'reports';

$topbarTitle = 'Report Management';
$topbarSubtitle = 'Monitor, update, and manage all Lost and Found reports.';

// --------------------------------------------------
// SAMPLE REPORT DATA
// This array will eventually be replaced with MySQL.
// --------------------------------------------------

$reports = [
    [
        'id' => 'RPT-0248',
        'item' => 'Black Leather Wallet',
        'type' => 'Lost',
        'category' => 'Personal Belongings',
        'location' => 'Main Building',
        'date' => '2026-12-12',
        'reporter' => 'Juan Dela Cruz',
        'status' => 'Active',

        'description' => 'A black leather wallet containing a student ID and several cards.',
        'contact' => 'juan@example.com',
        'image' => ''
    ],
    [
        'id' => 'RPT-0247',
        'item' => 'White Wireless Earbuds',
        'type' => 'Found',
        'category' => 'Electronics',
        'location' => 'Library',
        'date' => '2026-12-11',
        'reporter' => 'Maria Santos',
        'status' => 'In Custody',
        // Additional report information
        'description' => 'A black leather wallet containing a student ID and several cards.',
        'contact' => 'juan@example.com',
        'image' => ''
    ],
    [
        'id' => 'RPT-0246',
        'item' => 'Blue Water Bottle',
        'type' => 'Lost',
        'category' => 'Personal Belongings',
        'location' => 'Gymnasium',
        'date' => '2026-12-10',
        'reporter' => 'Pedro Reyes',
        'status' => 'Resolved',
        // Additional report information
        'description' => 'A black leather wallet containing a student ID and several cards.',
        'contact' => 'juan@example.com',
        'image' => ''
    ],
    [
        'id' => 'RPT-0245',
        'item' => 'Student ID',
        'type' => 'Found',
        'category' => 'Identification',
        'location' => 'Cafeteria',
        'date' => '2026-12-09',
        'reporter' => 'Ana Garcia',
        'status' => 'Active'
    ],
    [
        'id' => 'RPT-0244',
        'item' => 'Silver Wristwatch',
        'type' => 'Lost',
        'category' => 'Accessories',
        'location' => 'Engineering Building',
        'date' => '2026-12-08',
        'reporter' => 'Mark Villanueva',
        'status' => 'Archived'
    ],
    [
        'id' => 'RPT-0243',
        'item' => 'Black Umbrella',
        'type' => 'Found',
        'category' => 'Personal Belongings',
        'location' => 'Covered Court',
        'date' => '2026-12-07',
        'reporter' => 'Angela Cruz',
        'status' => 'In Custody'
    ],
    [
        'id' => 'RPT-0242',
        'item' => 'Calculator',
        'type' => 'Lost',
        'category' => 'School Supplies',
        'location' => 'Room 204',
        'date' => '2026-12-06',
        'reporter' => 'John Mendoza',
        'status' => 'Resolved'
    ],
    [
        'id' => 'RPT-0241',
        'item' => 'Blue Backpack',
        'type' => 'Found',
        'category' => 'Bags',
        'location' => 'Student Center',
        'date' => '2026-12-05',
        'reporter' => 'Carlo Ramos',
        'status' => 'Active'
    ],
];

// --------------------------------------------------
// STATISTICS
// --------------------------------------------------

$totalReports = count($reports);

$activeReports = count(array_filter(
    $reports,
    fn($report) => $report['status'] === 'Active'
));

$inCustodyReports = count(array_filter(
    $reports,
    fn($report) => $report['status'] === 'In Custody'
));

$resolvedReports = count(array_filter(
    $reports,
    fn($report) => $report['status'] === 'Resolved'
));

$archivedReports = count(array_filter(
    $reports,
    fn($report) => $report['status'] === 'Archived'
));

// --------------------------------------------------
// SEARCH AND FILTERS
// --------------------------------------------------

$search = trim($_GET['search'] ?? '');
$typeFilter = $_GET['type'] ?? 'All';
$statusFilter = $_GET['status'] ?? 'All';

$filteredReports = array_filter($reports, function ($report) use (
    $search,
    $typeFilter,
    $statusFilter
) {

    $matchesSearch = true;

    if ($search !== '') {
        $searchableText = implode(' ', [
            $report['id'],
            $report['item'],
            $report['category'],
            $report['location'],
            $report['reporter']
        ]);

        $matchesSearch = stripos($searchableText, $search) !== false;
    }

    $matchesType = $typeFilter === 'All'
        || $report['type'] === $typeFilter;

    $matchesStatus = $statusFilter === 'All'
        || $report['status'] === $statusFilter;

    return $matchesSearch && $matchesType && $matchesStatus;
});

$filteredReports = array_values($filteredReports);

// --------------------------------------------------
// HELPER
// --------------------------------------------------

function escapeOutput($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function getStatusClass($status)
{
    return match ($status) {
        'Active' => 'active',
        'In Custody' => 'in-custody',
        'Resolved' => 'resolved',
        'Archived' => 'archived',
        default => ''
    };
}

require __DIR__ . '/includes/head.php';

?>

<div class="admin-layout">

    <?php require __DIR__ . '/includes/sidebar.php'; ?>

    <div class="admin-main">

        <?php require __DIR__ . '/includes/topbar.php'; ?>

        <main class="admin-content">

            <!-- PAGE INTRODUCTION -->
            <div class="dashboard-intro">
                <div>
                    <h2>All Reports</h2>
                    <p>View and manage all submitted Lost and Found reports.</p>
                </div>
            </div>

            <!-- STATISTICS -->
            <div class="stats-grid">

                <div class="stat-card">
                    <div class="stat-card-top">
                        <div>
                            <span class="stat-label">Total Reports</span>
                            <h3 class="stat-value"><?= $totalReports ?></h3>
                        </div>
                        <div class="stat-icon stat-icon-maroon">
                            <i class="bi bi-file-earmark-text"></i>
                        </div>
                    </div>
                    <div class="stat-card-bottom">
                        <span class="stat-description">All submitted reports</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-card-top">
                        <div>
                            <span class="stat-label">Active Reports</span>
                            <h3 class="stat-value"><?= $activeReports ?></h3>
                        </div>
                        <div class="stat-icon stat-icon-blue">
                            <i class="bi bi-activity"></i>
                        </div>
                    </div>
                    <div class="stat-card-bottom">
                        <span class="stat-description">Currently ongoing</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-card-top">
                        <div>
                            <span class="stat-label">In Custody</span>
                            <h3 class="stat-value"><?= $inCustodyReports ?></h3>
                        </div>
                        <div class="stat-icon stat-icon-yellow">
                            <i class="bi bi-box-seam"></i>
                        </div>
                    </div>
                    <div class="stat-card-bottom">
                        <span class="stat-description">Items held by the university</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-card-top">
                        <div>
                            <span class="stat-label">Resolved Reports</span>
                            <h3 class="stat-value"><?= $resolvedReports ?></h3>
                        </div>
                        <div class="stat-icon stat-icon-green">
                            <i class="bi bi-check-circle"></i>
                        </div>
                    </div>
                    <div class="stat-card-bottom">
                        <span class="stat-description">Successfully resolved</span>
                    </div>
                </div>

            </div>

            <!-- REPORT MANAGEMENT PANEL -->
            <div class="dashboard-panel reports-management-panel">

                <div class="panel-header">
                    <div>
                        <h3>Report Records</h3>
                        <p>Manage submitted Lost and Found reports.</p>
                    </div>

                    <span class="reports-count">
                        <?= count($filteredReports) ?> of <?= $totalReports ?> reports
                    </span>
                </div>

                <!-- SEARCH AND FILTERS -->
                <form method="GET" action="reports.php" class="reports-filter-form">

                    <div class="reports-search">
                        <i class="bi bi-search"></i>
                        <input
                            type="search"
                            name="search"
                            placeholder="Search ID, item, location, or reporter..."
                            value="<?= escapeOutput($search) ?>">
                    </div>

                    <div class="reports-filter">

                        <select name="type" class="form-select">
                            <option value="All" <?= $typeFilter === 'All' ? 'selected' : '' ?>>
                                All Types
                            </option>
                            <option value="Lost" <?= $typeFilter === 'Lost' ? 'selected' : '' ?>>
                                Lost
                            </option>
                            <option value="Found" <?= $typeFilter === 'Found' ? 'selected' : '' ?>>
                                Found
                            </option>
                        </select>

                        <select name="status" class="form-select">
                            <option value="All" <?= $statusFilter === 'All' ? 'selected' : '' ?>>
                                All Statuses
                            </option>
                            <option value="Active" <?= $statusFilter === 'Active' ? 'selected' : '' ?>>
                                Active
                            </option>
                            <option value="In Custody" <?= $statusFilter === 'In Custody' ? 'selected' : '' ?>>
                                In Custody
                            </option>
                            <option value="Resolved" <?= $statusFilter === 'Resolved' ? 'selected' : '' ?>>
                                Resolved
                            </option>
                            <option value="Archived" <?= $statusFilter === 'Archived' ? 'selected' : '' ?>>
                                Archived
                            </option>
                        </select>

                        <button type="submit" class="btn btn-maroon">
                            <i class="bi bi-funnel me-1"></i>
                            Apply
                        </button>

                        <a href="reports.php" class="btn btn-light border">
                            Reset
                        </a>

                    </div>

                </form>

                <!-- REPORTS TABLE -->
                <div class="table-responsive">

                    <table class="table admin-table align-middle">

                        <thead>
                            <tr>
                                <th>Report ID</th>
                                <th>Item Details</th>
                                <th>Type</th>
                                <th>Location</th>
                                <th>Date Reported</th>
                                <th>Reporter</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (empty($filteredReports)): ?>

                                <tr>
                                    <td colspan="7" class="text-center py-5">
                                        <div class="empty-reports">
                                            <i class="bi bi-folder2-open"></i>
                                            <h5>No reports found</h5>
                                            <p>Try changing your search or filter settings.</p>
                                        </div>
                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($filteredReports as $report): ?>

                                    <tr>

                                        <td>
                                            <span class="report-id">
                                                <?= escapeOutput($report['id']) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <div class="report-item-name">
                                                <?= escapeOutput($report['item']) ?>
                                            </div>
                                            <small class="text-muted">
                                                <?= escapeOutput($report['category']) ?>
                                            </small>
                                        </td>

                                        <td>
                                            <span class="report-type <?= strtolower($report['type']) ?>">
                                                <?= escapeOutput($report['type']) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <?= escapeOutput($report['location']) ?>
                                        </td>

                                        <td>
                                            <?= date('M d, Y', strtotime($report['date'])) ?>
                                        </td>

                                        <td>
                                            <?= escapeOutput($report['reporter']) ?>
                                        </td>


<td>
    <span class="status-badge <?= getStatusClass($report['status']) ?> report-status-badge">
        <?= escapeOutput($report['status']) ?>
    </span>
</td>


                                        <td>
                                            <div class="d-flex align-items-center gap-1">

                                                <!-- VIEW BUTTON -->
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-light border view-report-btn"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#reportDetailsModal"

                                                    data-id="<?= escapeOutput($report['id']) ?>"
                                                    data-item="<?= escapeOutput($report['item']) ?>"
                                                    data-type="<?= escapeOutput($report['type']) ?>"
                                                    data-category="<?= escapeOutput($report['category']) ?>"
                                                    data-location="<?= escapeOutput($report['location']) ?>"
                                                    data-date="<?= escapeOutput($report['date']) ?>"
                                                    data-reporter="<?= escapeOutput($report['reporter']) ?>"
                                                    data-status="<?= escapeOutput($report['status']) ?>"
                                                    data-description="<?= escapeOutput($report['description'] ?? '') ?>"
                                                    data-contact="<?= escapeOutput($report['contact'] ?? '') ?>"
                                                    data-image="<?= escapeOutput($report['image'] ?? '') ?>">
                                                    <i class="bi bi-eye"></i>
                                                </button>

                                                <!-- EDIT BUTTON -->
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-light border edit-report-btn"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editReportModal"

                                                    data-id="<?= escapeOutput($report['id']) ?>"
                                                    data-item="<?= escapeOutput($report['item']) ?>"
                                                    data-category="<?= escapeOutput($report['category']) ?>"
                                                    data-location="<?= escapeOutput($report['location']) ?>"
                                                    data-date="<?= escapeOutput($report['date']) ?>"
                                                    data-reporter="<?= escapeOutput($report['reporter']) ?>"
                                                    data-description="<?= escapeOutput($report['description'] ?? '') ?>"
                                                    data-contact="<?= escapeOutput($report['contact'] ?? '') ?>"
                                                    data-image="<?= escapeOutput($report['image'] ?? '') ?>">
                                                    <i class="bi bi-pencil"></i>
                                                </button>


                                                <!-- UPDATE STATUS BUTTON -->
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-light border update-status-btn"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#updateStatusModal"
                                                    data-id="<?= escapeOutput($report['id']) ?>"
                                                    data-status="<?= escapeOutput($report['status']) ?>"
                                                    title="Update Status">
                                                    <i class="bi bi-arrow-repeat"></i>
                                                </button>


                                            </div>
                                        </td>


                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </main>


        <?php require __DIR__ . '/components/report-details-modal.php'; ?>
        <?php require __DIR__ . '/components/edit-report-modal.php'; ?>
        <?php require __DIR__ . '/components/update-status-modal.php'; ?>
        <?php require __DIR__ . '/includes/footer.php'; ?>

    </div>

</div>