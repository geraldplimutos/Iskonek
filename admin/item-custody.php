<?php

$pageTitle = 'Item Custody Management';
$activePage = 'item-custody';

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/mail.php';
require_once __DIR__ . '/includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'claim_custody') {
        $custodyId = adminParseId($_POST['custody_id'] ?? '');
        $rawName = $_POST['claimant_name'] ?? '';
        $rawStudentId = $_POST['claimant_student_id'] ?? '';
        $rawEmail = $_POST['claimant_email'] ?? '';
        $rawClaimDate = $_POST['date_claimed'] ?? '';
        $rawRemarks = $_POST['release_remarks'] ?? '';
        $claimantName = is_string($rawName) ? trim($rawName) : '';
        $claimantStudentId = is_string($rawStudentId) ? trim($rawStudentId) : '';
        $claimantEmail = is_string($rawEmail) ? trim($rawEmail) : '';
        $dateClaimed = is_string($rawClaimDate) ? trim($rawClaimDate) : '';
        $releaseRemarks = is_string($rawRemarks) ? trim($rawRemarks) : '';
        $dateTimestamp = strtotime($dateClaimed);

        if ($custodyId < 1
            || $claimantName === '' || strlen($claimantName) > 150
            || $claimantStudentId === '' || strlen($claimantStudentId) > 50
            || strlen($claimantEmail) > 254 || !filter_var($claimantEmail, FILTER_VALIDATE_EMAIL)
            || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateClaimed)
            || $dateTimestamp === false || date('Y-m-d', $dateTimestamp) !== $dateClaimed
            || $dateClaimed > date('Y-m-d') || strlen($releaseRemarks) > 1000) {
            $_SESSION['error'] = 'Enter a valid claimant name, student ID, email, date, and remarks.';
            header('Location: item-custody.php');
            exit;
        }

        $mailFailed = false;
        $pdo->beginTransaction();
        try {
            $lookup = $pdo->prepare(
                'SELECT ic.report_id, ic.received_at, r.status, r.item_name, r.user_id, c.category_name
                 FROM item_custody ic
                 JOIN reports r ON r.report_id = ic.report_id
                 JOIN categories c ON c.category_id = r.category_id
                 WHERE ic.custody_id = ? AND ic.is_currently_held = TRUE
                 FOR UPDATE OF ic'
            );
            $lookup->execute([$custodyId]);
            $custody = $lookup->fetch();
            if (!$custody) {
                throw new RuntimeException('Custody record is not available for release.');
            }

            $reportId = (int) $custody['report_id'];
            $receiptReference = 'REL-' . str_pad((string) $custodyId, 4, '0', STR_PAD_LEFT);
            $reportReference = adminCode('RPT', $reportId);
            $custodyReference = adminCode('CUS', $custodyId);
            $releaseDate = date('F j, Y', $dateTimestamp);
            $body = "FaMO confirms that the item below has been released to you.\n\n"
                . "Receipt reference: $receiptReference\n"
                . "Custody ID: $custodyReference\n"
                . "Related report: $reportReference\n"
                . "Item: {$custody['item_name']}\n"
                . "Category: {$custody['category_name']}\n"
                . "Claimant: $claimantName\n"
                . "Student ID: $claimantStudentId\n"
                . "Date released: $releaseDate\n"
                . "Remarks: " . ($releaseRemarks !== '' ? $releaseRemarks : 'None') . "\n\n"
                . "This email is your ISKONEK item release receipt.\n"
                . "PUP Sto. Tomas Campus FaMO";

            $update = $pdo->prepare(
                'UPDATE item_custody
                 SET is_currently_held = FALSE, released_by = ?, released_at = CAST(? AS DATE),
                     claimant_name = ?, claimant_student_id = ?, claimant_email = ?,
                     release_remarks = ?, receipt_sent_at = CURRENT_TIMESTAMP
                 WHERE custody_id = ? AND is_currently_held = TRUE'
            );
            $update->execute([
                $_SESSION['user_id'],
                $dateClaimed,
                $claimantName,
                $claimantStudentId,
                $claimantEmail,
                $releaseRemarks !== '' ? $releaseRemarks : null,
                $custodyId
            ]);
            if ($update->rowCount() !== 1) {
                throw new RuntimeException('Custody record changed while the release was being processed.');
            }

            if ($custody['status'] !== 'Resolved') {
                $pdo->prepare("UPDATE reports SET status = 'Resolved', updated_at = CURRENT_TIMESTAMP WHERE report_id = ?")
                    ->execute([$reportId]);
                adminStatusHistory($pdo, $reportId, $custody['status'], 'Resolved', 'Item released to claimant');
            }

            adminNotify($pdo, $reportId, 'Your Found report "' . $custody['item_name'] . '" has been claimed and released.');
            adminLog($pdo, 'Released item to ' . $claimantName, 'custody', $custodyId);

            if (!send_text_email($claimantEmail, 'ISKONEK Item Release Receipt - ' . $custodyReference, $body)) {
                $mailFailed = true;
                throw new RuntimeException('Receipt email could not be sent.');
            }

            $pdo->commit();
            $_SESSION['success'] = 'Claim recorded and receipt emailed to ' . $claimantEmail . '.';
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('ISKONEK custody release failed: ' . $error->getMessage());
            $_SESSION['error'] = $mailFailed
                ? 'Receipt email could not be sent, so the item was not marked as claimed. Check SMTP setup and try again.'
                : 'The item could not be released. Please verify the custody record and try again.';
        }
    }

    if ($action === 'add_custody') {
        $reportId = adminParseId($_POST['report_id'] ?? '');

        $stmt = $pdo->prepare(
            'SELECT r.item_name, r.description, r.status, r.report_type, c.category_name
             FROM reports r
             JOIN categories c ON c.category_id = r.category_id
             WHERE r.report_id = ?'
        );
        $stmt->execute([$reportId]);
        $report = $stmt->fetch();

        if ($report && $report['report_type'] === 'Found') {
            $heldCheck = $pdo->prepare('SELECT 1 FROM item_custody WHERE report_id = ? AND is_currently_held = TRUE LIMIT 1');
            $heldCheck->execute([$reportId]);
            if ($heldCheck->fetchColumn()) {
                $_SESSION['error'] = 'This item already has an active FaMO custody record.';
                header('Location: item-custody.php');
                exit;
            }

            $stmt = $pdo->prepare('INSERT INTO item_custody (report_id, received_by) VALUES (?, ?) RETURNING custody_id');
            $stmt->execute([$reportId, $_SESSION['user_id']]);
            $custodyId = (int) $stmt->fetchColumn();

            if ($report['status'] !== 'In Custody') {
                $pdo->prepare("UPDATE reports SET status = 'In Custody' WHERE report_id = ?")->execute([$reportId]);
                adminStatusHistory($pdo, $reportId, $report['status'], 'In Custody', 'Item placed in custody');
            }

            adminLog($pdo, 'Added custody record for ' . $report['item_name'] . ' (' . $report['category_name'] . ')', 'custody', $custodyId);
            $_SESSION['success'] = 'Custody record added for "' . $report['item_name'] . '".';
        } else {
            $_SESSION['error'] = 'Only a valid Found report can be added to FaMO custody.';
        }
    }

    if ($action === 'update_custody') {
        $custodyId = (int) ($_POST['custody_id'] ?? 0);
        $status = $_POST['status'] ?? '';
        if ($status !== 'Available') {
            $_SESSION['error'] = 'Use the claimant form to release an item.';
            header('Location: item-custody.php');
            exit;
        }

        if ($custodyId > 0) {
            $stmt = $pdo->prepare(
                'SELECT ic.report_id, r.status
                 FROM item_custody ic
                 JOIN reports r ON r.report_id = ic.report_id
                 WHERE ic.custody_id = ? AND ic.is_currently_held = FALSE'
            );
            $stmt->execute([$custodyId]);
            $custody = $stmt->fetch();

            if ($custody) {
                $pdo->prepare('UPDATE item_custody SET is_currently_held = TRUE, released_by = NULL, released_at = NULL WHERE custody_id = ?')
                    ->execute([$custodyId]);
                if ($custody['status'] !== 'In Custody') {
                    $pdo->prepare("UPDATE reports SET status = 'In Custody' WHERE report_id = ?")->execute([$custody['report_id']]);
                    adminStatusHistory($pdo, (int) $custody['report_id'], $custody['status'], 'In Custody', 'Custody record reopened');
                }
                adminLog($pdo, 'Reopened custody record', 'custody', $custodyId);
                $_SESSION['success'] = 'Custody record reopened.';
            } else {
                $_SESSION['error'] = 'Only a released custody record can be reopened.';
            }
        }
    }

    header('Location: item-custody.php');
    exit;
}

