
<?php

// ==========================================
// HISTORY & ARCHIVE MANAGEMENT
// ==========================================

$pageTitle = 'History & Archive';
$activePage = 'history';

// ==========================================
// SAMPLE HISTORY RECORDS
// Future database table: report_history
// ==========================================

$historyRecords = [

    [
        'report_id' => 'RPT-0238',
        'item_name' => 'Black Leather Wallet',
        'type' => 'Lost',
        'category' => 'Personal Belongings',
        'location' => 'PUP Main Building',
        'date_reported' => '2026-11-20',
        'date_resolved' => '2026-11-25',
        'reporter' => 'John Michael Santos',
        'status' => 'Resolved',
        'handled_by' => 'Admin Staff',
        'remarks' => 'Item successfully returned to its owner.'
    ],

    [
        'report_id' => 'RPT-0236',
        'item_name' => 'Blue Water Bottle',
        'type' => 'Found',
        'category' => 'Personal Belongings',
        'location' => 'Library',
        'date_reported' => '2026-11-18',
        'date_resolved' => '2026-11-23',
        'reporter' => 'Maria Clara Reyes',
        'status' => 'Claimed',
        'handled_by' => 'Admin Staff',
        'remarks' => 'Verified claimant and released the item.'
    ],

    [
        'report_id' => 'RPT-0233',
        'item_name' => 'Black Laptop Charger',
        'type' => 'Lost',
        'category' => 'Electronics',
        'location' => 'Engineering Building',
        'date_reported' => '2026-11-12',
        'date_resolved' => '2026-11-19',
        'reporter' => 'Mark Anthony Cruz',
        'status' => 'Resolved',
        'handled_by' => 'Office Staff',
        'remarks' => 'Lost item was recovered.'
    ],

    [
        'report_id' => 'RPT-0229',
        'item_name' => 'Student Umbrella',
        'type' => 'Found',
        'category' => 'Personal Belongings',
        'location' => 'Canteen',
        'date_reported' => '2026-11-08',
        'date_resolved' => '2026-11-15',
        'reporter' => 'Angela Mae Garcia',
        'status' => 'Claimed',
        'handled_by' => 'Admin Staff',
        'remarks' => 'Item successfully claimed.'
    ],

    [
        'report_id' => 'RPT-0225',
        'item_name' => 'USB Flash Drive',
        'type' => 'Lost',
        'category' => 'Electronics',
        'location' => 'Computer Laboratory',
        'date_reported' => '2026-11-01',
        'date_resolved' => '2026-11-06',
        'reporter' => 'Daniel Lopez',
        'status' => 'Resolved',
        'handled_by' => 'Office Staff',
        'remarks' => 'Item returned to the reporting student.'
    ]

];


// ==========================================
// SAMPLE ARCHIVED RECORDS
// Future database table: archived_reports
// ==========================================

$archivedRecords = [

    [
        'report_id' => 'RPT-0218',
        'item_name' => 'Red Pencil Case',
        'type' => 'Lost',
        'category' => 'School Supplies',
        'location' => 'Classroom 204',
        'date_reported' => '2026-10-15',
        'date_archived' => '2026-11-01',
        'reporter' => 'Patrick Mendoza',
        'status' => 'Archived',
        'handled_by' => 'Admin Staff',
        'remarks' => 'Archived after administrative review.'
    ],

    [
        'report_id' => 'RPT-0215',
        'item_name' => 'White Earphones',
        'type' => 'Found',
        'category' => 'Electronics',
        'location' => 'University Gym',
        'date_reported' => '2026-10-10',
        'date_archived' => '2026-10-28',
        'reporter' => 'Sofia Ramirez',
        'status' => 'Archived',
        'handled_by' => 'Office Staff',
        'remarks' => 'Record retained for reference.'
    ],

    [
        'report_id' => 'RPT-0209',
        'item_name' => 'Gray Backpack',
        'type' => 'Lost',
        'category' => 'Bags',
        'location' => 'PUP Main Building',
        'date_reported' => '2026-09-28',
        'date_archived' => '2026-10-20',
        'reporter' => 'Kevin Flores',
        'status' => 'Archived',
        'handled_by' => 'Admin Staff',
        'remarks' => 'Report archived after review.'
    ]

];


// ==========================================
// HELPER FUNCTIONS
// ==========================================

function historyEscape($value)
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function historyFormatDate($date)
{
    if (empty($date)) {
        return '-';
    }

    return date('M d, Y', strtotime($date));
}


// ==========================================
// VIEW AND FILTERS
// ==========================================

$currentView = $_GET['view'] ?? 'history';

