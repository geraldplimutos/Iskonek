<?php
require __DIR__ . '/config/db.php';

$pageTitle = 'Browse Reports | ISKONEK';
$activePage = 'browse';

$items = $pdo->query("
    SELECT r.report_id AS id, r.item_name AS name, r.description, r.report_type AS status,
           r.status AS report_status,
           to_char(r.date_occurred, 'FMMonth FMDD, YYYY') AS date,
           r.location, r.photo_path AS image, c.category_name AS category,
           u.full_name AS reporter
    FROM reports r
    JOIN categories c ON c.category_id = r.category_id
    JOIN users u ON u.user_id = r.user_id
    WHERE r.status = 'Active'
    ORDER BY r.created_at DESC
")->fetchAll();

require __DIR__ . '/includes/header.php';

$isLoggedIn = isset($_SESSION['user_id']);
?>

<main>
    <section class="browse-hero">
        <div class="container">
            <span class="eyebrow">ISKONEK ITEM DIRECTORY</span>
            <h1 class="browse-title">Browse reports</h1>
            <p class="browse-intro">Search through reported lost and found items across the PUP community.</p>
        </div>
    </section>

    <section class="browse-section">
        <div class="container">
            <div class="browse-toolbar">
                <div class="search-wrap">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" id="itemSearch" class="form-control" placeholder="Search item name, location, or description..." aria-label="Search reports">
                </div>
                <a href="report.php" class="btn btn-brand report-button"<?= $isLoggedIn ? '' : ' data-login-required' ?>><i class="bi bi-plus-lg me-1"></i> Report an item</a>
            </div>

            <div class="filter-row" role="group" aria-label="Filter reports by status">
                <button class="filter-chip active" type="button" data-status="all" >All reports</button>
                <button class="filter-chip" type="button" data-status="Lost" >Lost items</button>
                <button class="filter-chip" type="button" data-status="Found" >Found items</button>
            </div>

            <div class="results-heading">
                <div>
                    <h2>Recent reports</h2>
                    <p><span id="resultCount"><?= count($items) ?></span> reports available</p>
                </div>
                <div class="sort-control">
                    <label for="sortItems" class="visually-hidden">Sort reports</label>
                    <select id="sortItems" class="form-select"<?= $isLoggedIn ? '' : ' data-login-required' ?>>
                        <option value="newest">Newest first</option>
                        <option value="oldest">Oldest first</option>
                        <option value="az">Name: A to Z</option>
                    </select>
                </div>
            </div>

            <div class="row g-4" id="itemGrid">
                <?php foreach ($items as $item): ?>
                    <div class="col-sm-6 col-lg-4 item-result"
                         data-status="<?= htmlspecialchars($item['status']) ?>"
                         data-search="<?= htmlspecialchars(strtolower($item['name'] . ' ' . $item['description'] . ' ' . $item['location'] . ' ' . $item['category'])) ?>"
                         data-name="<?= htmlspecialchars(strtolower($item['name'])) ?>"
                         data-date="<?= htmlspecialchars($item['id']) ?>">
                        <?php require __DIR__ . '/components/item-card.php'; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="empty-state d-none" id="emptyState">
                <i class="bi bi-search"></i>
                <h3>No matching reports</h3>
                <p>Try another keyword or change the selected filter.</p>
                <button type="button" class="btn btn-outline-brand" id="clearFilters"<?= $isLoggedIn ? '' : ' data-login-required' ?>>Clear filters</button>
            </div>

        </div>
    </section>
</main>



<?php require __DIR__ . '/includes/footer.php'; ?>
