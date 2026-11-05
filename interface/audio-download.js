/* Deliberate native sample playback; no startup requests, autoplay or polling. */
(function () {
  'use strict';
  var active = null;
  function pauseActive() {
    if (active) { active.pause(); }
    active = null;
  }
  document.addEventListener('play', function (event) {
    var player = event.target;
    if (!player || !player.matches || !player.matches('audio.vwpm-audio-sample__player')) { return; }
    if (active && active !== player) { active.pause(); }
    active = player;
  }, true);
  document.addEventListener('ended', function (event) {
    if (event.target === active) { active = null; }
  }, true);
  document.addEventListener('visibilitychange', function () {
    if (document.hidden) { pauseActive(); }
  });
  window.addEventListener('pagehide', pauseActive);
  window.addEventListener('popstate', pauseActive);
  if (typeof MutationObserver !== 'undefined' && document.documentElement) {
    new MutationObserver(function () {
      if (active && !active.isConnected) { pauseActive(); }
    }).observe(document.documentElement, { childList: true, subtree: true });
  }
}());
