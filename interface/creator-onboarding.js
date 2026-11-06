/* Presets fill existing fields only; native preview/save remain separate actions. */
(function () {
    'use strict';
    document.addEventListener('click', function (event) {
        var button = event.target.closest('[data-vwpm-quick-preset]');
        if (!button) { return; }
        var form = button.closest('.vwpm-creator-quick-fields');
        if (!form) { return; }
        var values;
        try { values = JSON.parse(button.dataset.vwpmQuickPreset); } catch (error) { return; }
        if (!values || typeof values !== 'object' || Array.isArray(values)) { return; }
        Object.keys(values).forEach(function (key) {
            var field = form.elements.namedItem('quick[' + key + ']');
            if (field && field.tagName === 'SELECT' && Array.from(field.options).some(function (option) { return option.value === values[key]; })) { field.value = values[key]; }
        });
        var preview = form.querySelector('button[type="submit"]');
        if (preview) { preview.focus(); }
    });
}());
