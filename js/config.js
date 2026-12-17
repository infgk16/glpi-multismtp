// CSS handles visibility without JavaScript. Never disable connection fields
// based on an earlier mode selection: they must remain usable on mode changes.
(function () {
    function onChange(event) {
        const mode = event.target;
        if (mode instanceof HTMLSelectElement && mode.name === 'mode') {
            const form = mode.closest('form[data-multismtp-config]');
            if (form) {
                // Remove legacy visibility/disabled state; CSS is authoritative.
                const custom = form.querySelector('[data-multismtp-custom]');
                if (custom) {
                    custom.classList.remove('d-none');
                    custom.disabled = false;
                }
            }
        }
    }
    document.addEventListener('change', onChange, true);
})();
