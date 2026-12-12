
<!-- REPORT DETAILS MODAL -->

<div
    class="modal fade"
    id="reportDetailsModal"
    tabindex="-1"
    aria-labelledby="reportDetailsModalLabel"
    aria-hidden="true"
>
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">

        <div class="modal-content border-0 rounded-3 shadow">

            <!-- HEADER -->
            <div class="modal-header px-4 py-3">

                <div>
                    <h5 class="modal-title fw-bold" id="reportDetailsModalLabel">
                        Report Details
                    </h5>

                    <small class="text-muted" id="detailReportId">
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

            <!-- BODY -->
            <div class="modal-body p-4">

                <!-- ITEM IMAGE AND BASIC INFORMATION -->
                <div class="row g-4 align-items-center">

                    <!-- IMAGE -->
                    <div class="col-md-4">

                        <div
                            class="bg-light rounded-3 overflow-hidden d-flex align-items-center justify-content-center"
                            style="height: 180px;"
                            id="detailImageContainer"
                        >

                            <img
                                src=""
                                alt="Reported item"
                                id="detailImage"
                                class="d-none w-100 h-100 object-fit-cover"
                            >

                            <div
                                id="detailImagePlaceholder"
                                class="text-center text-secondary"
                            >
                                <i class="bi bi-image fs-1"></i>
                                <p class="small mb-0 mt-2">No image uploaded</p>
                            </div>

                        </div>

                    </div>

                    <!-- ITEM INFORMATION -->
                    <div class="col-md-8">

                        <div class="mb-2">
                            <span id="detailType" class="badge bg-danger-subtle text-danger">
                                Lost
                            </span>
                        </div>

                        <h4 class="fw-bold mb-1" id="detailItem">
                            Item Name
                        </h4>

                        <p class="text-muted small mb-3" id="detailCategory">
                            Category
                        </p>

                        <div class="d-flex align-items-center flex-wrap gap-2">

                            <span class="text-muted small">
                                Current Status:
                            </span>

                            <span id="detailStatus" class="badge bg-primary-subtle text-primary">
                                Active
                            </span>

                        </div>

                    </div>

                </div>

                <hr class="my-4">

                <!-- REPORT INFORMATION -->
                <div class="mb-4">

                    <h6 class="fw-bold mb-3">
                        <i class="bi bi-file-earmark-text me-2 text-secondary"></i>
                        Report Information
                    </h6>

                    <div class="row g-3">

                        <div class="col-md-6">
                            <div class="bg-light rounded-3 p-3 h-100">
                                <small class="text-muted d-block mb-1">Report ID</small>
                                <span class="fw-semibold" id="detailId">-</span>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="bg-light rounded-3 p-3 h-100">
                                <small class="text-muted d-block mb-1">Report Type</small>
                                <span class="fw-semibold" id="detailTypeText">-</span>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="bg-light rounded-3 p-3 h-100">
                                <small class="text-muted d-block mb-1">Category</small>
                                <span class="fw-semibold" id="detailCategoryText">-</span>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="bg-light rounded-3 p-3 h-100">
                                <small class="text-muted d-block mb-1">Date Reported</small>
                                <span class="fw-semibold" id="detailDate">-</span>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="bg-light rounded-3 p-3 h-100">
                                <small class="text-muted d-block mb-1">Location</small>
                                <span class="fw-semibold" id="detailLocation">-</span>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="bg-light rounded-3 p-3 h-100">
                                <small class="text-muted d-block mb-1">Current Status</small>
                                <span class="fw-semibold" id="detailStatusText">-</span>
                            </div>
                        </div>

                    </div>

                </div>

                <hr class="my-4">

                <!-- DESCRIPTION -->
                <div class="mb-4">

                    <h6 class="fw-bold mb-3">
                        <i class="bi bi-card-text me-2 text-secondary"></i>
                        Description
                    </h6>

                    <div class="bg-light rounded-3 p-3">

                        <p
                            id="detailDescription"
                            class="text-secondary small mb-0"
                            style="white-space: pre-line;"
                        >
                            No description provided.
                        </p>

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

                            <div class="bg-light rounded-3 p-3 h-100">

                                <small class="text-muted d-block mb-1">
                                    Reported By
                                </small>

                                <span class="fw-semibold" id="detailReporter">
                                    -
                                </span>

                            </div>

                        </div>

                        <div class="col-md-6">

                            <div class="bg-light rounded-3 p-3 h-100">

                                <small class="text-muted d-block mb-1">
                                    Contact Information
                                </small>

                                <span class="fw-semibold" id="detailContact">
                                    -
                                </span>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

            <!-- FOOTER -->
            <div class="modal-footer px-4 py-3">

                <button
                    type="button"
                    class="btn btn-light border px-4"
                    data-bs-dismiss="modal"
                >
                    Close
                </button>

            </div>

        </div>

    </div>
</div>
