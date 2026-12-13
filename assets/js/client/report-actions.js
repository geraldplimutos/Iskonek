// Fills the shared confirmation dialog with the text and values of the button that opened it.
const confirmModal = document.getElementById('confirmModal');
if (confirmModal) {
    confirmModal.addEventListener('show.bs.modal', (event) => {
        const data = event.relatedTarget.dataset;
        ['id', 'action', 'return'].forEach((key) => { confirmModal.querySelector(`[name=${key}]`).value = data[key]; });
        ['title', 'message', 'confirm'].forEach((key) => { confirmModal.querySelector(`[data-fill=${key}]`).textContent = data[key]; });
    });
}
