<?php
require __DIR__ . '/includes/init.php';
requireLogin();

$currentUser = currentUser();
$adminMode = ($currentUser['role'] ?? '') === 'Admin' && ($_GET['source'] ?? '') === 'admin';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();
    $in = postData();
    $photo = $_FILES['photo'] ?? null;
    $errors = validateReport($in, $photo);
    if (!$errors) {
        try {
            $path = $photo && $photo['error'] === UPLOAD_ERR_OK ? savePhoto($photo) : null;
        } catch (RuntimeException $uploadError) {
            $errors['photo'] = $uploadError->getMessage();
            $path = null;
        }
    }
    if (!$errors) {
        $id = createReport($in, $path, currentUser()['id'], $adminMode);
        if ($adminMode) {
            $_SESSION['success'] = 'Report #' . $id . ' was posted successfully.';
            redirect('../admin/reports.php');
        }
        setFlash('success', $in['type'] === 'Found'
            ? 'Your Found report is posted. FaMO has been notified. Please bring the item to the FaMO office when you can.'
            : 'Your Lost report is posted.');
        redirect("report-view.php?id=$id");
    }
}

$type = $_POST['type'] ?? (($_GET['type'] ?? '') === 'found' ? 'Found' : 'Lost');
$pageTitle = ($adminMode ? 'Post a Report (Admin)' : 'Report an Item') . ' | ISKONEK';
$activePage = 'report';
$pageScripts = ['report-form'];
require __DIR__ . '/includes/header.php';
?>
<main>
    <section class="page-hero">
        <div class="container">
            <span class="eyebrow"><?= $adminMode ? 'ADMIN REPORT' : 'NEW REPORT' ?></span>
            <h1 class="page-title">Report an item</h1>
            <p class="page-intro">The more specific you are, the easier it is to find the owner or the item.</p>
        </div>
    </section>

    <section class="page-section">
        <div class="container form-panel">
            <form method="post" enctype="multipart/form-data" id="reportForm" class="panel row g-3"
                  data-keywords="<?= e(json_encode(CATEGORIES)) ?>">
                <?= csrfField() ?>

                <div class="col-12">
                    <label class="form-label d-block">What happened?</label>
                    <div class="type-toggle d-flex gap-2">
                        <?php foreach (['Lost' => 'I lost something', 'Found' => 'I found something'] as $value => $text): ?>
                            <input type="radio" class="btn-check" name="type" id="type<?= $value ?>" value="<?= $value ?>" <?= $type === $value ? 'checked' : '' ?>>
                            <label class="btn btn-outline-brand" for="type<?= $value ?>"><?= $text ?></label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <?= field('name', 'Item name', ['col' => 'col-md-6', 'placeholder' => 'e.g. Umbrella / Payong', 'hint' => 'English or Filipino is fine.']) ?>
                <div class="col-md-6">
                    <?= field('category', 'Category', ['type' => 'select', 'col' => 'col-12 p-0', 'placeholder' => 'Select category', 'options' => optionsFrom(array_keys(CATEGORIES))]) ?>
                    <div class="suggestion" id="categoryHint"></div>
                </div>

                <?= field('brand', 'Brand', ['col' => 'col-md-6', 'required' => false, 'placeholder' => 'e.g. BLK, Nike', 'hint' => 'Leave blank if it has no brand.']) ?>
                <?= field('color', 'Color', ['col' => 'col-md-6', 'placeholder' => 'e.g. Black with red strap']) ?>

                <?= field('description', 'Short description', ['type' => 'textarea', 'rows' => 3,
                    'placeholder' => 'Anything that helps identify it: scratches, stickers, marks, what is inside. e.g. May gasgas sa gilid, may sticker na bituin sa gitna.']) ?>

                <?= field('date', 'Date', ['type' => 'date', 'col' => 'col-md-4', 'default' => date('Y-m-d'), 'attrs' => 'max="' . date('Y-m-d') . '"']) ?>
                <?= field('location', 'Location', ['col' => 'col-md-8', 'placeholder' => 'Where was it lost or found? e.g. Library, Room 204']) ?>

                <div class="col-12">
                    <label class="form-label" for="photo">Photo <span class="text-muted fw-normal" data-show-for="Lost">(optional)</span><span class="text-danger" data-show-for="Found">(required)</span></label>
                    <input type="file" class="form-control <?= isset($errors['photo']) ? 'is-invalid' : '' ?>" id="photo" name="photo"
                           accept="image/jpeg,image/png,image/webp" data-max-mb="<?= UPLOAD_MAX_MB ?>">
                    <?php if (isset($errors['photo'])): ?><div class="invalid-feedback"><?= e($errors['photo']) ?></div><?php endif; ?>
                    <div class="form-text">JPG, PNG or WEBP, up to <?= UPLOAD_MAX_MB ?> MB.</div>
                    <img id="photoPreview" class="photo-preview mt-2 d-none" alt="Photo preview">
                </div>

                <div class="col-12 d-none" data-show-for="Found">
                    <div class="alert alert-info small mb-0"><i class="bi bi-info-circle me-1"></i>
                        You can keep the item with you until you are able to bring it to the FaMO office. FaMO is notified as soon as you post this report.</div>
                </div>

                <div class="col-12">
                    <label class="form-label d-block">Who can see your details?</label>
                    <p class="small text-muted mb-2">Your name, program and section are always shown on the report. Your student number is never shown.</p>
                    <div class="form-check"><input class="form-check-input" type="checkbox" name="show_email" id="showEmail" <?= isset($_POST['show_email']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="showEmail">Also show my email on this report</label></div>
                    <div class="form-check"><input class="form-check-input" type="checkbox" name="show_contact" id="showContact" <?= isset($_POST['show_contact']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="showContact">Also show my mobile number on this report</label></div>
                </div>

                <div class="col-12 d-flex gap-2 justify-content-end">
                    <a href="<?= $adminMode ? '../admin/reports.php' : 'browse.php' ?>" class="btn btn-outline-brand">Cancel</a>
                    <button type="submit" class="btn btn-brand">Post report</button>
                </div>
            </form>
        </div>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
