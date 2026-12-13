
<div class="modal fade" id="itemDetailsModal" tabindex="-1"
     aria-labelledby="itemDetailsTitle" aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title" id="itemDetailsTitle">Item details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <div class="row g-4">
                    <div class="col-md-5">
                        <div class="item-image item-image-placeholder" id="itemDetailImageWrap">
                            <img id="itemDetailImage" src="" alt="" class="d-none">
                            <i class="bi bi-image" id="itemDetailImageIcon" aria-hidden="true"></i>
                            <span id="itemDetailImageText">Item photo</span>
                            <span class="status-pill status-lost" id="itemDetailTypePill"></span>
                        </div>
                    </div>

                    <div class="col-md-7">
                        <span class="item-category d-none" id="itemDetailCategory"></span>
                        <h3 class="mb-1" id="itemDetailName"></h3>
                        <p class="item-description" id="itemDetailDescription"></p>

                        <div class="item-meta">
                            <span><i class="bi bi-geo-alt"></i> <span id="itemDetailLocation"></span></span>
                            <span><i class="bi bi-calendar3"></i> <span id="itemDetailDate"></span></span>
                        </div>

                        <ul class="list-unstyled small text-muted mb-0">
                            <li class="mb-1"><strong class="text-dark">Type:</strong> <span id="itemDetailType"></span></li>
                            <li class="mb-1"><strong class="text-dark">Status:</strong> <span id="itemDetailStatus"></span></li>
                            <li><strong class="text-dark">Reported by:</strong> <span id="itemDetailReporter"></span></li>
                        </ul>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
