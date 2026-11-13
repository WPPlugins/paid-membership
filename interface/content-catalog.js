/* Server markup is usable without this optional enhancement. */
(function () {
    'use strict';
    var controllers = new WeakMap();
    var observers = new WeakMap();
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
            if (key === 'layout' && !Number(query.sl)) { return; }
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
                root.querySelectorAll('.vwpm-hover-preview').forEach(stopPreview);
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
        if(window.vwpmCategorySearchV1)window.vwpmCategorySearchV1.mount(root);
        if (window.jQuery && window.jQuery.fn.dropdown) { window.jQuery(root).find('select.ui.dropdown:not([data-vwpm-category-search])').dropdown(); }
        var mode = root.dataset.themeMode;
        if (root.dataset.themeManaged === '1') { mode = document.documentElement.dataset.theme || document.body.dataset.theme || mode; }
        if (mode === 'auto') { mode = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'; }
        if (mode === 'dark' || mode === 'light') {
            root.dataset.catalogTheme = mode;
            root.querySelectorAll('.ui').forEach(function (element) { element.classList.toggle('inverted', mode === 'dark'); });
        }
        if (window.jQuery && window.jQuery.fn.rating) { window.jQuery(root).find('.ui.rating.readonly').rating('disable'); }
        justify(root);
        if (window.ResizeObserver && !observers.has(root)) {
            var lastWidth = root.clientWidth;
            var observer = new ResizeObserver(function () {
                if (lastWidth !== root.clientWidth) { lastWidth = root.clientWidth; justify(root); }
            });
            observer.observe(root); observers.set(root, observer);
        }
    }

    // Full rows share a media height. The last row keeps its natural target height.
    function justify(root) {
        if (root.dataset.layout !== 'justified') { return; }
        var items = root.querySelector('.vwpm-catalog-items');
        if (!items || !items.clientWidth) { return; }
        var cards = Array.from(items.children).filter(function (card) { return card.matches('.vwpm-card'); });
        var width = items.clientWidth;
        var gap = parseFloat(window.getComputedStyle(items).columnGap) || 8;
        var target = width < 600 ? 180 : 220;
        var row = [], total = 0;
        function finish(full) {
            var height = Math.min(full ? 320 : target, (width - Math.max(0, row.length - 1) * gap) / total);
            row.forEach(function (item) { item.card.style.width = Math.max(1, item.ratio * height) + 'px'; });
            row = []; total = 0;
        }
        cards.forEach(function (card) {
            var ratio = Number(card.dataset.vwpmAspect);
            ratio = Number.isFinite(ratio) && ratio > 0 ? Math.max(.35, Math.min(3, ratio)) : 4 / 3;
            row.push({card: card, ratio: ratio}); total += ratio;
            if (total * target + Math.max(0, row.length - 1) * gap >= width) { finish(true); }
        });
        if (row.length) { finish(false); }
    }

    function stopPreview(video) {
        video.dataset.wanted = '0'; video.dataset.playing = '0'; video.pause();
        try { video.currentTime = 0; } catch (error) { /* Unloaded promotional clip. */ }
    }
    function previewFor(target) {
        var card = target.closest('.vwpm-catalog article');
        return card ? card.querySelector('.vwpm-hover-preview') : null;
    }
    document.addEventListener('pointerover', function (event) {
        if (event.pointerType === 'touch' || (navigator.connection && navigator.connection.saveData) || (window.matchMedia && (!window.matchMedia('(hover: hover)').matches || window.matchMedia('(prefers-reduced-motion: reduce)').matches))) { return; }
        var video = previewFor(event.target);
        if (!video || (event.relatedTarget && video.closest('article').contains(event.relatedTarget))) { return; }
        video.dataset.wanted = '1';
        video.muted = true;
        if (!video.getAttribute('src')) { video.src = video.dataset.vwpmPreview; }
        var playing = video.play();
        if (playing && playing.then) { playing.then(function () {
            if (video.dataset.wanted === '1' && video.isConnected) { video.dataset.playing = '1'; }
            else { stopPreview(video); }
        }).catch(function () { video.dataset.playing = '0'; }); }
    });
    document.addEventListener('pointerout', function (event) {
        var video = previewFor(event.target);
        if (video && (!event.relatedTarget || !video.closest('article').contains(event.relatedTarget))) { stopPreview(video); }
    });
    document.addEventListener('visibilitychange', function () {
        if (document.hidden) { document.querySelectorAll('.vwpm-hover-preview').forEach(stopPreview); }
    });
    window.addEventListener('pagehide', function () { document.querySelectorAll('.vwpm-hover-preview').forEach(stopPreview); });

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
