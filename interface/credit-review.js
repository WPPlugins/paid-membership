/* The server remains authoritative. No refresh, consent or financial action is automatic. */
(function () {
    'use strict';
    var labels = window.vwpmCreditReview || {};
    document.querySelectorAll('[data-vwpm-credit-review]').forEach(function (review) {
        var seconds = Number(review.getAttribute('data-vwpm-credit-seconds'));
        var status = review.querySelector('[data-vwpm-credit-countdown]');
        var apply = review.querySelector('[data-vwpm-credit-apply]');
        if (!Number.isFinite(seconds) || seconds < 0 || seconds > 600 || !status || !apply) { return; }
        var start = performance.now();
        var previous = -1;
        var timer;
        function update() {
            var left = Math.max(0, Math.ceil(seconds - (performance.now() - start) / 1000));
            // Announce once a minute and at expiry, rather than interrupting every second.
            var minute = Math.ceil(left / 60);
            if (minute !== previous || !left) {
                var clock = String(Math.floor(left / 60)) + ':' + String(left % 60).padStart(2, '0');
                status.textContent = left ? (labels.remaining || 'Review expires in %1$s.').replace('%1$s', clock) : (labels.expired || 'This review has expired. Check the audit and review again before confirming any credit.');
                previous = minute;
            }
            if (!left) { apply.disabled = true; clearInterval(timer); }
        }
        update();
        if (!apply.disabled) { timer = setInterval(update, 1000); }
        window.addEventListener('pageshow', update);
    });
}());
