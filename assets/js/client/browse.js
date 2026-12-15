// Browse page: live search, type/category filters and sorting (all on the cards already on the page).
const grid = document.getElementById('itemGrid');
if (grid) {
    const byId = (id) => document.getElementById(id);
    const [search, category, sort] = ['itemSearch', 'categoryFilter', 'sortItems'].map(byId);
    const chips = document.querySelectorAll('.filter-chip');
    const cards = [...grid.children];
    let type = 'all';

    const update = () => {
        const keyword = search.value.trim().toLowerCase();
        let shown = 0;
        cards.forEach((card) => {
            const visible = (type === 'all' || card.dataset.type === type)
                && (!category.value || card.dataset.category === category.value)
                && card.dataset.search.includes(keyword);
            card.classList.toggle('d-none', !visible);
            shown += visible;
        });
        byId('resultCount').textContent = shown;
        byId('emptyState').classList.toggle('d-none', shown > 0);
    };

    const orders = {
        newest: (a, b) => b.dataset.date - a.dataset.date,
        oldest: (a, b) => a.dataset.date - b.dataset.date,
        az: (a, b) => a.dataset.name.localeCompare(b.dataset.name),
    };

    chips.forEach((chip) => chip.addEventListener('click', () => {
        type = chip.dataset.type;
        chips.forEach((other) => other.classList.toggle('active', other === chip));
        update();
    }));
    search.addEventListener('input', update);
    category.addEventListener('change', update);
    sort.addEventListener('change', () => cards.sort(orders[sort.value]).forEach((card) => grid.appendChild(card)));
    byId('clearFilters').addEventListener('click', () => {
        search.value = category.value = '';
        chips[0].click();
    });
}

// Browse page: filtering, sorting and paging are done by the server (PostgreSQL).
// This script only submits the form when a dropdown changes; typing in the search box submits with Enter.
const browseForm = document.getElementById('browseForm');
if (browseForm) {
    ['categoryFilter', 'sortItems'].forEach((id) => {
        document.getElementById(id)?.addEventListener('change', () => browseForm.submit());
    });
}