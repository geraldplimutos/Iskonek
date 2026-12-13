// Guest action guard: show the login modal before marked Browse Reports actions run.
document.addEventListener('click', (event) => {
    const restrictedControl = event.target.closest('[data-login-required]');
    if (!restrictedControl) return;

    const modalElement = document.getElementById('loginRequiredModal');
    if (!modalElement || typeof bootstrap === 'undefined') return;

    event.preventDefault();
    event.stopPropagation();
    event.stopImmediatePropagation();

    bootstrap.Modal.getOrCreateInstance(modalElement).show();
}, true);

// Item details modal: fill it from the triggering card before it opens.
document.addEventListener('show.bs.modal', (event) => {
    if (event.target.id !== 'itemDetailsModal') return;

    const data = (event.relatedTarget || {}).dataset;
    if (!data) return;

    const value = (key, fallback = '—') => (data[key] || '').trim() || fallback;
    const setText = (id, text) => { const el = document.getElementById(id); if (el) el.textContent = text; };

    const image = (data.image || '').trim();
    const imageEl = document.getElementById('itemDetailImage');
    const wrapEl = document.getElementById('itemDetailImageWrap');
    if (imageEl) {
        if (image) {
            imageEl.src = image;
            imageEl.alt = data.name || '';
            imageEl.classList.remove('d-none');
            wrapEl.classList.remove('item-image-placeholder');
            document.getElementById('itemDetailImageIcon').classList.add('d-none');
            document.getElementById('itemDetailImageText').classList.add('d-none');
        } else {
            imageEl.removeAttribute('src');
            imageEl.classList.add('d-none');
            wrapEl.classList.add('item-image-placeholder');
            document.getElementById('itemDetailImageIcon').classList.remove('d-none');
            document.getElementById('itemDetailImageText').classList.remove('d-none');
        }
    }

    const type = (data.type || '').trim();
    const pill = document.getElementById('itemDetailTypePill');
    if (pill) {
        pill.textContent = type;
        pill.classList.toggle('status-found', type.toLowerCase() === 'found');
        pill.classList.toggle('status-lost', type.toLowerCase() !== 'found');
    }

    const categoryEl = document.getElementById('itemDetailCategory');
    if (categoryEl) {
        categoryEl.textContent = (data.category || '').trim();
        categoryEl.classList.toggle('d-none', !(data.category || '').trim());
    }

    setText('itemDetailName', value('name'));
    setText('itemDetailDescription', value('description', 'No description provided.'));
    setText('itemDetailLocation', value('location'));
    setText('itemDetailDate', value('date'));
    setText('itemDetailType', value('type'));
    setText('itemDetailStatus', value('status', 'Active'));
    setText('itemDetailReporter', value('reporter'));
});

// Shared frontend JavaScript.
document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('itemSearch');
    const filterButtons = document.querySelectorAll('.filter-chip');
    const sortSelect = document.getElementById('sortItems');
    const itemGrid = document.getElementById('itemGrid');
    const resultCount = document.getElementById('resultCount');
    const emptyState = document.getElementById('emptyState');
    const clearButton = document.getElementById('clearFilters');

    // The landing page does not have these controls, so exit safely.
    if (!itemGrid || !searchInput) return;

    let activeStatus = 'all';
    const cards = Array.from(itemGrid.querySelectorAll('.item-result'));

    function updateResults() {
        const keyword = searchInput.value.trim().toLowerCase();
        let visibleCount = 0;

        cards.forEach((card) => {
            const statusMatches = activeStatus === 'all' || card.dataset.status === activeStatus;
            const searchMatches = (card.dataset.search || '').includes(keyword);
            const visible = statusMatches && searchMatches;
            card.classList.toggle('d-none', !visible);
            if (visible) visibleCount++;
        });

        resultCount.textContent = visibleCount;
        emptyState.classList.toggle('d-none', visibleCount !== 0);
    }

    filterButtons.forEach((button) => {
        button.addEventListener('click', () => {
            activeStatus = button.dataset.status || 'all';
            filterButtons.forEach((chip) => chip.classList.toggle('active', chip === button));
            updateResults();
        });
    });

    searchInput.addEventListener('input', updateResults);

    if (sortSelect) {
        sortSelect.addEventListener('change', () => {
            const mode = sortSelect.value;
            const sorted = [...cards].sort((a, b) => {
                if (mode === 'az') return a.dataset.name.localeCompare(b.dataset.name);
                const aDate = Number(a.dataset.date);
                const bDate = Number(b.dataset.date);
                return mode === 'oldest' ? aDate - bDate : bDate - aDate;
            });
            sorted.forEach((card) => itemGrid.appendChild(card));
        });
    }

    if (clearButton) {
        clearButton.addEventListener('click', () => {
            searchInput.value = '';
            activeStatus = 'all';
            filterButtons.forEach((chip) => chip.classList.toggle('active', chip.dataset.status === 'all'));
            updateResults();
        });
    }

    updateResults();

    // Auto-open a report's details when arriving with ?view_report=<id>.
    const viewReportId = new URLSearchParams(window.location.search).get('view_report');
    if (viewReportId && typeof bootstrap !== 'undefined') {
        const trigger = itemGrid.querySelector('[data-bs-target="#itemDetailsModal"][data-report-id="' + CSS.escape(viewReportId) + '"]');
        const modalElement = document.getElementById('itemDetailsModal');
        if (trigger && modalElement) {
            bootstrap.Modal.getOrCreateInstance(modalElement).show(trigger);
        }
    }
});