if (!in_array($currentView, ['history', 'archive'], true)) {
    $currentView = 'history';
}

$records = $currentView === 'archive'
    ? $archivedRecords
    : $historyRecords;

$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$categoryFilter = trim($_GET['category'] ?? '');
$dateField = $_GET['date_field'] ?? ($currentView === 'archive' ? 'date_archived' : 'date_resolved');
$allowedDateFields = $currentView === 'archive' ? ['date_reported', 'date_archived'] : ['date_reported', 'date_resolved'];
if (!in_array($dateField, $allowedDateFields, true)) { $dateField = $allowedDateFields[1]; }
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo = trim($_GET['date_to'] ?? '');


// ==========================================
// FILTER RECORDS
// ==========================================

$filteredRecords = array_filter($records, function ($record) use (
    $search, $statusFilter, $categoryFilter, $dateField, $dateFrom, $dateTo
) {
    $searchableText = implode(' ', [
        $record['report_id'] ?? '', $record['item_name'] ?? '',
        $record['reporter'] ?? '', $record['location'] ?? ''
    ]);
    $matchesSearch = $search === '' || stripos($searchableText, $search) !== false;
    $matchesStatus = $statusFilter === '' || ($record['status'] ?? '') === $statusFilter;
    $matchesCategory = $categoryFilter === '' || ($record['category'] ?? '') === $categoryFilter;
    $recordDate = $record[$dateField] ?? '';
    $matchesFrom = $dateFrom === '' || ($recordDate !== '' && $recordDate >= $dateFrom);
    $matchesTo = $dateTo === '' || ($recordDate !== '' && $recordDate <= $dateTo);
    return $matchesSearch && $matchesStatus && $matchesCategory && $matchesFrom && $matchesTo;
});


// ==========================================
// SUMMARY COUNTS
// ==========================================

$totalHistory = count($historyRecords);
$totalArchived = count($archivedRecords);
$totalClaimed = count(array_filter($historyRecords, fn($record) =>
    $record['status'] === 'Claimed'
));
$totalResolved = count(array_filter($historyRecords, fn($record) =>
    $record['status'] === 'Resolved'
));


// ==========================================
// PAGE LAYOUT
// ==========================================

require __DIR__ . '/includes/head.php';

?>

