const accountForm = document.querySelector('[data-account-form]');
if (accountForm) {
    const password = accountForm.querySelector('#password');
    const toggle = accountForm.querySelector('[data-password-toggle]');
    const submit = accountForm.querySelector('[data-account-submit]');
    const status = accountForm.querySelector('[data-account-status]');
    let submitting = false;
    toggle.classList.remove('hidden');
    toggle.addEventListener('click', () => {
        const show = password.type === 'password';
        password.type = show ? 'text' : 'password';
        toggle.textContent = show ? 'Hide' : 'Show';
        toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        toggle.setAttribute('aria-pressed', String(show));
    });
    accountForm.addEventListener('submit', (event) => {
        if (submitting) {
            event.preventDefault();
            return;
        }
        submitting = true;
        submit.disabled = true;
        accountForm.setAttribute('aria-busy', 'true');
        status.textContent = 'Please wait...';
    });
    window.addEventListener('pageshow', () => {
        submitting = false;
        submit.disabled = false;
        accountForm.removeAttribute('aria-busy');
        status.textContent = '';
        password.type = 'password';
        toggle.textContent = 'Show';
        toggle.setAttribute('aria-label', 'Show password');
        toggle.setAttribute('aria-pressed', 'false');
    });
}
