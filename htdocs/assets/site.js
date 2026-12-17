const accessButton = document.querySelector('#access');
const root = document.documentElement;
if (accessButton) {
    function applyAccess(enabled) {
        root.dataset.access = enabled ? 'on' : 'off';
        accessButton.setAttribute('aria-pressed', String(enabled));
        accessButton.textContent = enabled ? 'Обычная версия' : 'Версия для слабовидящих';
    }

    try {
        applyAccess(localStorage.getItem('hands-easy-access') === 'on');
    } catch {
        applyAccess(false);
    }
    accessButton.addEventListener('click', () => {
        const enabled = root.dataset.access !== 'on';
        applyAccess(enabled);
        try {
            localStorage.setItem('hands-easy-access', enabled ? 'on' : 'off');
        } catch {
            // The toggle still works for the open page.
        }
    });
}
