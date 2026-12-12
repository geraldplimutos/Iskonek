<?php
$pageTitle = 'Browse Reports | ISKONEK';
$activePage = 'browse';

// Temporary frontend data. This will be replaced with database records later.
$items = [
    ['id' => 1, 'name' => 'Black Wireless Earbuds', 'description' => 'Found near the library entrance.', 'status' => 'Found', 'date' => 'December 11, 2026', 'location' => 'Library', 'category' => 'Electronics', 'image' => null],
    ['id' => 2, 'name' => 'Student ID Holder', 'description' => 'Black ID holder with a red strap.', 'status' => 'Lost', 'date' => 'December 10, 2026', 'location' => 'Main Building', 'category' => 'Personal Items', 'image' => null],
    ['id' => 3, 'name' => 'Blue Water Bottle', 'description' => 'Reusable blue bottle left in a classroom.', 'status' => 'Found', 'date' => 'December 9, 2026', 'location' => 'NALLRC', 'category' => 'Accessories', 'image' => null],
    ['id' => 4, 'name' => 'Scientific Calculator', 'description' => 'Casio calculator with name sticker at the back.', 'status' => 'Lost', 'date' => 'December 8, 2026', 'location' => 'Engineering Building', 'category' => 'Electronics', 'image' => null],
    ['id' => 5, 'name' => 'Black Wallet', 'description' => 'Small black wallet. No further details provided.', 'status' => 'Lost', 'date' => 'December 7, 2026', 'location' => 'Canteen', 'category' => 'Personal Items', 'image' => null],
    ['id' => 6, 'name' => 'Umbrella', 'description' => 'Gray folding umbrella turned over to the guard.', 'status' => 'Found', 'date' => 'December 6, 2026', 'location' => 'Main Gate', 'category' => 'Accessories', 'image' => null],
];

require __DIR__ . '/includes/header.php';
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
                <button type="button" class="btn btn-brand report-button" data-login-required><i class="bi bi-plus-lg me-1"></i> Report an item</button>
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
                    <select id="sortItems" class="form-select" data-login-required>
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
                <button type="button" class="btn btn-outline-brand" id="clearFilters" data-login-required>Clear filters</button>
            </div>

        </div>
    </section>
</main>



<?php require __DIR__ . '/includes/footer.php'; ?>
