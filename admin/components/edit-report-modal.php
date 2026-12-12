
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

                    <small class="text-muted" id="editReportId">
                        Report ID
                    </small>
                </div>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="Close"
                ></button>

            </div>

            <!-- FORM -->
            <form id="editReportForm">

                <div class="modal-body p-4">

                    <input type="hidden" id="editId">

                    <!-- ITEM INFORMATION -->
                    <h6 class="fw-bold mb-3">
                        <i class="bi bi-box-seam me-2 text-secondary"></i>
                        Item Information
                    </h6>

                    <div class="row g-3 mb-4">

                        <div class="col-md-6">

                            <label for="editItem" class="form-label small fw-semibold">
                                Item Name
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="editItem"
                                required
                            >

                        </div>

                        <div class="col-md-6">

                            <label for="editCategory" class="form-label small fw-semibold">
                                Category
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="editCategory"
                                required
                            >

                        </div>

                        <div class="col-12">

                            <label for="editDescription" class="form-label small fw-semibold">
                                Item Description
                            </label>

                            <textarea
                                class="form-control"
                                id="editDescription"
                                rows="3"
                                placeholder="Describe the item..."
                            ></textarea>

                        </div>

                        <div class="col-12">

                            <label for="editImage" class="form-label small fw-semibold">
                                Item Image Path
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="editImage"
                                placeholder="assets/uploads/example.jpg"
                            >

                            <div class="form-text">
                                Enter the existing image path. Image uploads will be connected later.
                            </div>

                        </div>

                    </div>

                    <hr class="my-4">

                    <!-- REPORT INFORMATION -->
                    <h6 class="fw-bold mb-3">
                        <i class="bi bi-geo-alt me-2 text-secondary"></i>
                        Report Information
                    </h6>

                    <div class="row g-3 mb-4">

                        <div class="col-md-6">

                            <label for="editLocation" class="form-label small fw-semibold">
                                Location
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="editLocation"
                                required
                            >

                        </div>

                        <div class="col-md-6">

                            <label for="editDate" class="form-label small fw-semibold">
                                Date Reported
                            </label>

                            <input
                                type="date"
                                class="form-control"
                                id="editDate"
                                required
                            >

                        </div>

                    </div>

                    <hr class="my-4">

                    <!-- REPORTER INFORMATION -->
                    <h6 class="fw-bold mb-3">
                        <i class="bi bi-person me-2 text-secondary"></i>
                        Reporter Information
                    </h6>

                    <div class="row g-3">

                        <div class="col-md-6">

                            <label for="editReporter" class="form-label small fw-semibold">
                                Reporter Name
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="editReporter"
                                required
                            >

                        </div>

                        <div class="col-md-6">

                            <label for="editContact" class="form-label small fw-semibold">
                                Contact Information
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="editContact"
                                placeholder="Email or contact number"
                            >

                        </div>

                    </div>

                </div>

                <!-- FOOTER -->
                <div class="modal-footer px-4 py-3">

                    <button
                        type="button"
                        class="btn btn-light border"
                        data-bs-dismiss="modal"
                    >
                        Cancel
                    </button>

                    <button
                        type="submit"
                        class="btn btn-maroon px-4"
                    >
                        <i class="bi bi-check-lg me-1"></i>
                        Save Changes
                    </button>

                </div>

            </form>

        </div>

    </div>
</div>
