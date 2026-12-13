<?php
session_start();
require __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = 'Please log in to submit a report.';
    header('Location: login.php');
    exit;
}

$categories = $pdo->query('SELECT category_id, category_name FROM categories ORDER BY category_name')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['report_type'] ?? '';
    $itemName = trim($_POST['item_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $categoryId = $_POST['category_id'] ?? '';
    $location = trim($_POST['location'] ?? '');
    $dateOccurred = $_POST['date_occurred'] ?? '';

    if (!in_array($type, ['Lost', 'Found'], true) || $itemName === '' || $description === '' || $location === '' || $dateOccurred === '') {
        $_SESSION['error'] = 'Please complete all required fields.';
        header('Location: report.php');
        exit;
    }

    $stmt = $pdo->prepare('SELECT 1 FROM categories WHERE category_id = ?');
    $stmt->execute([$categoryId]);
    if (!$stmt->fetch()) {
        $_SESSION['error'] = 'Please choose a valid category.';
        header('Location: report.php');
        exit;
    }

    $photoPath = null;
    if (!empty($_FILES['photo']['name']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $maxPhotoSize = 5 * 1024 * 1024;
        $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];

        if ($_FILES['photo']['size'] > $maxPhotoSize) {
            $_SESSION['error'] = 'The photo must be 5MB or smaller.';
            header('Location: report.php');
            exit;
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['photo']['tmp_name']);
        if (!isset($allowedTypes[$mime])) {
            $_SESSION['error'] = 'Only JPEG, PNG, or WEBP photos are allowed.';
            header('Location: report.php');
            exit;
        }

        if (!is_dir(__DIR__ . '/uploads')) {
            mkdir(__DIR__ . '/uploads', 0777, true);
        }
        $fileName = 'uploads/item_' . uniqid() . '.' . $allowedTypes[$mime];
        if (move_uploaded_file($_FILES['photo']['tmp_name'], __DIR__ . '/' . $fileName)) {
            $photoPath = $fileName;
        }
    }

    $stmt = $pdo->prepare('INSERT INTO reports (user_id, category_id, report_type, item_name, description, date_occurred, location, photo_path, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?) RETURNING report_id');
    $stmt->execute([$_SESSION['user_id'], $categoryId, $type, $itemName, $description, $dateOccurred, $location, $photoPath, 'Active']);
    $newReportId = (int) $stmt->fetchColumn();

    $_SESSION['success'] = 'Your report was submitted successfully.';
    $_SESSION['new_report_id'] = $newReportId;
    header('Location: report.php');
    exit;
}

$keywordRows = $pdo->query('SELECT k.keyword, c.category_id, c.category_name FROM category_keywords k JOIN categories c ON c.category_id = k.category_id ORDER BY c.category_name')->fetchAll();
$keywordMap = [];
foreach ($keywordRows as $row) {
    $keywordMap[$row['category_id']]['category_id'] = $row['category_id'];
    $keywordMap[$row['category_id']]['category_name'] = $row['category_name'];
    $keywordMap[$row['category_id']]['keywords'][] = strtolower($row['keyword']);
}

$error = $_SESSION['error'] ?? null;
$success = $_SESSION['success'] ?? null;
$newReportId = $_SESSION['new_report_id'] ?? null;
unset($_SESSION['error'], $_SESSION['success'], $_SESSION['new_report_id']);

$pageTitle = 'Report an Item | ISKONEK';
$activePage = 'report';
require __DIR__ . '/includes/header.php';
?>

<main>
    <section class="browse-hero">
        <div class="container">
            <span class="eyebrow">ISKONEK REPORT SUBMISSION</span>
            <h1 class="browse-title">Report an item</h1>
            <p class="browse-intro">Tell us about the item you lost or found so the community can help return it.</p>
        </div>
    </section>

    <section class="browse-section">
        <div class="container">
            <div class="report-panel">
                <?php if ($error): ?>
                    <div class="alert alert-danger py-2 small" role="alert"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success py-2 small d-flex flex-wrap align-items-center gap-2" role="alert">
                        <span><?= htmlspecialchars($success) ?></span>
                        <?php if ($newReportId): ?>
                            <a class="btn btn-sm btn-brand ms-auto" href="browse.php?view_report=<?= (int) $newReportId ?>">View Report</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <form action="report.php" method="post" enctype="multipart/form-data" id="reportForm">
                    <div class="auth-field">
                        <label>Report Type</label>
                        <div class="filter-row m-0" role="group" aria-label="Report type">
                            <input class="d-none" type="radio" name="report_type" id="typeLost" value="Lost" checked>
                            <label class="filter-chip active" for="typeLost">Lost</label>
                            <input class="d-none" type="radio" name="report_type" id="typeFound" value="Found">
                            <label class="filter-chip" for="typeFound">Found</label>
                        </div>
                    </div>

                    <div class="auth-field">
                        <label for="itemName">Item Title</label>
                        <input class="form-control" type="text" id="itemName" name="item_name"
                               placeholder="e.g. Black wireless earbuds" maxlength="150" required>
                    </div>

                    <div class="auth-field">
                        <label for="itemDescription">Description</label>
                        <textarea class="form-control" id="itemDescription" name="description" rows="4"
                                  placeholder="Describe the item, its color, and any distinguishing details." required></textarea>
                    </div>

                    <div class="row g-2">
                        <div class="col-md-6">
                            <div class="auth-field">
                                <label for="itemCategory">Category</label>
                                <select class="form-select" id="itemCategory" name="category_id" required>
                                    <option value="" selected disabled>Select category</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?= htmlspecialchars($category['category_id']) ?>"><?= htmlspecialchars($category['category_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="auth-field">
                                <label for="dateOccurred">Date Lost / Found</label>
                                <input class="form-control" type="date" id="dateOccurred" name="date_occurred"
                                       max="<?= date('Y-m-d') ?>" required>
                            </div>
                        </div>
                    </div>

                    <div class="row g-2">
                        <div class="col-md-6">
                            <div class="auth-field">
                                <label for="location">Location</label>
                                <input class="form-control" type="text" id="location" name="location"
                                       placeholder="e.g. NALLRC, Room 301" maxlength="200" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="auth-field">
                                <label for="photo">Item Photo <span class="text-muted fw-normal">(optional)</span></label>
                                <input class="form-control" type="file" id="photo" name="photo" accept="image/*">
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-warning py-2 small d-none align-items-center gap-2" id="categorySuggestion" role="alert">
                        <i class="bi bi-stars"></i>
                        <span>Suggested category: <strong id="suggestedCategory"></strong></span>
                        <button type="button" class="btn btn-sm btn-brand ms-auto" id="applySuggestion">Apply</button>
                        <button type="button" class="btn-close" id="dismissSuggestion" aria-label="Dismiss"></button>
                    </div>

                    <button class="btn auth-submit" type="submit">Submit report</button>
                </form>
            </div>
        </div>
    </section>
</main>

<script type="application/json" id="categoryKeywordMap"><?= json_encode($keywordMap) ?></script>

<?php require __DIR__ . '/includes/footer.php'; ?>
