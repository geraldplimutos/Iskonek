
<!-- EDIT REPORT MODAL -->

<div
    class="modal fade"
    id="editReportModal"
    tabindex="-1"
    aria-labelledby="editReportModalLabel"
    aria-hidden="true"
>
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 rounded-3 shadow">

            <!-- HEADER -->
            <div class="modal-header px-4 py-3">
                <div>
                    <h5 class="modal-title fw-bold" id="editReportModalLabel">
                        Edit Report
                    </h5>
                    <small class="text-muted" id="editReportId">Report ID</small>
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

                <form id="editReportForm" method="post" action="reports.php">
                    <?= csrfField() ?>

                    <input type="hidden" name="action" value="edit_report">
                    <input type="hidden" id="editReportPk" name="report_id">

                    <!-- ITEM INFORMATION -->
                    <div class="mb-4">
                        <h6 class="fw-bold mb-3">
                            <i class="bi bi-box-seam me-2 text-secondary"></i>
                            Item Information
                        </h6>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="editItem" class="form-label fw-semibold">Item Name</label>
                                <input type="text" class="form-control" id="editItem" name="item_name" required>
                            </div>

                            <div class="col-md-6">
                                <label for="editCategory" class="form-label fw-semibold">Category</label>
                                <input type="text" class="form-control" id="editCategory" name="category" required>
                            </div>
                            <div class="col-md-6">
                                <label for="editBrand" class="form-label fw-semibold">Brand</label>
                                <input type="text" class="form-control" id="editBrand" name="brand" maxlength="100">
                            </div>
                            <div class="col-md-6">
                                <label for="editColor" class="form-label fw-semibold">Color</label>
                                <input type="text" class="form-control" id="editColor" name="item_color" maxlength="100">
                            </div>

                            <div class="col-12">
                                <label for="editDescription" class="form-label fw-semibold">Description</label>
                                <textarea class="form-control" id="editDescription" name="description" rows="3"></textarea>
                            </div>

                            <div class="col-12">
                                <label for="editImage" class="form-label fw-semibold">Image URL</label>
                                <input type="text" class="form-control" id="editImage" name="photo_path" placeholder="Enter image URL">
                                <div class="form-text">Image upload integration can be added later.</div>
                            </div>
                        </div>
                    </div>

                    <hr class="my-4">

                    <!-- REPORT CLASSIFICATION -->
                    <div class="mb-4">
                        <h6 class="fw-bold mb-3">
                            <i class="bi bi-sliders me-2 text-secondary"></i>
                            Report Classification
                        </h6>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="editType" class="form-label fw-semibold">Report Type</label>
                                <select class="form-select" id="editType" name="report_type" required>
                                    <option value="Lost">Lost Item</option>
                                    <option value="Found">Found Item</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="editStatus" class="form-label fw-semibold">Report Status</label>
                                <select class="form-select" id="editStatus" name="status" required>
                                    <option value="Active">Active</option>
                                    <option value="In Custody">At FaMO</option>
                                    <option value="Resolved">Resolved</option>
                                    <option value="Archived">Archived</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <hr class="my-4">

                    <!-- LOCATION AND DATE -->
                    <div class="mb-4">
                        <h6 class="fw-bold mb-3">
                            <i class="bi bi-geo-alt me-2 text-secondary"></i>
                            Location and Date
                        </h6>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="editLocation" class="form-label fw-semibold">Location</label>
                                <input type="text" class="form-control" id="editLocation" name="location" required>
                            </div>

                            <div class="col-md-6">
                                <label for="editDate" class="form-label fw-semibold">Date Reported</label>
                                <input type="date" class="form-control" id="editDate" name="date_occurred" required>
                            </div>
                        </div>
                    </div>

                    <hr class="my-4">

                    <!-- REPORTER INFORMATION -->
                    <div>
                        <h6 class="fw-bold mb-3">
                            <i class="bi bi-person me-2 text-secondary"></i>
                            Reporter Information
                        </h6>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="editReporter" class="form-label fw-semibold">Reporter Name</label>
                                <input type="text" class="form-control" id="editReporter" required>
                            </div>

                            <div class="col-md-6">
                                <label for="editContact" class="form-label fw-semibold">Contact Information</label>
                                <input type="text" class="form-control" id="editContact">
                            </div>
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
                    form="editReportForm"
                    class="btn btn-danger px-4"
                >
                    <i class="bi bi-check-lg me-1"></i>
                    Save Changes
                </button>
            </div>

        </div>
    </div>
</div>