<div class="admin-layout">

    <?php require __DIR__ . '/includes/sidebar.php'; ?>

    <div class="admin-main">

        <?php require __DIR__ . '/includes/topbar.php'; ?>

        <main class="admin-content">

            <!-- PAGE HEADER -->
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">

                <div>
                    <h4 class="fw-bold mb-1">History & Archive</h4>
                    <p class="text-muted mb-0">
                        Review previously handled and archived lost and found reports.
                    </p>
                </div>

            </div>


            <!-- SUMMARY CARDS -->
            <div class="row g-3 mb-4">

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted small mb-1">Total History</p>
                                    <h3 class="fw-bold mb-0">
                                        <?= $totalHistory ?>
                                    </h3>
                                </div>
                                <div class="rounded-3 bg-primary-subtle text-primary p-3">
                                    <i class="bi bi-clock-history fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>


                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted small mb-1">Claimed Items</p>
                                    <h3 class="fw-bold mb-0">
                                        <?= $totalClaimed ?>
                                    </h3>
                                </div>
                                <div class="rounded-3 bg-success-subtle text-success p-3">
                                    <i class="bi bi-box-seam fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>


                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted small mb-1">Resolved Reports</p>
                                    <h3 class="fw-bold mb-0">
                                        <?= $totalResolved ?>
                                    </h3>
                                </div>
                                <div class="rounded-3 bg-info-subtle text-info p-3">
                                    <i class="bi bi-check-circle fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>


                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted small mb-1">Archived Records</p>
                                    <h3 class="fw-bold mb-0">
                                        <?= $totalArchived ?>
                                    </h3>
                                </div>
                                <div class="rounded-3 bg-secondary-subtle text-secondary p-3">
                                    <i class="bi bi-archive fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>


            <!-- HISTORY / ARCHIVE TABS -->
            <div class="card border-0 shadow-sm">

                <div class="card-header bg-white border-bottom p-3">

                    <div class="d-flex flex-column flex-md-row justify-content-between gap-3">

                        <ul class="nav nav-pills gap-2">

                            <li class="nav-item">
                                <a
                                    href="?view=history"
                                    class="nav-link <?= $currentView === 'history' ? 'active' : 'text-muted' ?>"
                                >
                                    <i class="bi bi-clock-history me-1"></i>
                                    History
                                </a>
                            </li>

                            <li class="nav-item">
                                <a
                                    href="?view=archive"
                                    class="nav-link <?= $currentView === 'archive' ? 'active' : 'text-muted' ?>"
                                >
                                    <i class="bi bi-archive me-1"></i>
                                    Archive
                                </a>
                            </li>

                        </ul>

                        <span class="badge bg-light text-dark border align-self-start">
                            <?= count($filteredRecords) ?> Records
                        </span>

                    </div>

                </div>


                <!-- SEARCH AND FILTERS -->
                <div class="card-body border-bottom">

                    <form method="GET" class="row g-2 align-items-end">

                        <input
                            type="hidden"
                            name="view"
                            value="<?= historyEscape($currentView) ?>"
                        >

                        <div class="col-12 col-lg-5">

                            <label class="form-label small fw-semibold">
                                Search Records
                            </label>

                            <input
                                type="search"
                                name="search"
                                class="form-control"
                                placeholder="Search ID, item, reporter, or location..."
                                value="<?= historyEscape($search) ?>"
                            >

                        </div>


                        <div class="col-12 col-sm-6 col-lg-3">

                            <label class="form-label small fw-semibold">
                                Category
                            </label>

                            <select name="category" class="form-select">

                                <option value="">All Categories</option>

                                <?php
                                $categories = [
                                    'Electronics',
                                    'Personal Belongings',
                                    'Identification',
                                    'School Supplies',
                                    'Bags',
                                    'Accessories',
                                    'Others'
                                ];

                                foreach ($categories as $category):
                                ?>

                                    <option
                                        value="<?= historyEscape($category) ?>"
                                        <?= $categoryFilter === $category ? 'selected' : '' ?>
                                    >
                                        <?= historyEscape($category) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <div class="col-12 col-sm-6 col-lg-2">

                            <label class="form-label small fw-semibold">
                                Status
                            </label>

                            <select name="status" class="form-select">

                                <option value="">All Statuses</option>

                                <?php if ($currentView === 'history'): ?>

                                    <option value="Claimed" <?= $statusFilter === 'Claimed' ? 'selected' : '' ?>>
                                        Claimed
                                    </option>

                                    <option value="Resolved" <?= $statusFilter === 'Resolved' ? 'selected' : '' ?>>
                                        Resolved
                                    </option>

                                <?php else: ?>

                                    <option value="Archived" <?= $statusFilter === 'Archived' ? 'selected' : '' ?>>
                                        Archived
                                    </option>

                                <?php endif; ?>

                            </select>

                        </div>


                        <div class="col-12 col-sm-6 col-lg-2">
                            <label class="form-label small fw-semibold" for="historyDateFrom">Date From</label>
                            <input type="date" id="historyDateFrom" name="date_from" class="form-control" value="<?= historyEscape($dateFrom) ?>">
                        </div>

                        <div class="col-12 col-sm-6 col-lg-2">
                            <label class="form-label small fw-semibold" for="historyDateTo">Date To</label>
                            <input type="date" id="historyDateTo" name="date_to" class="form-control" value="<?= historyEscape($dateTo) ?>">
                        </div>

                        <div class="col-12 col-sm-6 col-lg-2">
                            <label class="form-label small fw-semibold" for="historyDateField">Date Type</label>
                            <select id="historyDateField" name="date_field" class="form-select">
                                <option value="date_reported" <?= $dateField === 'date_reported' ? 'selected' : '' ?>>Date Reported</option>
                                <option value="<?= $currentView === 'archive' ? 'date_archived' : 'date_resolved' ?>" <?= $dateField === ($currentView === 'archive' ? 'date_archived' : 'date_resolved') ? 'selected' : '' ?>><?= $currentView === 'archive' ? 'Date Archived' : 'Date Handled' ?></option>
                            </select>
                        </div>

                        <div class="col-12 col-lg-2 d-flex gap-2">

                            <button type="submit" class="btn btn-danger flex-grow-1">
                                <i class="bi bi-search me-1"></i>
                                Filter
                            </button>

                            <a
                                href="?view=<?= historyEscape($currentView) ?>"
                                class="btn btn-outline-secondary"
                                title="Reset filters"
                            >
                                <i class="bi bi-arrow-counterclockwise"></i>
                            </a>

                        </div>

                    </form>

                </div>


                <!-- RECORDS TABLE -->
                <div class="card-body p-0">

                    <div class="table-responsive">

                        <table class="table table-hover align-middle mb-0">

                            <thead class="table-light">

                                <tr>
                                    <th class="px-3">Report ID</th>
                                    <th>Item Details</th>
                                    <th>Type</th>
                                    <th>Reporter</th>
                                    <th>Date Handled</th>
                                    <th>Status</th>
                                    <th class="text-center">Action</th>
                                </tr>

                            </thead>


                            <tbody>

                                <?php if (empty($filteredRecords)): ?>

                                    <tr>
                                        <td colspan="7" class="text-center py-5">

                                            <i class="bi bi-folder2-open fs-1 text-muted d-block mb-2"></i>

                                            <h6 class="fw-semibold mb-1">
                                                No records found
                                            </h6>

                                            <small class="text-muted">
                                                Try adjusting your search or filters.
                                            </small>

                                        </td>
                                    </tr>

                                <?php else: ?>

                                    <?php foreach ($filteredRecords as $record): ?>

                                        <tr>

                                            <td class="px-3">
                                                <span class="fw-semibold text-danger">
                                                    <?= historyEscape($record['report_id']) ?>
                                                </span>
                                            </td>


                                            <td>
                                                <div class="fw-semibold">
                                                    <?= historyEscape($record['item_name']) ?>
                                                </div>

                                                <small class="text-muted">
                                                    <?= historyEscape($record['category']) ?>
                                                </small>
                                            </td>


                                            <td>
                                                <span class="badge <?= $record['type'] === 'Lost' ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' ?>">
                                                    <?= historyEscape($record['type']) ?>
                                                </span>
                                            </td>


                                            <td>
                                                <?= historyEscape($record['reporter']) ?>
                                            </td>


                                            <td>
                                                <?= historyFormatDate(
                                                    $currentView === 'archive'
                                                        ? $record['date_archived']
                                                        : $record['date_resolved']
                                                ) ?>
                                            </td>


                                            <td>

                                                <?php if ($record['status'] === 'Claimed'): ?>

                                                    <span class="badge bg-success-subtle text-success">
                                                        Claimed
                                                    </span>

                                                <?php elseif ($record['status'] === 'Resolved'): ?>

                                                    <span class="badge bg-primary-subtle text-primary">
                                                        Resolved
                                                    </span>

                                                <?php else: ?>

                                                    <span class="badge bg-secondary-subtle text-secondary">
                                                        Archived
                                                    </span>

                                                <?php endif; ?>

                                            </td>


                                            