$availableReports = $pdo->query(
    "SELECT r.report_id, r.item_name, r.description, r.report_type, r.photo_path, r.location, r.created_at, c.category_name
     FROM reports r
     JOIN categories c ON c.category_id = r.category_id
     WHERE r.report_type = 'Found'
       AND r.status NOT IN ('Resolved', 'Completed', 'Archived')
       AND NOT EXISTS (
           SELECT 1 FROM item_custody ic
           WHERE ic.report_id = r.report_id AND ic.is_currently_held = TRUE
       )
     ORDER BY r.report_id DESC"
)->fetchAll();

$custodyRows = $pdo->query(
    "SELECT ic.custody_id, ic.report_id, ic.received_at, ic.is_currently_held, ic.released_at,
            r.item_name, r.description, c.category_name,
            ic.claimant_name, ic.claimant_student_id, ic.claimant_email, ic.release_remarks,
            u.full_name AS received_by_name, ru.full_name AS released_by_name
     FROM item_custody ic
     JOIN reports r ON r.report_id = ic.report_id
     JOIN categories c ON c.category_id = r.category_id
     JOIN users u ON u.user_id = ic.received_by
     LEFT JOIN users ru ON ru.user_id = ic.released_by
     ORDER BY ic.custody_id DESC"
)->fetchAll();

