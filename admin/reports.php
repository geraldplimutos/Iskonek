
<?php

$pageTitle = 'Report Management';
$activePage = 'reports';

$topbarTitle = 'Report Management';
$topbarSubtitle = 'Monitor, update, and manage all Lost and Found reports.';

// ==========================================
// SAMPLE REPORT DATA
// Future database table: reports
// ==========================================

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
        'description' => 'A pair of white wireless earbuds found inside the library.',
        'contact' => 'maria@example.com',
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
        'description' => 'A blue reusable water bottle.',
        'contact' => 'pedro@example.com',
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
        'status' => 'Active',
        'description' => 'A student identification card found near the cafeteria.',
        'contact' => 'ana@example.com',
        'image' => ''
    ],
    [
        'id' => 'RPT-0244',
        'item' => 'Silver Wristwatch',
        'type' => 'Lost',
        'category' => 'Accessories',
        'location' => 'Engineering Building',
        'date' => '2026-12-08',
        'reporter' => 'Mark Villanueva',
        'status' => 'Archived',
        'description' => 'A silver wristwatch.',
        'contact' => 'mark@example.com',
        'image' => ''
    ],
    [
        'id' => 'RPT-0243',
        'item' => 'Black Umbrella',
        'type' => 'Found',
        'category' => 'Personal Belongings',
        'location' => 'Covered Court',
        'date' => '2026-12-07',
        'reporter' => 'Angela Cruz',
        'status' => 'In Custody',
        'description' => 'A black folding umbrella.',
        'contact' => 'angela@example.com',
        'image' => ''
    ],
    [
        'id' => 'RPT-0242',
        'item' => 'Calculator',
        'type' => 'Lost',
        'category' => 'School Supplies',
        'location' => 'Room 204',
        'date' => '2026-12-06',
        'reporter' => 'John Mendoza',
        'status' => 'Resolved',
        'description' => 'A scientific calculator.',
        'contact' => 'john@example.com',
        'image' => ''
    ],
    [
        'id' => 'RPT-0241',
        'item' => 'Blue Backpack',
        'type' => 'Found',
        'category' => 'Bags',
        'location' => 'Student Center',
        'date' => '2026-12-05',
        'reporter' => 'Carlo Ramos',
        'status' => 'Active',
        'description' => 'A blue backpack found at the student center.',
        'contact' => 'carlo@example.com',
        'image' => ''
    ],
];

// ==========================================
// HELPER FUNCTIONS
// ==========================================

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

// ==========================================
// STATISTICS
// ==========================================

$totalReports = count($reports);

$statusCounts = [
    'Active' => 0,
    'In Custody' => 0,
    'Resolved' => 0,
    'Archived' => 0
];

foreach ($reports as $report) {
    if (isset($statusCounts[$report['status']])) {
        $statusCounts[$report['status']]++;
    }
}

$activeReports = $statusCounts['Active'];
$inCustodyReports = $statusCounts['In Custody'];
$resolvedReports = $statusCounts['Resolved'];
$archivedReports = $statusCounts['Archived'];

// ==========================================
// SEARCH AND FILTERS
// ==========================================

$search = trim($_GET['search'] ?? '');
$typeFilter = $_GET['type'] ?? 'All';
$statusFilter = $_GET['status'] ?? 'All';

$allowedTypes = ['All', 'Lost', 'Found'];
$allowedStatuses = ['All', 'Active', 'In Custody', 'Resolved', 'Archived'];

if (!in_array($typeFilter, $allowedTypes, true)) {
    $typeFilter = 'All';
}

if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = 'All';
}

