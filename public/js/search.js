// Adds a clear (×) action to the global search inputs.
(function () {
    function syncButton(input, button) {
        const hasValue = input.value.trim() !== '';
        button.classList.toggle('hidden', !hasValue);
        button.classList.toggle('flex', hasValue);
    }

    function bind(inputId, buttonId) {
        const input = document.getElementById(inputId);
        const button = document.getElementById(buttonId);

        if (!input || !button || input.dataset.searchClearBound === '1') {
            return;
        }

        input.dataset.searchClearBound = '1';

        input.addEventListener('input', function () {
            syncButton(input, button);
        });

        button.addEventListener('click', function () {
            input.value = '';
            syncButton(input, button);
            input.focus();

            const form = input.closest('form');
            if (!form) {
                return;
            }

            // Only re-run the search when the user is already on the results page.
            // On other pages there is no result set to reset, so clearing is enough.
            const formPath = new URL(form.action, window.location.origin).pathname.replace(/\/+$/, '');
            const currentPath = window.location.pathname.replace(/\/+$/, '');

            if (formPath === currentPath) {
                form.submit();
            }
        });

        syncButton(input, button);
    }

    function init() {
        bind('globalSearchInput', 'globalSearchClear');
        bind('mobileSearchInput', 'mobileSearchClear');
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, { once: true });
    } else {
        init();
    }

    document.addEventListener('livewire:navigated', init);
})();
