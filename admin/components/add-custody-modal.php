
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

                    <div class="row g-2 mb-3">
                        <div class="col-md-8">
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                                <input type="search" id="availableReportSearch" class="form-control" placeholder="Search all eligible Found reports..." autocomplete="off">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <select id="availableReportCategory" class="form-select" aria-label="Filter reports by category">
                                <option value="">All Categories</option>
                            </select>
                        </div>
                    </div>

                    <div class="small text-muted mb-2" id="availableReportCount" aria-live="polite">Open this window to load Found reports.</div>
                    <div class="custody-report-grid mb-2" id="availableCustodyReports" aria-live="polite">
                        <p class="text-muted small mb-0">Found reports will load when this window opens.</p>
                    </div>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <small class="text-muted" id="availableReportPageInfo"> </small>
                        <nav aria-label="Found reports pagination">
                            <ul class="pagination pagination-sm mb-0" id="availableReportPagination"></ul>
                        </nav>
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
