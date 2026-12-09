/* Native, opt-in playback memory. Each form binds an authorized player and endpoint. */
(function () {
    'use strict';

    const controllers = new Set();
    let disposed = false;

    function dispose() {
        disposed = true;
        controllers.forEach(controller => controller.abort());
    }

    window.addEventListener('pagehide', dispose);
    window.addEventListener('pageshow', event => { if (event.persisted) location.reload(); });
    document.addEventListener('vwpm-reader-context-change', dispose);
    document.addEventListener('click', event => {
        const link = event.target.closest('a[href]');
        if (link && new URL(link.href, location.href).searchParams.get('action') === 'logout') dispose();
    }, true);

    async function request(form, operation, fields = {}) {
        if (disposed) throw new Error('disposed');
        const controller = new AbortController();
        controllers.add(controller);
        const timer = setTimeout(() => controller.abort(), 15000);
        const body = new URLSearchParams(new FormData(form));
        body.set('op', operation);
        for (const [key, value] of Object.entries(fields)) body.set(key, value);
        try {
            const response = await fetch(form.dataset.vwMemory, {method: 'POST', credentials: 'same-origin', body, signal: controller.signal});
            const result = await response.json();
            if (disposed || !response.ok || !result.success) throw new Error(result.data?.code || 'unavailable');
            return result.data;
        } finally {
            clearTimeout(timer);
            controllers.delete(controller);
        }
    }

    function timeLabel(position) {
        const seconds = Math.floor(position);
        const minutes = Math.floor(seconds / 60);
        const remainder = String(seconds % 60).padStart(2, '0');
        if (minutes < 60) return `${minutes}:${remainder}`;
        return `${Math.floor(minutes / 60)}:${String(minutes % 60).padStart(2, '0')}:${remainder}`;
    }

    function mount(form) {
        const shell = form.closest('[data-vw-memory-player]');
        if (!shell) return;
        const kind = form.dataset.mediaKind;
        if (!['audio', 'video'].includes(kind)) return;
        const players = Array.from(shell.querySelectorAll(kind)).filter(player => !player.matches('.vwpm-hover-preview,.videowhisperPreviewVideo,.vwvs-related-media') && !player.closest('.vwpm-audio-sample'));
        if (players.length !== 1) return;
        const player = players[0];
        const choice = form.elements.remember;
        const actions = form.querySelector('.vw-playback-memory-actions');
        const seek = form.querySelector('[data-memory-seek]');
        const reset = form.querySelector('[data-memory-reset]');
        const feedback = form.querySelector('[role=status]');
        const messages = JSON.parse(form.dataset.messages);
        let state = null;
        let confirmed = choice.checked;
        let pending = false;
        let saving = null;
        let lastSave = 0;
        let lastPosition = -1;
        let seekOnLoad = null;

        function showState(result) {
            if (result?.media?.kind !== kind || typeof result.enabled !== 'boolean') throw new Error('unavailable');
            state = result;
            confirmed = result.enabled;
            choice.checked = confirmed;
            const position = result.progress;
            actions.hidden = !result.has_position;
            seek.hidden = !position || position.completed || position.position < 1;
            if (!seek.hidden) seek.textContent = messages.resume.replace('%1$s', timeLabel(position.position));
        }

        function setPending(value) {
            pending = value;
            form.setAttribute('aria-busy', String(value));
            seek.disabled = value;
            reset.disabled = value;
        }

        async function change(operation) {
            if (pending || disposed) {
                choice.checked = confirmed;
                return;
            }
            const requested = choice.checked;
            seekOnLoad = null;
            setPending(true);
            feedback.textContent = '';
            try {
                await saving;
                const result = await request(form, operation, {remember: requested ? '1' : ''});
                showState(result);
                lastSave = 0;
                lastPosition = -1;
                if (operation === 'reset') {
                    if (Number.isFinite(player.duration)) player.currentTime = 0;
                    feedback.textContent = messages.cleared;
                } else {
                    feedback.textContent = confirmed ? messages.enabled : messages.disabled;
                }
            } catch (error) {
                choice.checked = confirmed;
                if (!disposed) {
                    feedback.textContent = messages.failure;
                    try {
                        showState(await request(form, 'state'));
                        if (operation === 'preference' && confirmed === requested) {
                            feedback.textContent = confirmed ? messages.enabled : messages.disabled;
                        } else if (operation === 'reset' && !state.has_position) {
                            feedback.textContent = messages.cleared;
                        }
                    } catch (ignored) { /* Leave the last confirmed choice visible. */ }
                }
            } finally {
                setPending(false);
            }
        }

        function save(force) {
            if (disposed || pending || saving || !confirmed || !state?.enabled || !Number.isFinite(player.duration) || !Number.isFinite(player.currentTime) || player.currentTime < 1) return;
            const now = Date.now();
            if (!force && now - lastSave < 30000) return;
            if (Math.abs(player.currentTime - lastPosition) < 0.5 && !player.ended) return;
            const position = player.currentTime;
            saving = request(form, 'progress', {generation: state.generation, media_key: state.media.key, position: position.toFixed(3), duration: player.duration.toFixed(3)}).then(() => {
                lastSave = now;
                lastPosition = position;
            }).catch(async error => {
                state = null;
                if (!disposed && !pending) {
                    try {
                        const result = await request(form, 'state');
                        if (!pending) showState(result);
                    } catch (ignored) { actions.hidden = true; }
                    if (error.message !== 'stale' || !state) feedback.textContent = messages.failure;
                }
            }).finally(() => { saving = null; });
        }

        choice.addEventListener('change', () => change('preference'));
        form.addEventListener('submit', event => { event.preventDefault(); change('preference'); });
        reset.addEventListener('click', () => change('reset'));
        seek.addEventListener('click', () => {
            if (pending || !confirmed || !state?.progress) return;
            seekOnLoad = state.progress.position;
            if (Number.isFinite(player.duration)) applySeek();
            else { player.preload = 'metadata'; player.load(); }
        });
        function applySeek() {
            if (!disposed && confirmed && seekOnLoad !== null && Number.isFinite(player.duration)) {
                player.currentTime = Math.min(seekOnLoad, Math.max(0, player.duration - 0.1));
                seekOnLoad = null;
                seek.hidden = true;
            }
        }
        player.addEventListener('loadedmetadata', applySeek);
        player.addEventListener('timeupdate', () => { if (!player.paused && !player.seeking) save(false); });
        player.addEventListener('pause', () => save(true));
        player.addEventListener('ended', () => save(true));
        form.querySelector('[data-memory-submit]').hidden = true;
        if (confirmed || form.dataset.hasPosition === '1') {
            setPending(true);
            request(form, 'state').then(showState).catch(() => {
                if (!disposed) feedback.textContent = messages.failure;
            }).finally(() => setPending(false));
        }
    }

    document.querySelectorAll('[data-vw-memory]').forEach(mount);
}());
