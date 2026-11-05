/* Accepted results offer review only; the server revalidates the stored attachment. */
(function () {
	'use strict';
	document.addEventListener('videowhisper-recorder:saved', function (event) {
		var data = event.detail || {};
		if (data.type !== 'audio' && (!data.metadata || !data.metadata.mediaInfo || data.metadata.mediaInfo.type !== 'audio')) { return; }
		var id = data.metadata && data.metadata.attachmentId;
		if (typeof id !== 'string' && (typeof id !== 'number' || !Number.isSafeInteger(id))) { return; }
		if (!/^[1-9][0-9]*$/.test(String(id || ''))) { return; }
		var labels = window.vwpmRecorderDrafts || {};
		if (!labels.reviewUrl) { return; }
		var url = new URL(labels.reviewUrl, window.location.href);
		url.searchParams.set('attachment_id', String(id));
		document.querySelectorAll('[data-vwpm-recorder-drafts] [data-vwpm-recorder-saved]').forEach(function (target) {
			var link = document.createElement('a');
			link.href = url.href;
			link.className = 'ui tiny button';
			link.textContent = labels.reviewLabel || 'Review this accepted recording as a download draft';
			target.replaceChildren(link);
		});
	});
}());
