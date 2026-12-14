
<?php
$availableReports = $availableReports ?? [];
?>

<!-- ADD CUSTODY RECORD MODAL -->

<div
    class="modal fade"
    id="addCustodyModal"
    tabindex="-1"
    aria-labelledby="addCustodyModalLabel"
    aria-hidden="true"
>
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 rounded-3 shadow">

            <!-- HEADER -->
            <div class="modal-header px-4 py-3">
                <div>
                    <h5 class="modal-title fw-bold" id="addCustodyModalLabel">
                        Add Custody Record
                    </h5>
                    <small class="text-muted">
                        Register an item physically received by the university.
                    </small>
                </div>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="Close"
                ></button>
            </div>

            <!-- BODY -->
            <div class="modal-body p-4">

                <form id="addCustodyForm" method="post" action="item-custody.php">
                    <?= csrfField() ?>

                    <input type="hidden" name="action" value="add_custody">

                    <!-- REPORT SELECTION -->
                    <h6 class="fw-bold mb-3">
                        <i class="bi bi-box-seam me-2 text-secondary"></i>
                        Select a Report
                    </h6>

                    <div class="custody-report-grid mb-3">
                        <?php if (!$availableReports): ?>
                            <p class="text-muted small mb-0">No active reports are available for custody.</p>
                        <?php endif; ?>

                        <?php foreach ($availableReports as $report): ?>
                            <?php
                            $photo = trim((string) ($report['photo_path'] ?? ''));
                            $isRemotePhoto = preg_match('#^https?://#i', $photo) === 1;
                            $relativePhoto = ltrim($photo, '/');
                            $hasPhoto = $isRemotePhoto
                                || str_starts_with($relativePhoto, 'assets/uploads/')
                                || str_starts_with($relativePhoto, 'uploads/');
                            $photoSrc = $isRemotePhoto ? $photo : '../' . $relativePhoto;
                            ?>
                            <button
                                type="button"
                                class="custody-report-card"
                                data-report-id="<?= (int) $report['report_id'] ?>"
                            >
                                <span class="custody-report-thumb">
                                    <?php if ($hasPhoto): ?>
                                        <img src="<?= custodyEscape($photoSrc) ?>" alt="<?= custodyEscape($report['item_name']) ?>">
                                    <?php else: ?>
                                        <i class="bi bi-image" aria-hidden="true"></i>
                                    <?php endif; ?>

                                    <span class="status-pill <?= strtolower($report['report_type']) === 'found' ? 'status-found' : 'status-lost' ?>">
                                        <?= custodyEscape($report['report_type']) ?>
                                    </span>
                                </span>

                                <span class="custody-report-info">
                                    <span class="custody-report-title">
                                        #<?= (int) $report['report_id'] ?> - <?= custodyEscape($report['item_name']) ?>
                                    </span>
                                    <span class="custody-report-cat"><?= custodyEscape($report['category_name']) ?></span>
                                    <span class="custody-report-loc">
                                        <i class="bi bi-geo-alt"></i> <?= custodyEscape($report['location']) ?>
                                    </span>
                                </span>
                            </button>
                        <?php endforeach; ?>
                    </div>

                    <input type="hidden" name="report_id" id="custodyReportId" required>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="custodyDateReceived" class="form-label fw-semibold">
                                Date Received
                            </label>
                            <input
                                type="date"
                                class="form-control"
                                id="custodyDateReceived"
                                name="date_received"
                                required
                            >
                        </div>
                    </div>

                </form>

            </div>

            <!-- FOOTER -->
            <div class="modal-footer px-4 py-3">
                <button
                    type="button"
                    class="btn btn-light border px-4"
                    data-bs-dismiss="modal"
                >
                    Cancel
                </button>

                <button
                    type="submit"
                    form="addCustodyForm"
                    id="addCustodySubmitBtn"
                    class="btn btn-danger px-4"
                    disabled
                >
                    <i class="bi bi-plus-lg me-1"></i>
                    Add Record
                </button>
            </div>

        </div>
    </div>
</div>
