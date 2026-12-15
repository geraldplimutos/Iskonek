<?php

$pageTitle = 'Report Management';
$activePage = 'reports';

$topbarTitle = 'Report Management';
$topbarSubtitle = 'Monitor, update, and manage all Lost and Found reports.';

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/includes/helpers.php';

// Reuse the same report validation, upload, and database logic as the student form,
// while keeping the admin form and submission endpoint inside the admin interface.
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/lookups.php';
require_once __DIR__ . '/../client/includes/helpers.php';
require_once __DIR__ . '/../client/includes/repository.php';
require_once __DIR__ . '/../client/includes/validators.php';

function findCategoryId(PDO $pdo, string $name): ?int {
    if ($name === '') return null;
    $stmt = $pdo->prepare('SELECT category_id FROM categories WHERE category_name = ?');
    $stmt->execute([$name]);
    $id = $stmt->fetchColumn();
    return $id === false ? null : (int) $id;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Admin-created reports are submitted from the admin modal; never redirect
    // the administrator to the student-facing report form.
    if ($action === 'create_admin_report') {
        $in = postData();
        $photo = $_FILES['photo'] ?? null;
        $errors = validateReport($in, $photo);

        if (!$errors) {
            try {
                $photoPath = $photo && ($photo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK
                    ? savePhoto($photo)
                    : null;
                $newReportId = createReport($in, $photoPath, (int) $_SESSION['user_id'], true);
                adminLog($pdo, 'Created report from admin panel', 'report', $newReportId);
                $_SESSION['success'] = 'Report ' . adminCode('RPT', $newReportId) . ' created successfully.';
                header('Location: reports.php');
                exit;
            } catch (Throwable $error) {
                error_log('Admin report creation failed: ' . $error->getMessage());
                $_SESSION['error'] = 'The report could not be created. Please check the information and try again.';
            }
        } else {
            $_SESSION['error'] = reset($errors);
        }

        header('Location: reports.php?open_create=1');
        exit;
    }
    $reportId = (int) ($_POST['report_id'] ?? 0);

    if ($action === 'edit_report' && $reportId > 0) {
        $stmt = $pdo->prepare('SELECT status, report_type FROM reports WHERE report_id = ?');
        $stmt->execute([$reportId]);
        $reportBeforeEdit = $stmt->fetch(PDO::FETCH_ASSOC);
        $oldStatus = $reportBeforeEdit['status'] ?? false;

        if ($oldStatus !== false) {
            $status = $_POST['status'] ?? adminNormalizeReportStatus($oldStatus);
            $allowedStatuses = ['Active', 'In Custody', 'Resolved', 'Archived'];
            $reportType = $_POST['report_type'] ?? '';
            if (!in_array($status, $allowedStatuses, true)
                || !in_array($reportType, ['Lost', 'Found'], true)
                || ($reportType === 'Lost' && $status === 'In Custody')) {
                $_SESSION['error'] = 'Choose a valid status for this report type.';
                header('Location: reports.php');
                exit;
            }

            $brand = trim($_POST['brand'] ?? '');
            $color = trim($_POST['item_color'] ?? '');
            $categoryId = findCategoryId($pdo, trim($_POST['category'] ?? ''));
            $itemName = trim($_POST['item_name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $location = trim($_POST['location'] ?? '');
            $dateOccurred = trim($_POST['date_occurred'] ?? '');
            $dateTimestamp = strtotime($dateOccurred);
            if ($categoryId === null || $itemName === '' || $description === '' || $location === ''
                || strlen($itemName) > 150 || strlen($location) > 200
                || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateOccurred)
                || $dateTimestamp === false || date('Y-m-d', $dateTimestamp) !== $dateOccurred
                || $dateOccurred > date('Y-m-d')) {
                $_SESSION['error'] = 'Enter a valid category, item description, location, and date.';
                header('Location: reports.php');
                exit;
            }

            $heldCustodyId = adminHeldCustodyId($pdo, $reportId);
            if ($reportType === 'Lost' && $heldCustodyId) {
                $_SESSION['error'] = 'Release the item from FaMO custody before changing this report to Lost.';
                header('Location: reports.php');
                exit;
            }
            if (($heldCustodyId && $status !== 'In Custody')
                || ($reportType === 'Found' && $status === 'Resolved' && adminNormalizeReportStatus($oldStatus) !== 'Resolved')) {
                $_SESSION['error'] = 'A Found item must be released through Item Custody with the claimant form.';
                header('Location: reports.php');
                exit;
            }

            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare('UPDATE reports SET item_name = ?, report_type = ?, description = ?, location = ?, date_occurred = ?, photo_path = ?, status = ?, brand = ?, item_color = ?, category_id = ? WHERE report_id = ?');
                $stmt->execute([
                    $itemName,
                    $reportType,
                    $description,
                    $location,
                    $dateOccurred,
                    trim($_POST['photo_path'] ?? '') ?: null,
                    $status,
                    $brand ?: null,
                    $color ?: null,
                    $categoryId,
                    $reportId,
                ]);

                if ($status !== $oldStatus) {
                    adminStatusHistory($pdo, $reportId, $oldStatus, $status);
                    adminNotify($pdo, $reportId, 'Your report status was updated to ' . adminStatusLabel($status) . '.');
                }

                if ($status === 'In Custody' && $reportType === 'Found' && !$heldCustodyId) {
                    $addCustody = $pdo->prepare('INSERT INTO item_custody (report_id, received_by) VALUES (?, ?) RETURNING custody_id');
                    $addCustody->execute([$reportId, $_SESSION['user_id']]);
                    $newCustodyId = (int) $addCustody->fetchColumn();
                    adminLog($pdo, 'Automatically added custody record for report', 'custody', $newCustodyId);
                }

                adminLog($pdo, 'Updated report', 'report', $reportId);
                $pdo->commit();
                $_SESSION['success'] = 'Report updated successfully.';
            } catch (Throwable $error) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Admin report update failed: ' . $error->getMessage());
                $_SESSION['error'] = 'The report could not be updated. Please try again.';
            }
        }
    }

    if (($action === 'archive_report' || $action === 'restore_report') && $reportId > 0) {
        $error = adminArchiveReport($pdo, $reportId, $action === 'archive_report');
        $_SESSION[$error ? 'error' : 'success'] = $error ?? ($action === 'archive_report' ? 'Report archived.' : 'Report restored.');
    }

    if ($action === 'delete_report' && $reportId > 0) {
        adminLog($pdo, 'Deleted report', 'report', $reportId);
        $pdo->prepare('DELETE FROM reports WHERE report_id = ?')->execute([$reportId]);
        $_SESSION['success'] = 'Report deleted.';
    }

    header('Location: reports.php');
    exit;
}

