/* Google is loaded only after explicit form consent and submission. */
(function () {
 'use strict';
 var loading;
 function google(key) {
  if (!loading) loading = new Promise(function (resolve, reject) {
   var script = document.createElement('script');
   script.src = 'https://www.google.com/recaptcha/api.js?render=' + encodeURIComponent(key);
   script.onload = function () { if (window.grecaptcha) window.grecaptcha.ready(resolve); else reject(); };
   script.onerror = reject; document.head.appendChild(script);
  });
  return loading;
 }
 document.querySelectorAll('.vwpm-account-form').forEach(function (form) {
  var token = form.querySelector('[name="captcha_token"]'); if (!token) return;
  form.addEventListener('submit', function (event) {
   event.preventDefault();
   var consent = form.querySelector('[name="google_consent"]');
   if (!consent || !consent.checked || form.dataset.verifying === '1') return;
   var config = window.vwpmAccounts || {}, status = form.querySelector('.vwpm-captcha-status'), timeout;
   form.dataset.verifying = '1'; form.setAttribute('aria-busy', 'true'); status.textContent = config.working || 'Verifying your request…';
   var verification = google(config.siteKey || '').then(function () {
    return window.grecaptcha.execute(config.siteKey, {action: 'vwpm_' + form.dataset.accountAction});
   });
   Promise.race([verification, new Promise(function (_, reject) { timeout = setTimeout(reject, 12000); })]).then(function (result) {
    clearTimeout(timeout);
    if (!consent.checked || typeof result !== 'string' || !result || result.length > 4096) throw new Error('Verification unavailable');
    if (!form.reportValidity()) { form.dataset.verifying = '0'; form.setAttribute('aria-busy', 'false'); status.textContent = ''; return; }
    token.value = result; HTMLFormElement.prototype.submit.call(form);
   }).catch(function () { clearTimeout(timeout); form.setAttribute('aria-busy', 'false'); loading = null; form.dataset.verifying = '0'; token.value = ''; status.textContent = config.failure || 'Google verification is unavailable. Try again or contact the site administrator.'; });
  });
 });
}());
