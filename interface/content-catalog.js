/* Server markup is usable without this optional enhancement. */
(function () {
    'use strict';
    var controllers = new WeakMap();
    var stateMap = {page: 'p', type: 'ttype', access: 'tacc', category: 'cat', order: 'ob', tags: 'tags', name: 'name', layout: 'layout', status: 'status', source: 'source', cursor: 'cursor'};

    function preserveOtherState(root, target) {
        var prefix = 'vwpm_catalog[' + root.dataset.catalogId + ']';
        Array.from(target.searchParams.keys()).forEach(function (key) {
            if (key.indexOf('vwpm_catalog[') === 0 && key.indexOf(prefix + '[') !== 0) { target.searchParams.delete(key); }
        });
        new URL(window.location.href).searchParams.forEach(function (value, key) {
            if (key.indexOf('vwpm_catalog[') === 0 && key.indexOf(prefix + '[') !== 0) { target.searchParams.set(key, value); }
        });
    }

    function load(root, destination, push, navigateOnFailure) {
        var target = new URL(destination, window.location.href);
        if (target.origin !== window.location.origin) { return; }
        if (push) { preserveOtherState(root, target); }
        var previous = controllers.get(root);
        if (previous) { previous.abort(); }
        var controller = new AbortController();
        controllers.set(root, controller);
        var query = JSON.parse(root.dataset.query);
        var endpoint = new URL(root.dataset.endpoint, window.location.href);
        Object.keys(query).forEach(function (key) { endpoint.searchParams.set(key, String(query[key])); });
        Object.keys(stateMap).forEach(function (key) {
            var value = target.searchParams.get('vwpm_catalog[' + root.dataset.catalogId + '][' + key + ']');
            if (value !== null) { endpoint.searchParams.set(stateMap[key], key === 'page' ? String(Math.max(0, Number(value) - 1)) : value); }
        });
        endpoint.searchParams.set('page_url', target.href);
        root.setAttribute('aria-busy', 'true');
        fetch(endpoint.href, {credentials: 'same-origin', signal: controller.signal, cache: 'no-store'})
            .then(function (response) {
                if (!response.ok) { throw new Error('catalog'); }
                return response.text();
            })
            .then(function (html) {
                if (controllers.get(root) !== controller) { return; }
                var documentResult = new DOMParser().parseFromString(html, 'text/html');
                var fragment = documentResult.querySelector('.vwpm-catalog-fragment');
                if (!fragment) { throw new Error('catalog'); }
                root.replaceChildren(document.importNode(fragment, true));
                if (fragment.dataset && fragment.dataset.layout) { root.dataset.layout = fragment.dataset.layout; }
                root.removeAttribute('aria-busy');
                if (push) { preserveOtherState(root, target); window.history.pushState(null, '', target.href); }
                decorate(root);
                var navigation = root.querySelector('[aria-current="page"]');
                if (push && navigation) { navigation.setAttribute('tabindex', '-1'); navigation.focus({preventScroll: true}); }
            })
            .catch(function (error) {
                if (error.name === 'AbortError' || controllers.get(root) !== controller) { return; }
                root.removeAttribute('aria-busy');
                // The same normal URL remains the error path; do not leave an empty catalog.
                if (push) { preserveOtherState(root, target); }
                if (push || navigateOnFailure) { window.location.assign(target.href); }
            });
    }

    function decorate(root) {
        var mode = root.dataset.themeMode;
        if (root.dataset.themeManaged === '1') { mode = document.documentElement.dataset.theme || document.body.dataset.theme || mode; }
        if (mode === 'auto') { mode = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'; }
        if (mode === 'dark' || mode === 'light') {
            root.dataset.catalogTheme = mode;
            root.querySelectorAll('.ui').forEach(function (element) { element.classList.toggle('inverted', mode === 'dark'); });
        }
        if (window.jQuery && window.jQuery.fn.rating) { window.jQuery(root).find('.ui.rating.readonly').rating('disable'); }
    }

    document.addEventListener('click', function (event) {
        var link = event.target.closest('a[data-catalog-link]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) { return; }
        var root = link.closest('.vwpm-catalog');
        if (!root || !window.fetch || !window.AbortController) { return; }
        event.preventDefault(); load(root, link.href, true);
    });
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form.matches('.vwpm-catalog-filters') || !window.fetch || !window.AbortController) { return; }
        var root = form.closest('.vwpm-catalog');
        var destination = new URL(form.action, window.location.href);
        new FormData(form).forEach(function (value, key) { destination.searchParams.set(key, value); });
        event.preventDefault(); load(root, destination.href, true);
    });
    window.addEventListener('popstate', function () {
        document.querySelectorAll('.vwpm-catalog').forEach(function (root) { load(root, window.location.href, false, true); });
    });
    document.addEventListener('vws-theme-change', function () { document.querySelectorAll('.vwpm-catalog').forEach(decorate); });
    if (window.matchMedia) {
        var preference = window.matchMedia('(prefers-color-scheme: dark)');
        if (preference.addEventListener) { preference.addEventListener('change', function () { document.querySelectorAll('.vwpm-catalog').forEach(decorate); }); }
    }
    document.querySelectorAll('.vwpm-catalog').forEach(function (root) {
        decorate(root);
        var interval = Number(root.dataset.refresh);
        if (interval >= 30) { window.setInterval(function () {
            if (!document.hidden && !root.hasAttribute('aria-busy')) { load(root, window.location.href, false); }
        }, interval * 1000); }
    });
}());
