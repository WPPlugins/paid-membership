/* Native editor enhancement. Member access is committed before Gutenberg publishes a post. */
(function () {
 'use strict';
 function init() {
  var root = document.getElementById('vwpm-site-plans'), mode = document.getElementById('vwpm-availability-mode');
  if (!root || !mode || !window.fetch || !window.AbortController) return;
  var save = root.querySelector('[data-vwpm-save-member-access]'), reset = root.querySelector('[data-vwpm-reset-member-access]');
  var status = root.querySelector('.vwpm-availability-save-status'), current = root.querySelector('.vwpm-availability-current');
  if (!save || !reset || !status) return;
  var config = window.vwpmMemberAvailability || {}, busy = false, dirty = false, snapshot, controller;
  var names = ['vwpm_site_rule_present', 'vwpm_site_rule_nonce', 'vwpm_site_rule_revision', 'vwpm_site_plans[]', 'vwpm_availability_present', 'vwpm_availability_revision', 'vwpm_availability_nonce', 'vwpm_availability_mode', 'vwpm_availability_date', 'vwpm_availability_days', 'vwpm_availability_timezone'];
  var controls = Array.from(root.querySelectorAll('input,select')).filter(function (field) { return names.indexOf(field.name) !== -1; });
  function state() { return controls.map(function (field) { return {value: field.value, checked: field.checked}; }); }
  function editorLock(locked) {
   var editor = window.wp && window.wp.data && window.wp.data.dispatch('core/editor');
   if (editor && typeof editor.lockPostSaving === 'function') {
    if (locked) editor.lockPostSaving('vwpm-member-access');
    else editor.unlockPostSaving('vwpm-member-access');
   }
  }
  function presentation() {
   root.querySelectorAll('[data-vwpm-calendar],[data-vwpm-source-days]').forEach(function (row) {
    row.hidden = mode.value !== (row.hasAttribute('data-vwpm-calendar') ? 'calendar_utc' : 'source_days');
    row.querySelectorAll('input').forEach(function (field) { field.disabled = busy || row.hidden; });
   });
  }
  function changed() {
   presentation(); dirty = JSON.stringify(state()) !== JSON.stringify(snapshot);
   editorLock(dirty || busy); reset.hidden = !dirty; save.disabled = busy;
   if (dirty && !busy) status.textContent = config.dirty || 'Save member access or reset its unsaved changes before saving or publishing this item.';
   else if (!busy && status.textContent === config.dirty) status.textContent = '';
  }
  snapshot = state(); save.hidden = false; presentation();
  root.addEventListener('input', changed); root.addEventListener('change', changed);
  var form = root.closest('form');
  if (form) form.addEventListener('submit', function (event) {
   if (!dirty && !busy) return;
   event.preventDefault(); status.textContent = config.dirty || 'Save member access or reset its unsaved changes before saving or publishing this item.'; save.focus();
  });
  reset.addEventListener('click', function () {
   if (busy) return;
   controls.forEach(function (field, index) { field.value = snapshot[index].value; if (field.type === 'checkbox') field.checked = snapshot[index].checked; });
   status.textContent = ''; changed();
  });
  save.addEventListener('click', function () {
   if (busy) return;
   var body = new URLSearchParams(); body.set('action', 'vwpm_save_member_availability_v1'); body.set('post_id', save.dataset.vwpmSaveMemberAccess);
   controls.forEach(function (field) { if (!field.disabled && (field.type !== 'checkbox' || field.checked)) body.append(field.name, field.value); });
   var disabled = controls.map(function (field) { return field.disabled; });
   busy = true; controller = new AbortController(); editorLock(true); save.disabled = true; reset.disabled = true;
   controls.forEach(function (field) { field.disabled = true; }); root.setAttribute('aria-busy', 'true');
   status.textContent = config.working || 'Saving the member access policy…';
   var timeout = setTimeout(function () { controller.abort(); }, 15000);
   fetch(config.url || window.ajaxurl, {method: 'POST', credentials: 'same-origin', headers: {'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'}, body: body.toString(), signal: controller.signal})
    .then(function (response) { return response.json(); })
    .then(function (response) {
     if (!response || !response.success) throw new Error(response && response.data && typeof response.data.message === 'string' ? response.data.message : '');
     var data = response.data;
     if (!data || typeof data.rule_revision !== 'string' || !/^[a-f0-9]{64}$/.test(data.rule_revision) || typeof data.availability_revision !== 'string' || !/^[a-f0-9]{64}$/.test(data.availability_revision)) throw new Error('');
     root.querySelector('[name="vwpm_site_rule_revision"]').value = data.rule_revision;
     root.querySelector('[name="vwpm_availability_revision"]').value = data.availability_revision;
     if (current) current.textContent = typeof data.label === 'string' ? data.label : '';
     snapshot = state(); dirty = false;
     status.textContent = typeof data.message === 'string' ? data.message : '';
    })
    .catch(function (error) { status.textContent = error.message || config.failure || 'The save could not be confirmed. Reload this item to review its retained member access before trying again.'; })
    .finally(function () {
     clearTimeout(timeout); busy = false; controls.forEach(function (field, index) { field.disabled = disabled[index]; });
     save.disabled = false; reset.disabled = false; root.removeAttribute('aria-busy'); presentation();
     dirty = JSON.stringify(state()) !== JSON.stringify(snapshot); reset.hidden = !dirty; editorLock(dirty);
    });
  });
 }
 if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
 else init();
}());
