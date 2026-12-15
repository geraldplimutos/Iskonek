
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

    function parseJSON(value, fallback = []) {
        try {
            return JSON.parse(value || JSON.stringify(fallback));
        } catch {
            return fallback;
        }
    }

    function submitPost(action, fields = {}) {
        const form = document.createElement('form');

        form.method = 'post';
        form.action = window.location.pathname;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
        if (csrfToken) {
            fields = Object.assign({ csrf_token: csrfToken }, fields);
        }

        Object.entries(Object.assign({ action }, fields)).forEach(([name, value]) => {
            const input = document.createElement('input');

            input.type = 'hidden';
            input.name = name;
            input.value = value ?? '';

            form.appendChild(input);
        });

        document.body.appendChild(form);
        form.submit();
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
            detailId: getReportId(button),
            detailItem: data.item,
            detailType: data.type,
            detailTypeText: data.type,
            detailCategory: data.category,
            detailCategoryText: data.category,
            detailLocation: data.location,
            detailDate: formatDate(data.date),
            detailReporter: data.reporter,
            detailStatus: ({ 'In Custody': 'At FaMO', 'Open': 'Active', 'Completed': 'Resolved' })[data.status] || data.status,
            detailStatusText: ({ 'In Custody': 'At FaMO', 'Open': 'Active', 'Completed': 'Resolved' })[data.status] || data.status,
            detailDescription: data.description,
            detailContact: data.contact
        };

        Object.entries(fields).forEach(([id, value]) => {
            setText(id, value);
        });

        const imageContainer = getElement('detailImageContainer');
        const imageElement = getElement('detailImage');

        const imagePlaceholder = getElement('detailImagePlaceholder');
        if (imageContainer && imageElement) {
            imageElement.onerror = () => {
                imageElement.classList.add('d-none');
                imagePlaceholder?.classList.remove('d-none');
            };
            if (data.image) {
                imageElement.src = data.image;
                imageElement.classList.remove('d-none');
                imagePlaceholder?.classList.add('d-none');
                imageContainer.classList.remove('d-none');
            } else {
                imageElement.removeAttribute('src');
                imageElement.classList.add('d-none');
                imagePlaceholder?.classList.remove('d-none');
                imageContainer.classList.remove('d-none');
            }
        }
    });


    // EDIT REPORT

    document.addEventListener('click', function (event) {
        const button = event.target.closest('.edit-report-btn');

        if (!button) return;

        const data = button.dataset;

        const fields = {
            editReportPk: data.pk,
            editItem: data.item,
            editCategory: data.category,
            editBrand: data.brand,
            editColor: data.color,
            editLocation: data.location,
            editDate: data.date,
            editReporter: data.reporter,
            editDescription: data.description,
            editContact: data.contact,
            editType: data.type,
            editStatus: data.status,
            editImage: data.photo
        };

        Object.entries(fields).forEach(([id, value]) => {
            setValue(id, value);
        });

        setText('editReportId', getReportId(button));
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

    // CONFIRM ARCHIVE

    getElement('confirmArchiveRecordBtn')?.addEventListener('click', function () {

        if (!selectedReportButton) return;

        submitPost('archive_report', { report_id: selectedReportButton.dataset.pk || '' });
    });

    // CONFIRM RESTORE

    getElement('confirmRestoreRecordBtn')?.addEventListener('click', function () {

        if (!selectedReportButton) return;

        submitPost('restore_report', { report_id: selectedReportButton.dataset.pk || '' });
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

        submitPost('delete_report', { report_id: button.dataset.pk || '' });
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
        Available: 'bg-primary-subtle text-primary',
        Claimed: 'bg-success-subtle text-success',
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

    // The add-custody form posts natively to item-custody.php (action=add_custody).
    // Picking a report card fills the hidden report_id and enables submission.

    const custodyReportGrid = $('#availableCustodyReports');
    const custodyPickerModal = $('#addCustodyModal');
    const custodyPickerSearch = $('#availableReportSearch');
    const custodyPickerCategory = $('#availableReportCategory');
    const custodyPickerCount = $('#availableReportCount');
    const custodyPickerPageInfo = $('#availableReportPageInfo');
    const custodyPickerPagination = $('#availableReportPagination');
    let custodyPickerPage = 1;
    let custodyPickerTimer = null;
    let custodyPickerRequest = null;
    let custodyPickerCategoriesLoaded = false;

    function renderCustodyPickerPagination(currentPage, totalPages) {
        if (!custodyPickerPagination) return;
        custodyPickerPagination.innerHTML = '';
        if (totalPages <= 1) return;

        const addPage = (label, page, disabled, active) => {
            const li = document.createElement('li');
            li.className = `page-item${disabled ? ' disabled' : ''}${active ? ' active' : ''}`;
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'page-link';
            button.textContent = label;
            button.disabled = disabled;
            button.dataset.page = String(page);
            li.appendChild(button);
            custodyPickerPagination.appendChild(li);
        };

        addPage('Previous', currentPage - 1, currentPage <= 1, false);
        // Show a compact window of page numbers instead of creating a huge pager.
        const first = Math.max(1, currentPage - 2);
        const last = Math.min(totalPages, currentPage + 2);
        if (first > 1) {
            addPage('1', 1, false, currentPage === 1);
            if (first > 2) {
                const dots = document.createElement('li');
                dots.className = 'page-item disabled';
                dots.innerHTML = '<span class="page-link">…</span>';
                custodyPickerPagination.appendChild(dots);
            }
        }
        for (let page = first; page <= last; page++) addPage(String(page), page, false, page === currentPage);
        if (last < totalPages) {
            if (last < totalPages - 1) {
                const dots = document.createElement('li');
                dots.className = 'page-item disabled';
                dots.innerHTML = '<span class="page-link">…</span>';
                custodyPickerPagination.appendChild(dots);
            }
            addPage(String(totalPages), totalPages, false, currentPage === totalPages);
        }
        addPage('Next', currentPage + 1, currentPage >= totalPages, false);
    }

    async function loadAvailableCustodyReports(page = 1) {
        if (!custodyReportGrid) return;
        custodyPickerPage = page;
        if (custodyPickerRequest) custodyPickerRequest.abort();
        custodyPickerRequest = new AbortController();
        custodyReportGrid.innerHTML = '<p class="text-muted small mb-0">Loading Found reports…</p>';
        if (custodyPickerCount) custodyPickerCount.textContent = 'Loading eligible reports…';

        const params = new URLSearchParams({
            ajax: 'available_custody_reports',
            page: String(page),
            q: custodyPickerSearch?.value.trim() || '',
            category: custodyPickerCategory?.value || ''
        });

        try {
            const response = await fetch(`item-custody.php?${params.toString()}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: custodyPickerRequest.signal
            });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.message || 'Could not load reports.');

            custodyReportGrid.innerHTML = result.html || '<p class="text-muted small mb-0">No eligible Found reports match your search.</p>';
            if (custodyPickerCount) {
                custodyPickerCount.textContent = `${Number(result.total).toLocaleString()} eligible Found report${result.total === 1 ? '' : 's'} available`;
            }
            if (custodyPickerPageInfo) {
                custodyPickerPageInfo.textContent = result.total
                    ? `Showing ${result.first}–${result.last} of ${Number(result.total).toLocaleString()}`
                    : 'No reports to display';
            }
            renderCustodyPickerPagination(result.page, result.totalPages);

            if (!custodyPickerCategoriesLoaded && custodyPickerCategory && Array.isArray(result.categories)) {
                const selected = custodyPickerCategory.value;
                result.categories.forEach(category => {
                    const option = document.createElement('option');
                    option.value = category;
                    option.textContent = category;
                    custodyPickerCategory.appendChild(option);
                });
                custodyPickerCategory.value = selected;
                custodyPickerCategoriesLoaded = true;
            }
        } catch (error) {
            if (error.name === 'AbortError') return;
            custodyReportGrid.innerHTML = '<p class="text-danger small mb-0">Unable to load reports. Please try again.</p>';
            if (custodyPickerCount) custodyPickerCount.textContent = error.message;
            if (custodyPickerPageInfo) custodyPickerPageInfo.textContent = '';
            if (custodyPickerPagination) custodyPickerPagination.innerHTML = '';
        }
    }

    custodyPickerModal?.addEventListener('shown.bs.modal', function () {
        loadAvailableCustodyReports(1);
    });

    custodyPickerSearch?.addEventListener('input', function () {
        clearTimeout(custodyPickerTimer);
        custodyPickerTimer = setTimeout(() => loadAvailableCustodyReports(1), 300);
    });

    custodyPickerCategory?.addEventListener('change', function () {
        loadAvailableCustodyReports(1);
    });

    custodyPickerPagination?.addEventListener('click', function (event) {
        const button = event.target.closest('button[data-page]');
        if (!button || button.disabled) return;
        loadAvailableCustodyReports(Number(button.dataset.page));
    });

    custodyReportGrid?.addEventListener('click', function (event) {
        const card = event.target.closest('.custody-report-card');
        if (!card) return;

        $$('.custody-report-card', custodyReportGrid).forEach(function (item) {
            item.classList.remove('is-selected');
        });
        card.classList.add('is-selected');

        const reportInput = getElement('custodyReportId');
        if (reportInput) reportInput.value = card.dataset.reportId || '';

        const submitBtn = getElement('addCustodySubmitBtn');
        if (submitBtn) submitBtn.disabled = false;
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
        setText('detailCustodyClaimantEmail', data.claimantEmail);
        setText('detailCustodyDateClaimed', formatDate(data.dateClaimed));
        setText('detailCustodyReleaseRemarks', data.releaseRemarks);

        setValue('custodyClaimantName', isClaimed ? (data.claimantName || data.claimedBy) : '');
        setValue('custodyClaimantStudentId', isClaimed ? data.claimantStudentId : '');
        setValue('custodyClaimantEmail', isClaimed ? data.claimantEmail : '');
        setValue('custodyDateClaimed', isClaimed && data.dateClaimed ? data.dateClaimed : getLocalDateValue());
        setValue('custodyReleaseRemarks', isClaimed ? data.releaseRemarks : '');
        setValue('editCustodyStatus', data.status || 'Available');

        getElement('editCustodyStatus')?.classList.add('d-none');
        getElement('custodyClaimForm')?.classList.toggle('d-none', isClaimed);

        const statusButton = getElement('updateCustodyStatusBtn');

        if (statusButton) {
            statusButton.classList.toggle('d-none', !isClaimed);
            statusButton.innerHTML = '<i class="bi bi-arrow-repeat me-1"></i>Reopen Custody';
        }

        getElement('confirmCustodyClaimBtn')
            ?.classList.toggle('d-none', isClaimed);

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
        const isClaimed = activeCustodyButton?.dataset.status === 'Claimed';
        getElement('custodyClaimForm')?.classList.toggle('d-none', isEditing || isClaimed);

        getElement('editCustodyFromDetailsBtn')
            ?.classList.toggle('d-none', isEditing);

        getElement('saveCustodyChangesBtn')
            ?.classList.toggle('d-none', !isEditing);

        getElement('cancelCustodyEditBtn')
            ?.classList.toggle('d-none', !isEditing);

        getElement('closeCustodyDetailsBtn')
            ?.classList.toggle('d-none', isEditing);

        getElement('updateCustodyStatusBtn')
            ?.classList.toggle('d-none', isEditing || !isClaimed);

        getElement('confirmCustodyClaimBtn')
            ?.classList.toggle('d-none', isEditing || isClaimed);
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
                statusSelect.value = 'Available';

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
                    Reopen Custody
                `;

                return;
            }

            if (!confirm(`Reopen custody for this item?`)) {
                return;
            }

            submitPost('update_custody', {
                custody_id: activeCustodyButton.dataset.pk || '',
                status: newStatus
            });
        });


    // ==========================================
    // CONFIRM ITEM CLAIM
    // ==========================================

    getElement('confirmCustodyClaimBtn')
        ?.addEventListener('click', function () {

            if (!activeCustodyButton || activeCustodyButton.dataset.status !== 'Available') return;

            const claimantName = getElement('custodyClaimantName')?.value.trim() || '';
            const claimantStudentId = getElement('custodyClaimantStudentId')?.value.trim() || '';
            const claimantEmailInput = getElement('custodyClaimantEmail');
            const claimantEmail = claimantEmailInput?.value.trim() || '';
            const dateClaimed = getElement('custodyDateClaimed')?.value || '';
            const releaseRemarks = getElement('custodyReleaseRemarks')?.value.trim() || '';

            if (!claimantName || !claimantStudentId || !dateClaimed || !claimantEmailInput?.checkValidity()) {
                alert('Please enter the claimant name, student ID, a valid email address, and release date.');
                return;
            }

            if (!confirm(`Confirm release of this item to ${claimantName} and email the receipt?`)) {
                return;
            }

            submitPost('claim_custody', {
                custody_id: activeCustodyButton.dataset.pk || '',
                claimant_name: claimantName,
                claimant_student_id: claimantStudentId,
                claimant_email: claimantEmail,
                date_claimed: dateClaimed,
                release_remarks: releaseRemarks
            });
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

            if (activeCustodyButton) {
                const data = activeCustodyButton.dataset;

                setText('receiptReference', 'REL-' + String(data.pk || '').padStart(4, '0'));
                setText('receiptDateIssued', formatDate(getLocalDateValue()));
                setText('receiptCustodyId', data.custodyId);
                setText('receiptReportId', data.reportId);
                setText('receiptItemName', data.itemName);
                setText('receiptCategory', data.category);
                setText('receiptDescription', data.description, 'No description provided.');
                setText('receiptDateReceived', formatDate(data.dateReceived));
                setText('receiptClaimantName', data.claimedBy);
                setText('receiptStudentId', data.claimantStudentId);
                setText('receiptClaimantEmail', data.claimantEmail);
                setText('receiptDateClaimed', formatDate(data.dateClaimed));
                setText('receiptRemarks', data.releaseRemarks, 'Item successfully released.');
                setText('receiptClaimantSignatureName', data.claimedBy);
                setText('receiptReceivedBy', data.releasedBy);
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

    const historyArchiveModal = getElement('archiveConfirmationModal');
    const historyRestoreModal = getElement('restoreConfirmationModal');

    let selectedHistoryButton = null;

    // OPEN HISTORY ARCHIVE CONFIRMATION

    document.addEventListener('click', function (event) {

        const button = event.target.closest('.archive-history-btn');

        if (!button) return;

        selectedHistoryButton = button;

        showModal(historyArchiveModal);
    });

    // OPEN HISTORY RESTORE CONFIRMATION

    document.addEventListener('click', function (event) {

        const button = event.target.closest('.restore-history-btn');

        if (!button) return;

        selectedHistoryButton = button;

        showModal(historyRestoreModal);
    });

    // CONFIRM HISTORY ARCHIVE

    getElement('confirmArchiveRecordBtn')
        ?.addEventListener('click', function () {

            if (!selectedHistoryButton) return;

            submitPost('archive_report', {
                report_id: selectedHistoryButton.dataset.pk || '',
                view: 'history'
            });
        });

    // CONFIRM HISTORY RESTORE

    getElement('confirmRestoreRecordBtn')
        ?.addEventListener('click', function () {

            if (!selectedHistoryButton) return;

            submitPost('restore_report', {
                report_id: selectedHistoryButton.dataset.pk || '',
                view: 'archive'
            });
        });

    // HISTORY MODAL CLEANUP

    historyArchiveModal?.addEventListener('hidden.bs.modal', function () {
        selectedHistoryButton = null;
    });

    historyRestoreModal?.addEventListener('hidden.bs.modal', function () {
        selectedHistoryButton = null;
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
                    Resolved: 'bg-success-subtle text-success',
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
