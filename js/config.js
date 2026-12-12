// GLPI loads entity tabs dynamically.
document.addEventListener('change', function (event) {
    const mode = event.target;
    if (!(mode instanceof HTMLSelectElement) || mode.name !== 'mode') {
        return;
    }
    const form = mode.closest('form[data-multismtp-config]');
    if (!form) {
        return;
    }
    const custom = form.querySelector('[data-multismtp-custom]');
    if (!custom) {
        return;
    }
    const enabled = mode.value === 'custom';
    custom.classList.toggle('d-none', !enabled);
    custom.disabled = !enabled;
});