<td class="text-center">
    <div class="d-flex justify-content-center gap-1">

        <!-- VIEW RECORD -->
        <button
            type="button"
            class="btn btn-sm btn-outline-secondary"
            data-bs-toggle="modal"
            data-bs-target="#historyDetailsModal"
            data-report-id="<?= historyEscape($record['report_id']) ?>"
            data-item-name="<?= historyEscape($record['item_name']) ?>"
            data-type="<?= historyEscape($record['type']) ?>"
            data-category="<?= historyEscape($record['category']) ?>"
            data-location="<?= historyEscape($record['location']) ?>"
            data-reporter="<?= historyEscape($record['reporter']) ?>"
            data-date-reported="<?= historyEscape($record['date_reported']) ?>"
            data-date-handled="<?= historyEscape(
                $currentView === 'archive'
                    ? $record['date_archived']
                    : $record['date_resolved']
            ) ?>"
            data-status="<?= historyEscape($record['status']) ?>"
            data-handled-by="<?= historyEscape($record['handled_by']) ?>"
            data-remarks="<?= historyEscape($record['remarks']) ?>"
        >
            <i class="bi bi-eye"></i>
        </button>

        <?php if ($currentView === 'history'): ?>

            <!-- ARCHIVE -->
            <button
                type="button"
                class="btn btn-sm btn-outline-warning archive-history-btn"
                title="Archive Record"
            >
                <i class="bi bi-archive"></i>
            </button>

        <?php else: ?>

            <!-- RESTORE -->
            <button
                type="button"
                class="btn btn-sm btn-outline-success restore-history-btn"
                title="Restore Record"
            >
                <i class="bi bi-arrow-counterclockwise"></i>
            </button>

        <?php endif; ?>

    </div>
</td>


                                        </tr>

                                    <?php endforeach; ?>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </div>


                <!-- TABLE FOOTER -->
                <div class="card-footer bg-white py-3">

                    <small class="text-muted">
                        Showing <?= count($filteredRecords) ?>
                        <?= count($filteredRecords) === 1 ? 'record' : 'records' ?>
                    </small>

                </div>

            </div>

        </main>


        <!-- HISTORY DETAILS MODAL -->
        <?php require __DIR__ . '/components/history-details-modal.php'; ?>
<?php require __DIR__ . '/components/archive-confirmation-modal.php'; ?>

        <?php require __DIR__ . '/includes/footer.php'; ?>
