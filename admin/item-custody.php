<?php

$pageTitle = 'Item Custody Management';
$activePage = 'item-custody';

/*
|--------------------------------------------------------------------------
| SAMPLE CUSTODY RECORDS
|--------------------------------------------------------------------------
| Temporary data for frontend development.
| These fields are structured for future database integration.
*/

$custodyRecords = [
    [
        'custody_id' => 'CUS-0001',
        'report_id' => 'RPT-0247',
        'item_name' => 'White Wireless Earbuds',
        'category' => 'Electronics',
        'description' => 'White wireless earbuds inside a charging case.',
        'date_received' => '2026-12-11',
        'received_by' => 'Admin Staff',
        'storage_location' => 'Lost and Found Office - Cabinet A',
        'status' => 'Available',
        'claimed_by' => '',
        'date_claimed' => ''
    ],
    [
        'custody_id' => 'CUS-0002',
        'report_id' => 'RPT-0243',
        'item_name' => 'Black Umbrella',
        'category' => 'Personal Belongings',
        'description' => 'Black folding umbrella with a curved handle.',
        'date_received' => '2026-12-07',
        'received_by' => 'Admin Staff',
        'storage_location' => 'Lost and Found Office - Cabinet B',
        'status' => 'Available',
        'claimed_by' => '',
        'date_claimed' => ''
    ],
    [
        'custody_id' => 'CUS-0003',
        'report_id' => 'RPT-0239',
        'item_name' => 'Student ID',
        'category' => 'Identification',
        'description' => 'PUP student identification card.',
        'date_received' => '2026-12-05',
        'received_by' => 'Office Staff',
        'storage_location' => 'Lost and Found Office - Drawer 1',
        'status' => 'Claimed',
        'claimed_by' => 'Michael Santos',
        'date_claimed' => '2026-12-08'
    ],
    [
        'custody_id' => 'CUS-0004',
        'report_id' => 'RPT-0235',
        'item_name' => 'Blue Backpack',
        'category' => 'Bags',
        'description' => 'Blue backpack containing school supplies.',
        'date_received' => '2026-12-03',
        'received_by' => 'Admin Staff',
        'storage_location' => 'Lost and Found Office - Cabinet C',
        'status' => 'Available',
        'claimed_by' => '',
        'date_claimed' => ''
    ],
    [
        'custody_id' => 'CUS-0005',
        'report_id' => 'RPT-0228',
        'item_name' => 'Scientific Calculator',
        'category' => 'School Supplies',
        'description' => 'Black scientific calculator.',
        'date_received' => '2026-11-28',
        'received_by' => 'Office Staff',
        'storage_location' => 'Lost and Found Office - Drawer 2',
        'status' => 'Disposed',
        'claimed_by' => '',
        'date_claimed' => ''
    ],
];

function custodyEscape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function getCustodyStatusClass($status)
{
    return match ($status) {
        'Available' => 'bg-success-subtle text-success',
        'Claimed' => 'bg-primary-subtle text-primary',
        'Disposed' => 'bg-secondary-subtle text-secondary',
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

$disposedItems = count(array_filter(
    $custodyRecords,
    fn($record) => $record['status'] === 'Disposed'
));

require __DIR__ . '/includes/head.php';
?>

<div class="admin-layout">

    <?php require __DIR__ . '/includes/sidebar.php'; ?>

    <div class="admin-main">

        <?php require __DIR__ . '/includes/topbar.php'; ?>

        <main class="admin-content">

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
                                    <h3 class="fw-bold mb-0" totalCustodyCount>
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
                                    <h3 class="fw-bold mb-0" availableCustodyCount>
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
                                    <h3 class="fw-bold mb-0" claimedCustodyCount>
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

                <div class="col-6 col-xl-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted small mb-1">Disposed</p>
                                    <h3 class="fw-bold mb-0" disposedCustodyCount>
                                        <?= $disposedItems ?>
                                    </h3>
                                </div>
                                <div class="rounded-3 bg-secondary-subtle text-secondary p-3">
                                    <i class="bi bi-archive fs-4"></i>
                                </div>
                            </div>
                            <small class="text-muted">No longer in custody</small>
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
                                <option value="Disposed" <?= $statusFilter === 'Disposed' ? 'selected' : '' ?>>
                                    Disposed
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

                        <tbody>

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