$filteredReports = array_values(array_filter(
    $reports,
    function ($report) use ($search, $typeFilter, $statusFilter) {

        $searchableText = implode(' ', [
            $report['id'],
            $report['item'],
            $report['category'],
            $report['location'],
            $report['reporter']
        ]);

        $matchesSearch = $search === ''
            || stripos($searchableText, $search) !== false;

        $matchesType = $typeFilter === 'All'
            || $report['type'] === $typeFilter;

        $matchesStatus = $statusFilter === 'All'
            || $report['status'] === $statusFilter;

        return $matchesSearch && $matchesType && $matchesStatus;
    }
));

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
                            <h3 class="stat-value" id="totalReportsCount">
                                <?= $totalReports ?>
                            </h3>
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
                            <h3 class="stat-value" id="activeReportsCount">
                                <?= $activeReports ?>
                            </h3>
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
                            <h3 class="stat-value" id="inCustodyReportsCount">
                                <?= $inCustodyReports ?>
                            </h3>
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
                            <h3 class="stat-value" id="resolvedReportsCount">
                                <?= $resolvedReports ?>
                            </h3>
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

                    <span class="reports-count" id="reportsCount">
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
                            value="<?= escapeOutput($search) ?>"
                        >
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
                            <?php foreach (array_slice($allowedStatuses, 1) as $status): ?>
                                <option
                                    value="<?= escapeOutput($status) ?>"
                                    <?= $statusFilter === $status ? 'selected' : '' ?>
                                >
                                    <?= escapeOutput($status) ?>
                                </option>
                            <?php endforeach; ?>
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

                        <tbody id="reportsTableBody">

                            <?php if (empty($filteredReports)): ?>

                                <tr class="empty-reports-row">
                                    <td colspan="8" class="text-center py-5">
                                        <div class="empty-reports">
                                            <i class="bi bi-folder2-open"></i>
                                            <h5>No reports found</h5>
                                            <p>Try changing your search or filter settings.</p>
                                        </div>
                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($filteredReports as $report): ?>

                                    <tr data-report-row="<?= escapeOutput($report['id']) ?>">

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
                                            <span class="report-type <?= strtolower(escapeOutput($report['type'])) ?>">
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

                                                <!-- VIEW REPORT -->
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
                                                    data-description="<?= escapeOutput($report['description']) ?>"
                                                    data-contact="<?= escapeOutput($report['contact']) ?>"
                                                    data-image="<?= escapeOutput($report['image']) ?>"
                                                    title="View Details"
                                                >
                                                    <i class="bi bi-eye"></i>
                                                </button>

                                                <!-- EDIT REPORT -->
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-light border edit-report-btn"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editReportModal"
                                                    data-id="<?= escapeOutput($report['id']) ?>"
                                                    data-item="<?= escapeOutput($report['item']) ?>"
                                                    data-type="<?= escapeOutput($report['type']) ?>"
                                                    data-category="<?= escapeOutput($report['category']) ?>"
                                                    data-location="<?= escapeOutput($report['location']) ?>"
                                                    data-date="<?= escapeOutput($report['date']) ?>"
                                                    data-reporter="<?= escapeOutput($report['reporter']) ?>"
                                                    data-status="<?= escapeOutput($report['status']) ?>"
                                                    data-description="<?= escapeOutput($report['description']) ?>"
                                                    data-contact="<?= escapeOutput($report['contact']) ?>"
                                                    data-image="<?= escapeOutput($report['image']) ?>"
                                                    title="Edit Report"
                                                >
                                                    <i class="bi bi-pencil-square"></i>
                                                </button>

                                                <!-- ARCHIVE / RESTORE -->
                                                <?php if ($report['status'] === 'Archived'): ?>

                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-outline-success restore-report-btn"
                                                        data-id="<?= escapeOutput($report['id']) ?>"
                                                        data-item="<?= escapeOutput($report['item']) ?>"
                                                        title="Restore Report"
                                                    >
                                                        <i class="bi bi-arrow-counterclockwise"></i>
                                                    </button>

                                                <?php else: ?>

                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-outline-secondary archive-report-btn"
                                                        data-id="<?= escapeOutput($report['id']) ?>"
                                                        data-item="<?= escapeOutput($report['item']) ?>"
                                                        title="Archive Report"
                                                    >
                                                        <i class="bi bi-archive"></i>
                                                    </button>

                                                <?php endif; ?>

                                                <!-- DELETE REPORT -->
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-outline-danger delete-report-btn"
                                                    data-id="<?= escapeOutput($report['id']) ?>"
                                                    title="Delete Report"
                                                >
                                                    <i class="bi bi-trash"></i>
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

        <!-- MODALS -->
        <?php require __DIR__ . '/components/report-details-modal.php'; ?>
        <?php require __DIR__ . '/components/edit-report-modal.php'; ?>
        <?php require __DIR__ . '/components/archive-confirmation-modal.php'; ?>

        <?php require __DIR__ . '/includes/footer.php'; ?>
