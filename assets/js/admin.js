
document.addEventListener('DOMContentLoaded', function () {

    'use strict';

    // ==========================================
    // SHARED HELPERS
    // ==========================================

    const $ = (selector, parent = document) =>
        parent.querySelector(selector);

    const $$ = (selector, parent = document) =>
        Array.from(parent.querySelectorAll(selector));

    const getElement = id => document.getElementById(id);

    function getLocalDateValue() {
        const date = new Date();

        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');

        return `${year}-${month}-${day}`;
    }

    function formatDate(dateValue) {
        if (!dateValue) return '-';

        const date = new Date(`${dateValue}T00:00:00`);

        if (Number.isNaN(date.getTime())) {
            return dateValue;
        }

        return date.toLocaleDateString('en-PH', {
            year: 'numeric',
            month: 'short',
            day: 'numeric'
        });
    }

    function escapeHTML(value) {
        return String(value ?? '').replace(/[&<>"']/g, character => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        })[character]);
    }

    function setText(id, value, fallback = '-') {
        const element = getElement(id);

        if (element) {
            element.textContent = value || fallback;
        }
    }

    function setValue(id, value) {
        const element = getElement(id);

        if (element) {
            element.value = value ?? '';
        }
    }

    function showModal(element) {
        if (!element || !window.bootstrap?.Modal) return null;

        const modal = bootstrap.Modal.getOrCreateInstance(element);
        modal.show();

        return modal;
    }

    function hideModal(element) {
        if (!element || !window.bootstrap?.Modal) return;

        bootstrap.Modal.getInstance(element)?.hide();
    }

    function parseJSON(value, fallback = []) {
        try {
            return JSON.parse(value || JSON.stringify(fallback));
        } catch {
            return fallback;
        }
    }


    // ==========================================
    // ADMIN SIDEBAR
    // ==========================================

    const sidebar = getElement('adminSidebar');
    const backdrop = getElement('sidebarBackdrop');

    function openSidebar() {
        sidebar?.classList.add('show');
        backdrop?.classList.add('show');

        document.body.style.overflow = 'hidden';
    }

    function closeSidebar() {
        sidebar?.classList.remove('show');
        backdrop?.classList.remove('show');

        document.body.style.overflow = '';
    }

    getElement('sidebarToggle')?.addEventListener('click', openSidebar);
    getElement('sidebarClose')?.addEventListener('click', closeSidebar);
    backdrop?.addEventListener('click', closeSidebar);

    window.addEventListener('resize', function () {
        if (window.innerWidth >= 992) {
            closeSidebar();
        }
    });


    // ==========================================
    // REPORT MANAGEMENT
    // ==========================================

    const reportStatusClasses = {
        Active: 'status-badge active report-status-badge',
        'In Custody': 'status-badge in-custody report-status-badge',
        Resolved: 'status-badge resolved report-status-badge',
        Archived: 'status-badge archived report-status-badge'
    };

    function getReportId(button) {
        return button?.dataset.id || button?.dataset.reportId || '';
    }

    // VIEW REPORT DETAILS

    document.addEventListener('click', function (event) {
        const button = event.target.closest('.view-report-btn');

        if (!button) return;

        const data = button.dataset;

        const fields = {
            detailReportId: getReportId(button),
            detailItem: data.item,
            detailType: data.type,
            detailCategory: data.category,
            detailLocation: data.location,
            detailDate: data.date,
            detailReporter: data.reporter,
            detailStatus: data.status,
            detailDescription: data.description,
            detailContact: data.contact
        };

        Object.entries(fields).forEach(([id, value]) => {
            setText(id, value);
        });

        const imageContainer = getElement('detailImageContainer');
        const imageElement = getElement('detailImage');

        if (imageContainer && imageElement) {
            if (data.image) {
                imageElement.src = data.image;
                imageContainer.classList.remove('d-none');
            } else {
                imageElement.removeAttribute('src');
                imageContainer.classList.add('d-none');
            }
        }
    });


    // EDIT REPORT

    document.addEventListener('click', function (event) {
        const button = event.target.closest('.edit-report-btn');

        if (!button) return;

        const data = button.dataset;

        const fields = {
            editReportId: getReportId(button),
            editItemName: data.item,
            editCategory: data.category,
            editLocation: data.location,
            editReportDate: data.date,
            editReporterName: data.reporter,
            editDescription: data.description,
            editContact: data.contact,
            editReportType: data.type,
            editReportStatus: data.status
        };

        Object.entries(fields).forEach(([id, value]) => {
            setValue(id, value);
        });
    });


    // REPORT ARCHIVE / RESTORE CONFIRMATION

    const reportArchiveModal = getElement('archiveConfirmationModal');
    const reportRestoreModal = getElement('restoreConfirmationModal');

    let selectedReportButton = null;

    function openReportConfirmation(button, modalElement, action) {
        if (!modalElement) {
            alert('Confirmation modal could not be found.');
            return;
        }

        selectedReportButton = button;

        const itemName = button.dataset.item || 'this report';
        const message = $('.modal-body p', modalElement);

        if (message) {
            message.textContent = action === 'archive'
                ? `Are you sure you want to archive "${itemName}"?`
                : `Are you sure you want to restore "${itemName}"?`;
        }

        showModal(modalElement);
    }

    // OPEN ARCHIVE CONFIRMATION

    document.addEventListener('click', function (event) {
        const button = event.target.closest('.archive-report-btn');

        if (!button) return;

        openReportConfirmation(
            button,
            reportArchiveModal,
            'archive'
        );
    });

    // OPEN RESTORE CONFIRMATION

    document.addEventListener('click', function (event) {
        const button = event.target.closest('.restore-report-btn');

        if (!button) return;

        openReportConfirmation(
            button,
            reportRestoreModal,
            'restore'
        );
    });

    // UPDATE REPORT STATUS

    function updateReportStatus(button, status) {
        if (!button) return;

        const row = button.closest('tr');

        if (!row) return;

        const badge = $('.report-status-badge', row);

        if (badge) {
            badge.textContent = status;
            badge.className =
                reportStatusClasses[status] ||
                'status-badge report-status-badge';
        }

        const isArchived = status === 'Archived';

        button.className = isArchived
            ? 'btn btn-sm btn-outline-success restore-report-btn'
            : 'btn btn-sm btn-outline-secondary archive-report-btn';

        button.innerHTML = isArchived
            ? '<i class="bi bi-arrow-counterclockwise"></i>'
            : '<i class="bi bi-archive"></i>';

        button.title = isArchived ? 'Restore Report' : 'Archive Report';
        button.dataset.status = status;

        // Keep the original report information available.
        if (!isArchived) {
            delete button.dataset.previousStatus;
        }
    }

    // CONFIRM ARCHIVE

    getElement('confirmArchiveRecordBtn')?.addEventListener('click', function () {

        if (!selectedReportButton) return;

        const currentStatus =
            selectedReportButton.closest('tr')
                ?.querySelector('.report-status-badge')
                ?.textContent.trim() || 'Active';

        selectedReportButton.dataset.previousStatus = currentStatus;

        updateReportStatus(selectedReportButton, 'Archived');

        hideModal(reportArchiveModal);
        selectedReportButton = null;
    });

    // CONFIRM RESTORE

    getElement('confirmRestoreRecordBtn')?.addEventListener('click', function () {

        if (!selectedReportButton) return;

        const previousStatus =
            selectedReportButton.dataset.previousStatus || 'Active';

        updateReportStatus(selectedReportButton, previousStatus);

        hideModal(reportRestoreModal);
        selectedReportButton = null;
    });

    // CLEAR SELECTION WHEN MODAL CLOSES

    reportArchiveModal?.addEventListener('hidden.bs.modal', function () {
        selectedReportButton = null;
    });

    reportRestoreModal?.addEventListener('hidden.bs.modal', function () {
        selectedReportButton = null;
    });


    // DELETE REPORT

    document.addEventListener('click', function (event) {
        const button = event.target.closest('.delete-report-btn');

        if (!button) return;

        const reportId = button.dataset.id || 'this report';

        if (!confirm(`Are you sure you want to permanently delete ${reportId} from the current view?`)) {
            return;
        }

        button.closest('tr')?.remove();
    });


    // ==========================================
    // CUSTODY HISTORY
    // ==========================================

    let activeCustodyButton = null;

    function getCustodyHistory(button) {
        return parseJSON(button?.dataset.history, []);
    }

    function renderCustodyHistory(button) {
        const timeline = getElement('custodyHistoryTimeline');
        const count = getElement('custodyHistoryCount');

        if (!timeline || !button) return;

        const history = getCustodyHistory(button);

        timeline.innerHTML = '';

        if (count) {
            count.textContent =
                `${history.length} ${history.length === 1 ? 'Activity' : 'Activities'}`;
        }

        if (history.length === 0) {
            timeline.innerHTML = `
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-clock-history fs-3 d-block mb-2"></i>
                    <small>No activity history available.</small>
                </div>
            `;

            return;
        }

        const icons = {
            created: 'bi-plus-circle',
            updated: 'bi-pencil-square',
            status: 'bi-arrow-repeat',
            claimed: 'bi-box-arrow-up-right'
        };

        history.slice().reverse().forEach(activity => {

            const item = document.createElement('div');
            item.className = 'custody-history-item';

            const iconWrapper = document.createElement('div');
            iconWrapper.className = 'custody-history-icon';

            const icon = document.createElement('i');
            icon.className =
                `bi ${icons[activity.type] || 'bi-activity'}`;

            iconWrapper.appendChild(icon);

            const content = document.createElement('div');
            content.className = 'custody-history-content';

            const title = document.createElement('div');
            title.className = 'custody-history-title';
            title.textContent = activity.title || 'Activity';

            const description = document.createElement('div');
            description.className = 'custody-history-description';
            description.textContent = activity.description || '';

            const meta = document.createElement('div');
            meta.className = 'custody-history-meta';

            const timestamp = activity.timestamp
                ? new Date(activity.timestamp).toLocaleString()
                : '-';

            meta.textContent =
                `${activity.performedBy || 'Administrator'} • ${timestamp}`;

            content.append(title, description, meta);
            item.append(iconWrapper, content);

            timeline.appendChild(item);
        });
    }

    function addCustodyHistory(button, type, title, description) {
        if (!button) return;

        const history = getCustodyHistory(button);

        history.push({
            type,
            title,
            description,
            performedBy: 'Administrator',
            timestamp: new Date().toISOString()
        });

        button.dataset.history = JSON.stringify(history);

        if (activeCustodyButton === button) {
            renderCustodyHistory(button);
        }
    }


    // ==========================================
    // CUSTODY STATUS HELPERS
    // ==========================================

    const custodyStatusClasses = {
        Available: 'bg-success-subtle text-success',
        Claimed: 'bg-primary-subtle text-primary',
        Disposed: 'bg-secondary-subtle text-secondary'
    };

    function getCustodyStatusClass(status) {
        return custodyStatusClasses[status] || 'bg-light text-dark';
    }

    function updateCustodyStatusBadge(element, status) {
        if (!element) return;

        element.textContent = status;
        element.className =
            `badge ${getCustodyStatusClass(status)}`;
    }


    // ==========================================
    // CUSTODY SUMMARY COUNTERS
    // ==========================================

    function updateCustodyCount() {
        const tableBody = getElement('custodyTableBody');

        if (!tableBody) return;

        const rows = $$('tr', tableBody);

        const counts = {
            Available: 0,
            Claimed: 0,
            Disposed: 0
        };

        rows.forEach(row => {
            const button = $('.view-custody-btn', row);

            if (button && Object.hasOwn(counts, button.dataset.status)) {
                counts[button.dataset.status]++;
            }
        });

        setText('totalCustodyCount', rows.length);
        setText('availableCustodyCount', counts.Available);
        setText('claimedCustodyCount', counts.Claimed);
        setText('disposedCustodyCount', counts.Disposed);
    }


    // ==========================================
    // CUSTODY PAGINATION
    // ==========================================

    const custodyTableBody = getElement('custodyTableBody');
    const custodyPagination = getElement('custodyPagination');
    const custodyPaginationInfo = getElement('custodyPaginationInfo');

    let custodyCurrentPage = 1;

    const custodyRowsPerPage = 5;

    function renderCustodyPagination() {
        if (!custodyTableBody || !custodyPagination) return;

        const rows = $$('tr', custodyTableBody)
            .filter(row => !row.classList.contains('empty-custody-row'));

        const totalRecords = rows.length;
        const totalPages = Math.ceil(totalRecords / custodyRowsPerPage);

        custodyCurrentPage = Math.min(
            Math.max(1, custodyCurrentPage),
            Math.max(1, totalPages)
        );

        const startIndex = (custodyCurrentPage - 1) * custodyRowsPerPage;
        const endIndex = Math.min(
            startIndex + custodyRowsPerPage,
            totalRecords
        );

        rows.forEach((row, index) => {
            row.classList.toggle(
                'd-none',
                index < startIndex || index >= endIndex
            );
        });

        if (custodyPaginationInfo) {
            custodyPaginationInfo.textContent = totalRecords === 0
                ? 'Showing 0 records'
                : `Showing ${startIndex + 1}–${endIndex} of ${totalRecords} records`;
        }

        custodyPagination.innerHTML = '';

        if (totalPages <= 1) return;

        function addPageButton(label, page, disabled = false, active = false) {
            const item = document.createElement('li');

            item.className =
                `page-item ${disabled ? 'disabled' : ''} ${active ? 'active' : ''}`;

            const button = document.createElement('button');

            button.type = 'button';
            button.className = 'page-link';
            button.textContent = label;
            button.disabled = disabled;

            button.addEventListener('click', function () {
                custodyCurrentPage = page;
                renderCustodyPagination();
            });

            item.appendChild(button);
            custodyPagination.appendChild(item);
        }

        addPageButton(
            'Previous',
            custodyCurrentPage - 1,
            custodyCurrentPage === 1
        );

        for (let page = 1; page <= totalPages; page++) {
            addPageButton(
                page,
                page,
                false,
                page === custodyCurrentPage
            );
        }

        addPageButton(
            'Next',
            custodyCurrentPage + 1,
            custodyCurrentPage === totalPages
        );
    }


    // ==========================================
    // ADD CUSTODY RECORD
    // ==========================================

    const addCustodyForm = getElement('addCustodyForm');

    addCustodyForm?.addEventListener('submit', function (event) {
        event.preventDefault();

        if (!addCustodyForm.checkValidity()) {
            addCustodyForm.reportValidity();
            return;
        }

        const formData = Object.fromEntries(
            new FormData(addCustodyForm).entries()
        );

        if (!custodyTableBody) return;

        const sequences = $$('.custody-id').map(element =>
            Number(element.dataset.sequence || 0)
        );

        const nextSequence = Math.max(0, ...sequences) + 1;

        const custodyId =
            `CUS-${String(nextSequence).padStart(4, '0')}`;

        const receivedDate =
            formData.date_received || getLocalDateValue();

        const row = document.createElement('tr');

        row.innerHTML = `
            <td>
                <span
                    class="fw-semibold text-danger custody-id"
                    data-sequence="${nextSequence}"
                >${custodyId}</span>
            </td>

            <td>
                <div class="fw-semibold">${escapeHTML(formData.item_name)}</div>
                <small class="text-muted">${escapeHTML(formData.category)}</small>
            </td>

            <td>${escapeHTML(formData.report_id || '-')}</td>

            <td>${formatDate(receivedDate)}</td>

            <td>${escapeHTML(formData.storage_location)}</td>

            <td>
                <span class="badge ${getCustodyStatusClass('Available')} custody-row-status">
                    Available
                </span>
            </td>

            <td>
                <button
                    type="button"
                    class="btn btn-sm btn-outline-danger view-custody-btn"
                    data-bs-toggle="modal"
                    data-bs-target="#custodyDetailsModal"
                    data-custody-id="${custodyId}"
                    data-report-id="${escapeHTML(formData.report_id)}"
                    data-item-name="${escapeHTML(formData.item_name)}"
                    data-category="${escapeHTML(formData.category)}"
                    data-description="${escapeHTML(formData.description)}"
                    data-date-received="${escapeHTML(receivedDate)}"
                    data-received-by="${escapeHTML(formData.received_by)}"
                    data-storage-location="${escapeHTML(formData.storage_location)}"
                    data-status="Available"
                    data-claimed-by=""
                    data-claimant-student-id=""
                    data-date-claimed=""
                    data-release-remarks=""
                    data-history="[]"
                >
                    <i class="bi bi-eye"></i>
                    View
                </button>
            </td>
        `;

        custodyTableBody.prepend(row);

        const viewButton = $('.view-custody-btn', row);

        addCustodyHistory(
            viewButton,
            'created',
            'Custody Record Created',
            `A new custody record was created for ${formData.item_name}.`
        );

        updateCustodyCount();

        custodyCurrentPage = 1;
        renderCustodyPagination();

        hideModal(getElement('addCustodyModal'));

        addCustodyForm.reset();

        setValue('custodyDateReceived', getLocalDateValue());
    });


    // ==========================================
    // VIEW CUSTODY DETAILS
    // ==========================================

    document.addEventListener('click', function (event) {
        const button = event.target.closest('.view-custody-btn');

        if (!button) return;

        activeCustodyButton = button;

        const data = button.dataset;

        const fields = {
            detailCustodyId: data.custodyId,
            detailCustodyItem: data.itemName,
            detailCustodyCategory: data.category,
            detailCustodyDescription: data.description,
            detailCustodyReportId: data.reportId,
            detailCustodyDateReceived: formatDate(data.dateReceived),
            detailCustodyReceivedBy: data.receivedBy,
            detailCustodyLocation: data.storageLocation
        };

        Object.entries(fields).forEach(([id, value]) => {
            setText(id, value);
        });

        updateCustodyStatusBadge(
            getElement('detailCustodyStatus'),
            data.status || 'Available'
        );

        const isClaimed = data.status === 'Claimed';

        getElement('custodyClaimInformation')
            ?.classList.toggle('d-none', !isClaimed);

        getElement('printCustodyReceiptBtn')
            ?.classList.toggle('d-none', !isClaimed);

        setText('detailCustodyClaimedBy', data.claimedBy);
        setText('detailCustodyClaimantStudentId', data.claimantStudentId);
        setText('detailCustodyDateClaimed', formatDate(data.dateClaimed));
        setText('detailCustodyReleaseRemarks', data.releaseRemarks);

        setValue('custodyClaimantName', data.claimedBy);
        setValue('custodyClaimantStudentId', data.claimantStudentId);
        setValue('custodyDateClaimed', data.dateClaimed || getLocalDateValue());
        setValue('custodyReleaseRemarks', data.releaseRemarks);

        setValue('editCustodyStatus', data.status || 'Available');

        getElement('editCustodyStatus')?.classList.add('d-none');
        getElement('custodyClaimForm')?.classList.add('d-none');

        const statusButton = getElement('updateCustodyStatusBtn');

        if (statusButton) {
            statusButton.classList.remove('d-none');

            statusButton.innerHTML = `
                <i class="bi bi-arrow-repeat me-1"></i>
                Update Status
            `;
        }

        getElement('confirmCustodyClaimBtn')
            ?.classList.add('d-none');

        setCustodyEditMode(false);

        renderCustodyHistory(button);
    });


    // ==========================================
    // CUSTODY EDIT MODE
    // ==========================================

    function setCustodyEditMode(isEditing) {
        $$('#custodyDetailsModal .custody-view-value')
            .forEach(element => {
                element.classList.toggle('d-none', isEditing);
            });

        $$('#custodyDetailsModal .custody-edit-field')
            .forEach(element => {
                element.classList.toggle('d-none', !isEditing);
            });

        getElement('editCustodyStatus')?.classList.add('d-none');
        getElement('custodyClaimForm')?.classList.add('d-none');

        getElement('editCustodyFromDetailsBtn')
            ?.classList.toggle('d-none', isEditing);

        getElement('saveCustodyChangesBtn')
            ?.classList.toggle('d-none', !isEditing);

        getElement('cancelCustodyEditBtn')
            ?.classList.toggle('d-none', !isEditing);

        getElement('closeCustodyDetailsBtn')
            ?.classList.toggle('d-none', isEditing);

        getElement('updateCustodyStatusBtn')
            ?.classList.toggle('d-none', isEditing);

        getElement('confirmCustodyClaimBtn')
            ?.classList.add('d-none');
    }

    function populateCustodyEditFields(data) {
        const fields = {
            editCustodyItemName: data.itemName,
            editCustodyCategory: data.category,
            editCustodyDescription: data.description,
            editCustodyReportId: data.reportId,
            editCustodyDateReceived: data.dateReceived,
            editCustodyReceivedBy: data.receivedBy,
            editCustodyLocation: data.storageLocation
        };

        Object.entries(fields).forEach(([id, value]) => {
            setValue(id, value);
        });
    }

    getElement('editCustodyFromDetailsBtn')
        ?.addEventListener('click', function () {

            if (!activeCustodyButton) return;

            populateCustodyEditFields(activeCustodyButton.dataset);

            setCustodyEditMode(true);
        });

    getElement('cancelCustodyEditBtn')
        ?.addEventListener('click', function () {

            if (!activeCustodyButton) return;

            populateCustodyEditFields(activeCustodyButton.dataset);

            setCustodyEditMode(false);
        });


    // ==========================================
    // SAVE CUSTODY CHANGES
    // ==========================================

    getElement('saveCustodyChangesBtn')
        ?.addEventListener('click', function () {

            if (!activeCustodyButton) return;

            const fields = {
                itemName: getElement('editCustodyItemName'),
                category: getElement('editCustodyCategory'),
                description: getElement('editCustodyDescription'),
                reportId: getElement('editCustodyReportId'),
                dateReceived: getElement('editCustodyDateReceived'),
                receivedBy: getElement('editCustodyReceivedBy'),
                storageLocation: getElement('editCustodyLocation')
            };

            const updatedData = {};

            Object.entries(fields).forEach(([key, element]) => {
                updatedData[key] = element?.value.trim() || '';
            });

            if (
                !updatedData.itemName ||
                !updatedData.category ||
                !updatedData.dateReceived ||
                !updatedData.receivedBy ||
                !updatedData.storageLocation
            ) {
                alert('Please complete all required fields.');
                return;
            }

            const button = activeCustodyButton;

            Object.entries(updatedData).forEach(([key, value]) => {
                button.dataset[key] = value;
            });

            const row = button.closest('tr');
            const cells = row?.querySelectorAll('td');

            if (cells) {
                if (cells[1]) {
                    cells[1].innerHTML = `
                        <div class="fw-semibold">${escapeHTML(updatedData.itemName)}</div>
                        <small class="text-muted">${escapeHTML(updatedData.category)}</small>
                    `;
                }

                if (cells[2]) cells[2].textContent = updatedData.reportId || '-';
                if (cells[3]) cells[3].textContent = formatDate(updatedData.dateReceived);
                if (cells[4]) cells[4].textContent = updatedData.storageLocation;
            }

            const details = {
                detailCustodyItem: updatedData.itemName,
                detailCustodyCategory: updatedData.category,
                detailCustodyDescription: updatedData.description,
                detailCustodyReportId: updatedData.reportId,
                detailCustodyDateReceived: formatDate(updatedData.dateReceived),
                detailCustodyReceivedBy: updatedData.receivedBy,
                detailCustodyLocation: updatedData.storageLocation
            };

            Object.entries(details).forEach(([id, value]) => {
                setText(id, value);
            });

            addCustodyHistory(
                button,
                'updated',
                'Custody Record Updated',
                `Updated the information for ${updatedData.itemName}.`
            );

            setCustodyEditMode(false);
        });


    // ==========================================
    // UPDATE CUSTODY STATUS
    // ==========================================

    getElement('updateCustodyStatusBtn')
        ?.addEventListener('click', function () {

            if (!activeCustodyButton) return;

            const statusSelect = getElement('editCustodyStatus');

            if (!statusSelect) return;

            if (statusSelect.classList.contains('d-none')) {
                statusSelect.value =
                    activeCustodyButton.dataset.status || 'Available';

                statusSelect.classList.remove('d-none');

                this.innerHTML = `
                    <i class="bi bi-check-circle me-1"></i>
                    Save Status
                `;

                return;
            }

            const oldStatus = activeCustodyButton.dataset.status || 'Available';
            const newStatus = statusSelect.value;

            if (oldStatus === newStatus) {
                statusSelect.classList.add('d-none');

                this.innerHTML = `
                    <i class="bi bi-arrow-repeat me-1"></i>
                    Update Status
                `;

                return;
            }

            if (!confirm(`Change custody status from ${oldStatus} to ${newStatus}?`)) {
                return;
            }

            const button = activeCustodyButton;

            button.dataset.status = newStatus;

            updateCustodyStatusBadge(
                getElement('detailCustodyStatus'),
                newStatus
            );

            updateCustodyStatusBadge(
                button.closest('tr')?.querySelector('.custody-row-status'),
                newStatus
            );

            addCustodyHistory(
                button,
                'status',
                'Custody Status Updated',
                `Status changed from ${oldStatus} to ${newStatus}.`
            );

            const claimInformation = getElement('custodyClaimInformation');
            const claimForm = getElement('custodyClaimForm');
            const printButton = getElement('printCustodyReceiptBtn');
            const confirmButton = getElement('confirmCustodyClaimBtn');

            statusSelect.classList.add('d-none');

            if (newStatus === 'Claimed') {
                claimForm?.classList.remove('d-none');

                setValue(
                    'custodyDateClaimed',
                    button.dataset.dateClaimed || getLocalDateValue()
                );

                this.classList.add('d-none');
                confirmButton?.classList.remove('d-none');

                printButton?.classList.add('d-none');

                claimInformation?.classList.add('d-none');

                return;
            }

            claimInformation?.classList.add('d-none');
            claimForm?.classList.add('d-none');
            printButton?.classList.add('d-none');

            if (newStatus === 'Available') {
                button.dataset.claimedBy = '';
                button.dataset.claimantStudentId = '';
                button.dataset.dateClaimed = '';
                button.dataset.releaseRemarks = '';

                setValue('custodyClaimantName', '');
                setValue('custodyClaimantStudentId', '');
                setValue('custodyDateClaimed', getLocalDateValue());
                setValue('custodyReleaseRemarks', '');
            }

            this.classList.remove('d-none');

            this.innerHTML = `
                <i class="bi bi-arrow-repeat me-1"></i>
                Update Status
            `;

            confirmButton?.classList.add('d-none');

            updateCustodyCount();
        });


    // ==========================================
    // CONFIRM ITEM CLAIM
    // ==========================================

    getElement('confirmCustodyClaimBtn')
        ?.addEventListener('click', function () {

            if (!activeCustodyButton) return;

            const claimantName =
                getElement('custodyClaimantName')?.value.trim() || '';

            const claimantStudentId =
                getElement('custodyClaimantStudentId')?.value.trim() || '';

            const dateClaimed =
                getElement('custodyDateClaimed')?.value || '';

            const releaseRemarks =
                getElement('custodyReleaseRemarks')?.value.trim() || '';

            if (!claimantName || !claimantStudentId || !dateClaimed) {
                alert('Please complete the claimant name, student ID, and release date.');
                return;
            }

            if (!confirm(`Confirm release of this item to ${claimantName}?`)) {
                return;
            }

            const button = activeCustodyButton;

            button.dataset.status = 'Claimed';
            button.dataset.claimedBy = claimantName;
            button.dataset.claimantStudentId = claimantStudentId;
            button.dataset.dateClaimed = dateClaimed;
            button.dataset.releaseRemarks = releaseRemarks;

            updateCustodyStatusBadge(
                getElement('detailCustodyStatus'),
                'Claimed'
            );

            updateCustodyStatusBadge(
                button.closest('tr')?.querySelector('.custody-row-status'),
                'Claimed'
            );

            setText('detailCustodyClaimedBy', claimantName);
            setText('detailCustodyClaimantStudentId', claimantStudentId);
            setText('detailCustodyDateClaimed', formatDate(dateClaimed));
            setText('detailCustodyReleaseRemarks', releaseRemarks);

            getElement('custodyClaimInformation')
                ?.classList.remove('d-none');

            getElement('printCustodyReceiptBtn')
                ?.classList.remove('d-none');

            getElement('custodyClaimForm')
                ?.classList.add('d-none');

            this.classList.add('d-none');

            const statusButton = getElement('updateCustodyStatusBtn');

            if (statusButton) {
                statusButton.classList.remove('d-none');

                statusButton.innerHTML = `
                    <i class="bi bi-arrow-repeat me-1"></i>
                    Update Status
                `;
            }

            addCustodyHistory(
                button,
                'claimed',
                'Item Released to Claimant',
                `Item released to ${claimantName} (Student ID: ${claimantStudentId}).`
            );

            updateCustodyCount();
        });


    // ==========================================
    // PRINT CUSTODY RELEASE RECEIPT
    // ==========================================

    getElement('printCustodyReceiptBtn')
        ?.addEventListener('click', function () {

            const receiptArea = getElement('custodyReceiptPrintArea');

            if (!receiptArea) {
                alert('Receipt template could not be found.');
                return;
            }

            window.print();
        });


    // ==========================================
    // CUSTODY MODAL CLEANUP
    // ==========================================

    getElement('custodyDetailsModal')
        ?.addEventListener('hidden.bs.modal', function () {

            activeCustodyButton = null;

            setCustodyEditMode(false);
        });


    // ==========================================
    // HISTORY & ARCHIVE MANAGEMENT
    // ==========================================

    const historyArchiveKey = 'iskonek_history_archive';

    const historyArchiveModal = getElement('archiveConfirmationModal');
    const historyRestoreModal = getElement('restoreConfirmationModal');

    let selectedHistoryRow = null;

    function getArchivedHistory() {
        try {
            return JSON.parse(
                localStorage.getItem(historyArchiveKey) || '[]'
            );
        } catch {
            return [];
        }
    }

    function saveArchivedHistory(records) {
        try {
            localStorage.setItem(
                historyArchiveKey,
                JSON.stringify(records)
            );

            return true;
        } catch (error) {
            console.error('Unable to save archive records:', error);
            alert('Unable to save the archive record in this browser.');

            return false;
        }
    }

    function getHistoryViewButton(row) {
        return row?.querySelector('[data-report-id]');
    }

    // OPEN HISTORY ARCHIVE CONFIRMATION

    document.addEventListener('click', function (event) {

        const button = event.target.closest('.archive-history-btn');

        if (!button) return;

        selectedHistoryRow = button.closest('tr');

        showModal(historyArchiveModal);
    });

    // OPEN HISTORY RESTORE CONFIRMATION

    document.addEventListener('click', function (event) {

        const button = event.target.closest('.restore-history-btn');

        if (!button) return;

        selectedHistoryRow = button.closest('tr');

        showModal(historyRestoreModal);
    });

    // CONFIRM HISTORY ARCHIVE

    getElement('confirmArchiveRecordBtn')
        ?.addEventListener('click', function () {

            if (!selectedHistoryRow) return;

            const viewButton = getHistoryViewButton(selectedHistoryRow);

            if (!viewButton) return;

            const data = viewButton.dataset;

            const archivedRecords = getArchivedHistory();

            const alreadyArchived = archivedRecords.some(
                record => record.reportId === data.reportId
            );

            if (!alreadyArchived) {

                archivedRecords.push({
                    reportId: data.reportId,
                    itemName: data.itemName,
                    type: data.type,
                    category: data.category,
                    location: data.location,
                    reporter: data.reporter,
                    dateReported: data.dateReported,
                    dateHandled: data.dateHandled,
                    status: data.status,
                    handledBy: data.handledBy,
                    remarks: data.remarks,
                    dateArchived: getLocalDateValue()
                });

                if (!saveArchivedHistory(archivedRecords)) return;
            }

            selectedHistoryRow.remove();

            selectedHistoryRow = null;

            hideModal(historyArchiveModal);
        });

    // CONFIRM HISTORY RESTORE

    getElement('confirmRestoreRecordBtn')
        ?.addEventListener('click', function () {

            if (!selectedHistoryRow) return;

            const viewButton = getHistoryViewButton(selectedHistoryRow);

            if (!viewButton) return;

            const reportId = viewButton.dataset.reportId;

            const updatedRecords = getArchivedHistory().filter(
                record => record.reportId !== reportId
            );

            if (!saveArchivedHistory(updatedRecords)) return;

            selectedHistoryRow.remove();

            selectedHistoryRow = null;

            hideModal(historyRestoreModal);
        });

    // HISTORY MODAL CLEANUP

    historyArchiveModal?.addEventListener('hidden.bs.modal', function () {
        selectedHistoryRow = null;
    });

    historyRestoreModal?.addEventListener('hidden.bs.modal', function () {
        selectedHistoryRow = null;
    });


    // ==========================================
    // HISTORY RECORD DETAILS
    // ==========================================

    getElement('historyDetailsModal')
        ?.addEventListener('show.bs.modal', function (event) {

            const button = event.relatedTarget;

            if (!button) return;

            const data = button.dataset;

            const fields = {
                historyDetailReportId: data.reportId,
                historyDetailItem: data.itemName,
                historyDetailCategory: data.category,
                historyDetailType: data.type,
                historyDetailLocation: data.location,
                historyDetailReporter: data.reporter,
                historyDetailDateReported: data.dateReported,
                historyDetailDateHandled: data.dateHandled,
                historyDetailHandledBy: data.handledBy,
                historyDetailRemarks: data.remarks
            };

            Object.entries(fields).forEach(([id, value]) => {
                setText(id, value);
            });

            const statusElement = getElement('historyDetailStatus');

            if (statusElement) {

                const statusClasses = {
                    Claimed: 'bg-success-subtle text-success',
                    Resolved: 'bg-primary-subtle text-primary',
                    Archived: 'bg-secondary-subtle text-secondary'
                };

                statusElement.textContent = data.status || '-';

                statusElement.className =
                    `badge ${statusClasses[data.status] || 'bg-light text-dark'}`;
            }
        });


    // ==========================================
    // INITIALIZE PAGE COMPONENTS
    // ==========================================

    updateCustodyCount();
    renderCustodyPagination();

    if (getElement('custodyDateReceived')) {
        const dateField = getElement('custodyDateReceived');

        if (!dateField.value) {
            dateField.value = getLocalDateValue();
        }
    }

    if (getElement('custodyDateClaimed')) {
        const dateField = getElement('custodyDateClaimed');

        if (!dateField.value) {
            dateField.value = getLocalDateValue();
        }
    }

});