// ==========================================
// HELPER FUNCTIONS
// ==========================================

function escapeOutput($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function getStatusClass($status)
{
    return match (adminNormalizeReportStatus($status)) {
        'Active' => 'active',
        'In Custody' => 'in-custody',
        'Resolved' => 'resolved',
        'Archived' => 'archived',
        default => ''
    };
}

// ==========================================
// SEARCH AND FILTERS (validated here, applied by PostgreSQL)
// ==========================================

$search = clipText(trim(is_string($_GET['search'] ?? null) ? $_GET['search'] : ''), 100);
$typeFilter = is_string($_GET['type'] ?? null) ? $_GET['type'] : 'All';
$statusFilter = is_string($_GET['status'] ?? null) ? $_GET['status'] : 'All';

$allowedTypes = ['All', 'Lost', 'Found'];
$allowedStatuses = ['All', 'Active', 'In Custody', 'Resolved', 'Archived'];

if (!in_array($typeFilter, $allowedTypes, true)) {
    $typeFilter = 'All';
}

if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = 'All';
}

// The filter's display status => every stored status it covers (matches adminNormalizeReportStatus()).
$statusGroups = [
    'Active' => ['Active', 'Open'],
    'In Custody' => ['In Custody'],
    'Resolved' => ['Resolved', 'Completed', 'Claimed'],
    'Archived' => ['Archived'],
];