$custodyRecords = [];

foreach ($custodyRows as $row) {
    $custodyRecords[] = [
        'pk' => $row['custody_id'],
        'custody_id' => adminCode('CUS', $row['custody_id']),
        'report_id' => adminCode('RPT', $row['report_id']),
        'item_name' => $row['item_name'],
        'category' => $row['category_name'],
        'description' => $row['description'],
        'date_received' => date('Y-m-d', strtotime($row['received_at'])),
        'received_by' => $row['received_by_name'],
        'storage_location' => '',
        'status' => $row['is_currently_held'] ? 'Available' : 'Claimed',
        'claimed_by' => $row['claimant_name'] ?? ($row['released_by_name'] ?? ''),
        'released_by' => $row['released_by_name'] ?? '',
        'date_claimed' => $row['released_at'] ? date('Y-m-d', strtotime($row['released_at'])) : '',
        'claimant_name' => $row['claimant_name'] ?? '',
        'claimant_student_id' => $row['claimant_student_id'] ?? '',
        'claimant_email' => $row['claimant_email'] ?? '',
        'release_remarks' => $row['release_remarks'] ?? ''
    ];
}

function custodyEscape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function getCustodyStatusClass($status)
{
    return match ($status) {
        'Available' => 'bg-primary-subtle text-primary',
        'Claimed' => 'bg-success-subtle text-success',
        default => 'bg-light text-dark'
    };
}

/*
|--------------------------------------------------------------------------
| SEARCH AND FILTER
|--------------------------------------------------------------------------
*/

$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? '';
$categoryFilter = $_GET['category'] ?? '';

$filteredRecords = array_filter($custodyRecords, function ($record) use (
    $search,
    $statusFilter,
    $categoryFilter
) {
    $matchesSearch = $search === '' ||
        stripos($record['custody_id'], $search) !== false ||
        stripos($record['report_id'], $search) !== false ||
        stripos($record['item_name'], $search) !== false ||
        stripos($record['storage_location'], $search) !== false;

    $matchesStatus = $statusFilter === '' ||
        $record['status'] === $statusFilter;

    $matchesCategory = $categoryFilter === '' ||
        $record['category'] === $categoryFilter;

    return $matchesSearch && $matchesStatus && $matchesCategory;
});

$filteredRecords = array_values($filteredRecords);

/*
|--------------------------------------------------------------------------
| SUMMARY COUNTS
|--------------------------------------------------------------------------
*/

$totalItems = count($custodyRecords);

$availableItems = count(array_filter(
    $custodyRecords,
    fn($record) => $record['status'] === 'Available'
));

$claimedItems = count(array_filter(
    $custodyRecords,
    fn($record) => $record['status'] === 'Claimed'
));

require __DIR__ . '/includes/head.php';
?>

