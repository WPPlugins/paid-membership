/* Progressive presentation only; native server validation controls every save. */
(function () {
    'use strict';
    const mode = document.getElementById('vwpm-bulk-mode');
    if (!mode) return;
    function update() {
        for (const id of ['vwpm-bulk-date', 'vwpm-bulk-days']) {
            const input = document.getElementById(id);
            if (input) input.closest('p').hidden = (id === 'vwpm-bulk-date') !== (mode.value === 'calendar_utc');
        }
    }
    mode.addEventListener('change', update); update();
})();