$where = [];
$params = [];

if ($search !== '') {
    if (preg_match('/^RPT-?0*(\d{1,9})$/i', $search, $m)) {
        // "RPT-0005" (the format used by notification links) is an exact, index-backed lookup.
        $where[] = 'r.report_id = ?';
        $params[] = (int) $m[1];
    } else {
        $textMatch = [];
        foreach (array_slice(preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY), 0, 5) as $term) {
            $textMatch[] = '(r.item_name ILIKE ? OR c.category_name ILIKE ? OR r.location ILIKE ? OR u.full_name ILIKE ?)';
            array_push($params, ...array_fill(0, 4, likeTerm($term)));
        }
        $idMatch = '';
        if (preg_match('/^\d{1,9}$/', $search)) { // a bare number may also be a report number
            $idMatch = 'r.report_id = ? OR ';
            array_unshift($params, (int) $search);
        }
        $where[] = '(' . $idMatch . '(' . implode(' AND ', $textMatch) . '))';
    }
}

if ($typeFilter !== 'All') {
    $where[] = 'r.report_type = ?';
    $params[] = $typeFilter;
}

if ($statusFilter !== 'All') {
    $group = $statusGroups[$statusFilter];
    $where[] = 'r.status IN (' . implode(',', array_fill(0, count($group), '?')) . ')';
    array_push($params, ...$group);
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$fromSql = 'FROM reports r JOIN categories c ON c.category_id = r.category_id JOIN users u ON u.user_id = r.user_id';

// ==========================================
// STATISTICS (one aggregate query, never a PHP loop over rows)
// ==========================================

$counts = $pdo->query(
    "SELECT COUNT(*) AS total,
            COUNT(*) FILTER (WHERE status IN ('Active', 'Open')) AS active,
            COUNT(*) FILTER (WHERE status = 'In Custody') AS in_custody,
            COUNT(*) FILTER (WHERE status IN ('Resolved', 'Completed', 'Claimed')) AS resolved,
            COUNT(*) FILTER (WHERE status = 'Archived') AS archived
     FROM reports"
)->fetch();

$totalReports = (int) $counts['total'];
$activeReports = (int) $counts['active'];
$inCustodyReports = (int) $counts['in_custody'];
$resolvedReports = (int) $counts['resolved'];
$archivedReports = (int) $counts['archived'];

// ==========================================
// REPORT DATA (only the current page is fetched)
// ==========================================

if ($where) {
    $countStmt = $pdo->prepare("SELECT COUNT(*) $fromSql $whereSql");
    $countStmt->execute($params);
    $filteredTotal = (int) $countStmt->fetchColumn();
} else {
    $filteredTotal = $totalReports;
}

$pager = paginate($filteredTotal, pageParam(), 20);
$pagerNoun = 'reports';

$rowStmt = $pdo->prepare(
    "SELECT r.report_id, r.item_name, r.report_type, r.description, r.date_occurred, r.location,
            r.photo_path, r.status, r.brand, r.item_color, c.category_name, u.full_name AS reporter, u.institutional_email
     $fromSql $whereSql
     ORDER BY r.report_id DESC
     LIMIT ? OFFSET ?"
);
$rowStmt->execute(array_merge($params, [$pager['perPage'], $pager['offset']]));

$reports = [];

foreach ($rowStmt as $row) {
    $reports[] = [
        'pk' => $row['report_id'],
        'id' => adminCode('RPT', $row['report_id']),
        'item' => $row['item_name'],
        'type' => $row['report_type'],
        'category' => $row['category_name'],
        'location' => $row['location'],
        'date' => $row['date_occurred'],
        'reporter' => $row['reporter'] ?? '',
        'status' => $row['status'],
        'description' => $row['description'],
        'contact' => $row['institutional_email'],
        'photo' => $row['photo_path'] ?? '',
        'brand' => $row['brand'] ?? '',
        'color' => $row['item_color'] ?? '',
        'image' => $row['photo_path'] ? (preg_match('#^https?://#i', $row['photo_path']) ? $row['photo_path'] : '../' . ltrim($row['photo_path'], '/')) : ''
    ];
}

$filteredReports = $reports; // the rows of the current page, rendered by the table below

require __DIR__ . '/includes/head.php';

?>

<div class="admin-layout">

    <?php require __DIR__ . '/includes/sidebar.php'; ?>

    <div class="admin-main">

        <?php require __DIR__ . '/includes/topbar.php'; ?>

        <main class="admin-content">

            <?php adminFlash(); ?>

            <!-- PAGE INTRODUCTION -->
            <div class="dashboard-intro">
                <div>
                    <h2>All Reports</h2>
                    <p>View and manage all submitted Lost and Found reports.</p>
                </div>
                <button class="btn btn-danger" type="button" data-bs-toggle="modal" data-bs-target="#createAdminReportModal">
                    <i class="bi bi-plus-lg me-1"></i>Post a Report
                </button>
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
                            <span class="stat-label">At FaMO</span>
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
                        <?= number_format($filteredTotal) ?> of <?= number_format($totalReports) ?> reports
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
                                                <?= escapeOutput(adminStatusLabel($report['status'])) ?>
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
                                                    data-brand="<?= escapeOutput($report['brand'] ?? '') ?>"
                                                    data-color="<?= escapeOutput($report['color'] ?? '') ?>"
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
                                                    data-pk="<?= escapeOutput($report['pk']) ?>"
                                                    data-id="<?= escapeOutput($report['id']) ?>"
                                                    data-item="<?= escapeOutput($report['item']) ?>"
                                                    data-type="<?= escapeOutput($report['type']) ?>"
                                                    data-category="<?= escapeOutput($report['category']) ?>"
                                                    data-brand="<?= escapeOutput($report['brand'] ?? '') ?>"
                                                    data-color="<?= escapeOutput($report['color'] ?? '') ?>"
                                                    data-location="<?= escapeOutput($report['location']) ?>"
                                                    data-date="<?= escapeOutput($report['date']) ?>"
                                                    data-reporter="<?= escapeOutput($report['reporter']) ?>"
                                                    data-status="<?= escapeOutput($report['status']) ?>"
                                                    data-description="<?= escapeOutput($report['description']) ?>"
                                                    data-contact="<?= escapeOutput($report['contact']) ?>"
                                                    data-photo="<?= escapeOutput($report['photo']) ?>"
                                                    title="Edit Report"
                                                >
                                                    <i class="bi bi-pencil-square"></i>
                                                </button>

                                                <!-- ARCHIVE / RESTORE -->
                                                <?php if ($report['status'] === 'Archived'): ?>

                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-outline-success restore-report-btn"
                                                        data-pk="<?= escapeOutput($report['pk']) ?>"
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
                                                        data-pk="<?= escapeOutput($report['pk']) ?>"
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
                                                    data-pk="<?= escapeOutput($report['pk']) ?>"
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

                <?php require __DIR__ . '/components/pagination.php'; ?>

            </div>

        </main>

        <!-- ADMIN CREATE REPORT MODAL -->
        <div class="modal fade" id="createAdminReportModal" tabindex="-1" aria-labelledby="createAdminReportModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <form method="post" enctype="multipart/form-data" id="adminCreateReportForm">
                                    <?= csrfField() ?>
                        <input type="hidden" name="action" value="create_admin_report">
                        <div class="modal-header">
                            <div>
                                <h5 class="modal-title" id="createAdminReportModalLabel">Post a Report</h5>
                                <p class="text-muted small mb-0">Create a Lost or Found report from the admin panel.</p>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <?php if (!empty($_SESSION['error'])): ?>
                                <div class="alert alert-danger" role="alert"><?= escapeOutput($_SESSION['error']) ?></div>
                                <?php unset($_SESSION['error']); ?>
                            <?php endif; ?>
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label d-block">Report type</label>
                                    <div class="d-flex gap-3">
                                        <div class="form-check"><input class="form-check-input" type="radio" name="type" id="adminReportLost" value="Lost" checked><label class="form-check-label" for="adminReportLost">Lost</label></div>
                                        <div class="form-check"><input class="form-check-input" type="radio" name="type" id="adminReportFound" value="Found"><label class="form-check-label" for="adminReportFound">Found</label></div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="adminReportName">Item name</label>
                                    <input class="form-control" id="adminReportName" name="name" required maxlength="150" placeholder="e.g. Black wallet">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="adminReportCategory">Category</label>
                                    <select class="form-select" id="adminReportCategory" name="category" required>
                                        <option value="" selected disabled>Select category</option>
                                        <?php foreach (array_keys(CATEGORIES) as $category): ?>
                                            <option value="<?= escapeOutput($category) ?>"><?= escapeOutput($category) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="adminReportBrand">Brand <span class="text-muted fw-normal">(optional)</span></label>
                                    <input class="form-control" id="adminReportBrand" name="brand" maxlength="100" placeholder="e.g. Nike">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="adminReportColor">Color</label>
                                    <input class="form-control" id="adminReportColor" name="color" required maxlength="100" placeholder="e.g. Black with red strap">
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="adminReportDescription">Description</label>
                                    <textarea class="form-control" id="adminReportDescription" name="description" rows="3" required minlength="10" placeholder="Describe identifying marks, contents, or other details."></textarea>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="adminReportDate">Date</label>
                                    <input class="form-control" type="date" id="adminReportDate" name="date" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required>
                                </div>
                                <div class="col-md-8">
                                    <label class="form-label" for="adminReportLocation">Location</label>
                                    <input class="form-control" id="adminReportLocation" name="location" required maxlength="255" placeholder="Where was it lost or found?">
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="adminReportPhoto">Photo <span class="text-muted fw-normal" id="adminPhotoRequirement">(optional for Lost; required for Found)</span></label>
                                    <input class="form-control" type="file" id="adminReportPhoto" name="photo" accept="image/jpeg,image/png,image/webp">
                                    <div class="form-text">JPG, PNG, or WEBP. Maximum <?= (int) UPLOAD_MAX_MB ?> MB. A photo is required for Found reports.</div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-danger"><i class="bi bi-plus-lg me-1"></i>Post Report</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- MODALS -->
        <?php require __DIR__ . '/components/report-details-modal.php'; ?>
        <?php require __DIR__ . '/components/edit-report-modal.php'; ?>
        <?php require __DIR__ . '/components/archive-confirmation-modal.php'; ?>

        <script>
        document.addEventListener('DOMContentLoaded', function () {
            const modalElement = document.getElementById('createAdminReportModal');
            const foundRadio = document.getElementById('adminReportFound');
            const lostRadio = document.getElementById('adminReportLost');
            const photoInput = document.getElementById('adminReportPhoto');
            const updatePhotoRequirement = function () {
                if (photoInput) photoInput.required = !!(foundRadio && foundRadio.checked);
            };
            foundRadio?.addEventListener('change', updatePhotoRequirement);
            lostRadio?.addEventListener('change', updatePhotoRequirement);
            updatePhotoRequirement();
            if (new URLSearchParams(window.location.search).get('open_create') === '1' && modalElement && window.bootstrap) {
                bootstrap.Modal.getOrCreateInstance(modalElement).show();
            }
        });
        </script>

        <?php require __DIR__ . '/includes/footer.php'; ?>