<div class="admin-layout">

    <?php require __DIR__ . '/includes/sidebar.php'; ?>

    <div class="admin-main">

        <?php require __DIR__ . '/includes/topbar.php'; ?>

        <main class="admin-content">

            <?php adminFlash(); ?>

            <!-- PAGE HEADER -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">

                <div>
                    <h4 class="fw-bold mb-1">Item Custody Management</h4>
                    <p class="text-muted mb-0">
                        Manage physical items received and kept by the university.
                    </p>
                </div>

                <button
                    type="button"
                    class="btn btn-danger px-3"
                    data-bs-toggle="modal"
                    data-bs-target="#addCustodyModal">
                    <i class="bi bi-plus-lg me-1"></i>
                    Add Custody Record
                </button>
            </div>

            <!-- SUMMARY CARDS -->
            <div class="row g-3 mb-4">

                <div class="col-6 col-xl-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted small mb-1">Total Items</p>
                                    <h3 class="fw-bold mb-0" id="totalCustodyCount">
                                        <?= $totalItems ?>
                                    </h3>
                                </div>
                                <div class="rounded-3 bg-danger-subtle text-danger p-3">
                                    <i class="bi bi-box-seam fs-4"></i>
                                </div>
                            </div>
                            <small class="text-muted">All custody records</small>
                        </div>
                    </div>
                </div>

                <div class="col-6 col-xl-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted small mb-1">Available</p>
                                    <h3 class="fw-bold mb-0" id="availableCustodyCount">
                                        <?= $availableItems ?>
                                    </h3>
                                </div>
                                <div class="rounded-3 bg-success-subtle text-success p-3">
                                    <i class="bi bi-box2 fs-4"></i>
                                </div>
                            </div>
                            <small class="text-muted">Waiting to be claimed</small>
                        </div>
                    </div>
                </div>

                <div class="col-6 col-xl-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted small mb-1">Claimed</p>
                                    <h3 class="fw-bold mb-0" id="claimedCustodyCount">
                                        <?= $claimedItems ?>
                                    </h3>
                                </div>
                                <div class="rounded-3 bg-primary-subtle text-primary p-3">
                                    <i class="bi bi-check-circle fs-4"></i>
                                </div>
                            </div>
                            <small class="text-muted">Successfully released</small>
                        </div>
                    </div>
                </div>

            </div>

            <!-- CUSTODY RECORDS TABLE -->
            <div class="card border-0 shadow-sm">

                <div class="card-header bg-white border-0 p-3 p-md-4">

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h5 class="fw-bold mb-1">Custody Records</h5>
                            <p class="text-muted small mb-0">
                                Items physically received by the university.
                            </p>
                        </div>

                        <span class="badge bg-light text-dark border">
                            <?= count($filteredRecords) ?> Records
                        </span>
                    </div>

                    <!-- SEARCH AND FILTERS -->
                    <form method="GET" class="row g-2">

                        <div class="col-lg-5">
                            <div class="input-group">
                                <span class="input-group-text bg-white">
                                    <i class="bi bi-search text-muted"></i>
                                </span>
                                <input
                                    type="search"
                                    name="search"
                                    class="form-control"
                                    placeholder="Search item, custody ID, report ID..."
                                    value="<?= custodyEscape($search) ?>">
                            </div>
                        </div>

                        <div class="col-sm-6 col-lg-3">
                            <select name="status" class="form-select">
                                <option value="">All Statuses</option>
                                <option value="Available" <?= $statusFilter === 'Available' ? 'selected' : '' ?>>
                                    Available
                                </option>
                                <option value="Claimed" <?= $statusFilter === 'Claimed' ? 'selected' : '' ?>>
                                    Claimed
                                </option>
                            </select>
                        </div>

                        <div class="col-sm-6 col-lg-2">
                            <select name="category" class="form-select">
                                <option value="">All Categories</option>
                                <?php
                                $categories = array_unique(array_column($custodyRecords, 'category'));
                                sort($categories);
                                foreach ($categories as $category):
                                ?>
                                    <option
                                        value="<?= custodyEscape($category) ?>"
                                        <?= $categoryFilter === $category ? 'selected' : '' ?>>
                                        <?= custodyEscape($category) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-lg-2 d-flex gap-2">
                            <button type="submit" class="btn btn-danger flex-grow-1">
                                Filter
                            </button>
                            <a href="item-custody.php" class="btn btn-light border">
                                <i class="bi bi-arrow-counterclockwise"></i>
                            </a>
                        </div>

                    </form>

                </div>

                <div class="table-responsive">

                    <table class="table table-hover align-middle mb-0">

                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Custody ID</th>
                                <th>Item Details</th>
                                <th>Related Report</th>
                                <th>Date Received</th>
                                <th>Storage Location</th>
                                <th>Status</th>
                                <th class="text-center pe-4">Actions</th>
                            </tr>
                        </thead>

                        <tbody id="custodyTableBody">

                            <?php if (empty($filteredRecords)): ?>

                                <tr>
                                    <td colspan="7" class="text-center py-5">
                                        <i class="bi bi-inbox fs-1 text-muted"></i>
                                        <h6 class="fw-bold mt-2">No custody records found</h6>
                                        <p class="text-muted small mb-0">
                                            Try changing your search or filter.
                                        </p>
                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($filteredRecords as $record): ?>


                                    <tr>
                                        <td class="ps-4">
                                            <span
                                                class="fw-semibold text-danger custody-id"
                                                data-sequence="<?= (int) substr($record['custody_id'], 4) ?>">
                                                <?= custodyEscape($record['custody_id']) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <div class="fw-semibold">
                                                <?= custodyEscape($record['item_name']) ?>
                                            </div>
                                            <small class="text-muted">
                                                <?= custodyEscape($record['category']) ?>
                                            </small>
                                        </td>

                                        <td class="text-muted small">
                                            <?= custodyEscape($record['report_id'] ?: '—') ?>
                                        </td>

                                        <td>
                                            <?= date('M d, Y', strtotime($record['date_received'])) ?>
                                        </td>

                                        <td class="small">
                                            <?= custodyEscape($record['storage_location']) ?>
                                        </td>

                                        <td>
                                            <span class="badge rounded-pill <?= getCustodyStatusClass($record['status']) ?>">
                                                <?= custodyEscape($record['status']) ?>
                                            </span>
                                        </td>

                                        <td class="text-center pe-4">
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-outline-secondary view-custody-btn"
                                                data-pk="<?= custodyEscape($record['pk']) ?>"
                                                data-custody-id="<?= custodyEscape($record['custody_id']) ?>"
                                                data-report-id="<?= custodyEscape($record['report_id']) ?>"
                                                data-item-name="<?= custodyEscape($record['item_name']) ?>"
                                                data-category="<?= custodyEscape($record['category']) ?>"
                                                data-description="<?= custodyEscape($record['description']) ?>"
                                                data-date-received="<?= custodyEscape($record['date_received']) ?>"
                                                data-received-by="<?= custodyEscape($record['received_by']) ?>"
                                                data-storage-location="<?= custodyEscape($record['storage_location']) ?>"
                                                data-status="<?= custodyEscape($record['status']) ?>"
                                                data-claimed-by="<?= custodyEscape($record['claimed_by']) ?>"
                                                data-released-by="<?= custodyEscape($record['released_by']) ?>"
                                                data-claimant-name="<?= custodyEscape($record['claimant_name']) ?>"
                                                data-claimant-student-id="<?= custodyEscape($record['claimant_student_id']) ?>"
                                                data-claimant-email="<?= custodyEscape($record['claimant_email']) ?>"
                                                data-release-remarks="<?= custodyEscape($record['release_remarks']) ?>"
                                                data-date-claimed="<?= custodyEscape($record['date_claimed']) ?>"
                                                data-bs-toggle="modal"
                                                data-bs-target="#custodyDetailsModal"
                                                title="View Details">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                        </td>
                                    </tr>


                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

<!-- CUSTODY TABLE PAGINATION -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 mt-3">

    <small class="text-muted" id="custodyPaginationInfo">
        Showing 0–0 of 0 records
    </small>

    <nav aria-label="Custody records pagination">
        <ul class="pagination pagination-sm mb-0" id="custodyPagination">
        </ul>
    </nav>

</div>


                <div class="card-footer bg-white border-0 px-3 px-md-4 py-3">
                    <small class="text-muted">
                        Showing <?= count($filteredRecords) ?> of <?= $totalItems ?> custody records
                    </small>
                </div>

            </div>

        </main>

        <?php require __DIR__ . '/components/add-custody-modal.php'; ?>
        <?php require __DIR__ . '/components/custody-details-modal.php'; ?>
        <?php require __DIR__ . '/components/custody-release-receipt.php'; ?>

        <?php require __DIR__ . '/includes/footer.php'; ?>
