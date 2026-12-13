// Guests: anything marked data-login-required opens the "Login Required" dialog instead.
document.addEventListener('click', (event) => {
    if (!event.target.closest('[data-login-required]')) return;
    event.preventDefault();
    bootstrap.Modal.getOrCreateInstance(document.getElementById('loginRequiredModal')).show();
});
