<?php

// ==========================================
// HISTORY & ARCHIVE MANAGEMENT
// ==========================================

$pageTitle = 'History & Archive';
$activePage = 'history';
$topbarTitle = 'History & Archive';
$topbarSubtitle = 'Review previously handled and archived lost and found reports.';

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $reportId = (int) ($_POST['report_id'] ?? 0);

    if (($action === 'archive_report' || $action === 'restore_report') && $reportId > 0) {
        $error = adminArchiveReport($pdo, $reportId, $action === 'archive_report');
        $_SESSION[$error ? 'error' : 'success'] = $error ?? ($action === 'archive_report' ? 'Report archived.' : 'Report restored.');
    }

    header('Location: history.php' . (($_POST['view'] ?? '') === 'archive' ? '?view=archive' : ''));
    exit;
}

$currentView = $_GET['view'] ?? 'history';

if (!in_array($currentView, ['history', 'archive'], true)) {
    $currentView = 'history';
}

if ($currentView === 'archive') {
    $rows = $pdo->query(
        "SELECT r.report_id, r.item_name, r.report_type, r.location, r.created_at,
                c.category_name, ru.full_name AS reporter,
                sh.changed_at AS handled_at, cu.full_name AS handled_by, sh.remarks
         FROM reports r
         JOIN categories c ON c.category_id = r.category_id
         JOIN users ru ON ru.user_id = r.user_id
         LEFT JOIN LATERAL (
             SELECT changed_at, changed_by, remarks
             FROM status_history
             WHERE report_id = r.report_id
             ORDER BY history_id DESC
             LIMIT 1
         ) sh ON TRUE
         LEFT JOIN users cu ON cu.user_id = sh.changed_by
         WHERE r.status = 'Archived'
         ORDER BY r.report_id DESC"
    )->fetchAll();
} else {
    $rows = $pdo->query(
        "SELECT sh.report_id, sh.new_status, sh.changed_at AS handled_at, sh.remarks,
                r.item_name, r.report_type, r.location, r.created_at,
                c.category_name, ru.full_name AS reporter, cu.full_name AS handled_by
         FROM status_history sh
         JOIN reports r ON r.report_id = sh.report_id
         JOIN categories c ON c.category_id = r.category_id
         JOIN users ru ON ru.user_id = r.user_id
         JOIN users cu ON cu.user_id = sh.changed_by
         WHERE r.status <> 'Archived'
         ORDER BY sh.history_id DESC"
    )->fetchAll();
}

$records = [];

foreach ($rows as $row) {
    $handled = $row['handled_at'] ? date('Y-m-d', strtotime($row['handled_at'])) : '';

    $records[] = [
        'pk' => $row['report_id'],
        'report_id' => adminCode('RPT', $row['report_id']),
        'item_name' => $row['item_name'],
        'type' => $row['report_type'],
        'category' => $row['category_name'],
        'location' => $row['location'],
        'reporter' => $row['reporter'],
        'date_reported' => date('Y-m-d', strtotime($row['created_at'])),
        'date_resolved' => $handled,
        'date_archived' => $handled,
        'status' => $currentView === 'archive' ? 'Archived' : $row['new_status'],
        'handled_by' => $row['handled_by'] ?? '',
        'remarks' => $row['remarks'] ?? ''
    ];
}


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

function historyStatusClass($status)
{
    return match (adminNormalizeReportStatus($status)) {
        'Resolved' => 'bg-success-subtle text-success',
        'In Custody' => 'bg-primary-subtle text-primary',
        'Active' => 'bg-warning-subtle text-warning-emphasis',
        default => 'bg-secondary-subtle text-secondary'
    };
}


// ==========================================
// VIEW AND FILTERS
// ==========================================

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
    $matchesStatus = $statusFilter === '' || adminNormalizeReportStatus($record['status'] ?? '') === adminNormalizeReportStatus($statusFilter);
    $matchesCategory = $categoryFilter === '' || ($record['category'] ?? '') === $categoryFilter;
    $recordDate = $record[$dateField] ?? '';
    $matchesFrom = $dateFrom === '' || ($recordDate !== '' && $recordDate >= $dateFrom);
    $matchesTo = $dateTo === '' || ($recordDate !== '' && $recordDate <= $dateTo);
    return $matchesSearch && $matchesStatus && $matchesCategory && $matchesFrom && $matchesTo;
});


// ==========================================
// SUMMARY COUNTS
// ==========================================

$totalHistory = (int) $pdo->query('SELECT COUNT(*) FROM status_history')->fetchColumn();
$totalArchived = (int) $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'Archived'")->fetchColumn();
$totalResolved = (int) $pdo->query("SELECT COUNT(*) FROM reports WHERE status IN ('Resolved', 'Completed', 'Claimed')")->fetchColumn();
$totalClaimed = (int) $pdo->query('SELECT COUNT(*) FROM item_custody WHERE is_currently_held = FALSE')->fetchColumn();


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

            <?php adminFlash(); ?>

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
                                $categories = $pdo->query('SELECT category_name FROM categories ORDER BY category_name')->fetchAll(PDO::FETCH_COLUMN);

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

                                    <option value="Resolved" <?= $statusFilter === 'Resolved' ? 'selected' : '' ?>>
                                        Resolved
                                    </option>

                                    <option value="In Custody" <?= $statusFilter === 'In Custody' ? 'selected' : '' ?>>
                                        At FaMO
                                    </option>

                                    <option value="Active" <?= $statusFilter === 'Active' ? 'selected' : '' ?>>
                                        Active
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

                                                <span class="badge <?= historyStatusClass($record['status']) ?>">
                                                    <?= historyEscape(adminStatusLabel($record['status'])) ?>
                                                </span>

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
            data-status="<?= historyEscape(adminStatusLabel($record['status'])) ?>"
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
                data-pk="<?= historyEscape($record['pk']) ?>"
                data-id="<?= historyEscape($record['report_id']) ?>"
            >
                <i class="bi bi-archive"></i>
            </button>

        <?php else: ?>

            <!-- RESTORE -->
            <button
                type="button"
                class="btn btn-sm btn-outline-success restore-history-btn"
                title="Restore Record"
                data-pk="<?= historyEscape($record['pk']) ?>"
                data-id="<?= historyEscape($record['report_id']) ?>"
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