// Sign-up password confirmation (only runs on signup.php).
document.addEventListener('DOMContentLoaded', () => {
    const signupForm = document.getElementById('signupForm');
    if (!signupForm) return;

    const password = document.getElementById('signupPassword');
    const confirmation = document.getElementById('confirmPassword');
    const error = document.getElementById('passwordError');

    function validatePasswordMatch() {
        const matches = password.value === confirmation.value;
        confirmation.classList.toggle('is-invalid', !matches && confirmation.value.length > 0);
        error.classList.toggle('d-none', matches || confirmation.value.length === 0);
        return matches;
    }

    confirmation.addEventListener('input', validatePasswordMatch);
    password.addEventListener('input', validatePasswordMatch);

    signupForm.addEventListener('submit', (event) => {
        if (!validatePasswordMatch()) {
            event.preventDefault();
            confirmation.focus();
        }
    });
});


// Report form: reporter type chips + auto-category suggestion (only runs on report.php).
document.addEventListener('DOMContentLoaded', () => {
    const reportForm = document.getElementById('reportForm');
    if (!reportForm) return;

    const typeLabels = reportForm.querySelectorAll('.filter-chip');
    reportForm.querySelectorAll('input[name="report_type"]').forEach((radio) => {
        radio.addEventListener('change', () => {
            typeLabels.forEach((label) => label.classList.toggle('active', label.htmlFor === radio.id));
        });
    });

    const titleInput = document.getElementById('itemName');
    const descriptionInput = document.getElementById('itemDescription');
    const categorySelect = document.getElementById('itemCategory');
    const suggestion = document.getElementById('categorySuggestion');
    const suggestedName = document.getElementById('suggestedCategory');
    const applyButton = document.getElementById('applySuggestion');
    const dismissButton = document.getElementById('dismissSuggestion');
    const keywordMap = JSON.parse(document.getElementById('categoryKeywordMap').textContent);

    let suggestedId = '';

    function toggleSuggestion(show) {
        suggestion.classList.toggle('d-none', !show);
        suggestion.classList.toggle('d-flex', show);
    }

    function suggestCategory() {
        const text = (titleInput.value + ' ' + descriptionInput.value).toLowerCase();
        let bestId = '';
        let bestName = '';
        let bestScore = 0;

        Object.values(keywordMap).forEach((entry) => {
            const score = entry.keywords.filter((keyword) =>
                new RegExp('\\b' + keyword + '\\b', 'i').test(text)
            ).length;
            if (score > bestScore) {
                bestScore = score;
                bestId = entry.category_id;
                bestName = entry.category_name;
            }
        });

        if (!bestId || bestId === categorySelect.value) {
            toggleSuggestion(false);
            return;
        }

        suggestedId = bestId;
        suggestedName.textContent = bestName;
        toggleSuggestion(true);
    }

    titleInput.addEventListener('input', suggestCategory);
    descriptionInput.addEventListener('input', suggestCategory);

    applyButton.addEventListener('click', () => {
        if (suggestedId) categorySelect.value = suggestedId;
        toggleSuggestion(false);
    });

    dismissButton.addEventListener('click', () => toggleSuggestion(false));
});
