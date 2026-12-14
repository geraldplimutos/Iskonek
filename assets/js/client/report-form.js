// Report form: Lost/Found switch, automatic category suggestion, photo preview.
const form = document.getElementById('reportForm');
if (form) {
    const keywords = JSON.parse(form.dataset.keywords);
    const { name, category, photo } = form.elements;
    const hint = document.getElementById('categoryHint');
    const preview = document.getElementById('photoPreview');
    let touched = category.value !== ''; // once the user picks a category, stop suggesting

    // Longest matching keyword wins, so "water bottle" beats "bottle".
    const escape = (text) => text.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    const hasWord = (text, word) => new RegExp(`(^|[^\\p{L}\\d])${escape(word)}($|[^\\p{L}\\d])`, 'iu').test(text);
    const suggest = (text) => {
        let best = { length: 0 };
        Object.entries(keywords).forEach(([cat, words]) => words.forEach((word) => {
            if (word.length > best.length && hasWord(text, word)) best = { cat, length: word.length };
        }));
        return best.cat;
    };

    name.addEventListener('input', () => {
        const cat = suggest(name.value);
        if (!cat || touched) return;
        category.value = cat;
        hint.textContent = `Suggested category: ${cat}. You can change it if it is wrong.`;
    });
    category.addEventListener('change', () => { touched = true; hint.textContent = ''; });

    // Found reports need a photo; Lost reports can skip it.
    const syncType = () => {
        const type = form.elements.type.value;
        form.querySelectorAll('[data-show-for]').forEach((el) => el.classList.toggle('d-none', el.dataset.showFor !== type));
        photo.required = type === 'Found';
    };
    form.querySelectorAll('[name=type]').forEach((radio) => radio.addEventListener('change', syncType));
    syncType();

    photo.addEventListener('change', () => {
        const file = photo.files[0];
        photo.setCustomValidity(file && file.size > photo.dataset.maxMb * 1048576 ? `Photo must be ${photo.dataset.maxMb} MB or smaller.` : '');
        preview.src = file ? URL.createObjectURL(file) : '';
        preview.classList.toggle('d-none', !file);
    });
}
