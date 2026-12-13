
<?php
$availableReports = $availableReports ?? [];
$categoryOptions = $categoryOptions ?? [];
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

                    <input type="hidden" name="action" value="add_custody">

                    <!-- ITEM INFORMATION -->
                    <h6 class="fw-bold mb-3">
                        <i class="bi bi-box-seam me-2 text-secondary"></i>
                        Item Information
                    </h6>

                    <div class="row g-3 mb-4">

                        <div class="col-md-6">
                            <label for="custodyItemName" class="form-label fw-semibold">
                                Item Name
                            </label>
                            <input
                                type="text"
                                class="form-control"
                                id="custodyItemName"
                                name="item_name"
                                placeholder="e.g. Black Leather Wallet"
                                required
                            >
                        </div>

                        <div class="col-md-6">
                            <label for="custodyCategory" class="form-label fw-semibold">
                                Category
                            </label>
                            <select
                                class="form-select"
                                id="custodyCategory"
                                name="category"
                                required
                            >
                                <option value="">Select Category</option>
                                <?php foreach ($categoryOptions as $category): ?>
                                    <option><?= custodyEscape($category) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12">
                            <label for="custodyDescription" class="form-label fw-semibold">
                                Item Description
                            </label>
                            <textarea
                                class="form-control"
                                id="custodyDescription"
                                name="description"
                                rows="3"
                                placeholder="Describe the item's appearance and identifying features."
                            ></textarea>
                        </div>

                    </div>

                    <hr class="my-4">

                    <!-- REPORT REFERENCE -->
                    <h6 class="fw-bold mb-3">
                        <i class="bi bi-file-earmark-text me-2 text-secondary"></i>
                        Related Report
                    </h6>

                    <div class="row g-3 mb-4">

                        <div class="col-md-6">
                            <label for="custodyReportId" class="form-label fw-semibold">
                                Report ID
                            </label>
                            <select
                                class="form-select"
                                id="custodyReportId"
                                name="report_id"
                                required
                            >
                                <option value="" selected disabled>Select a report</option>
                                <?php foreach ($availableReports as $report): ?>
                                    <option
                                        value="<?= (int) $report['report_id'] ?>"
                                        data-item-name="<?= custodyEscape($report['item_name']) ?>"
                                        data-category="<?= custodyEscape($report['category_name']) ?>"
                                        data-description="<?= custodyEscape($report['description']) ?>"
                                    >
                                        #<?= (int) $report['report_id'] ?> - <?= custodyEscape($report['item_name']) ?> (<?= custodyEscape($report['report_type']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text">
                                Only active reports that are not already in custody are listed.
                            </div>
                        </div>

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

                    <hr class="my-4">

                    <!-- CUSTODY INFORMATION -->
                    <h6 class="fw-bold mb-3">
                        <i class="bi bi-building me-2 text-secondary"></i>
                        Custody Information
                    </h6>

                    <div class="row g-3">

                        <div class="col-md-6">
                            <label for="custodyReceivedBy" class="form-label fw-semibold">
                                Received By
                            </label>
                            <input
                                type="text"
                                class="form-control"
                                id="custodyReceivedBy"
                                name="received_by"
                                placeholder="Name of receiving staff"
                                required
                            >
                        </div>

                        <div class="col-md-6">
                            <label for="custodyStorageLocation" class="form-label fw-semibold">
                                Storage Location
                            </label>
                            <input
                                type="text"
                                class="form-control"
                                id="custodyStorageLocation"
                                name="storage_location"
                                placeholder="e.g. Lost and Found Office - Cabinet A"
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
                    class="btn btn-danger px-4"
                >
                    <i class="bi bi-plus-lg me-1"></i>
                    Add Record
                </button>
            </div>

        </div>
    </div>
</div>
