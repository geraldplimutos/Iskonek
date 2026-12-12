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
