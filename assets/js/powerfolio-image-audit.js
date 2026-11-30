/**
 * PowerFolio Image Audit: inline alt text save (admin).
 */
(function () {
	'use strict';

	if (typeof powerfolioImageAudit === 'undefined') {
		return;
	}

	var cfg = powerfolioImageAudit;

	function setStatus(row, text) {
		var status = row.querySelector('.powerfolio-alt-status');
		if (status) {
			status.textContent = text;
		}
	}

	function save(row) {
		var input = row.querySelector('.powerfolio-alt-input');
		var button = row.querySelector('.powerfolio-alt-save');
		var alt = input ? input.value.trim() : '';

		if (!alt) {
			setStatus(row, cfg.i18n.empty);
			if (input) {
				input.focus();
			}
			return;
		}

		var body = new URLSearchParams();
		body.append('action', cfg.action);
		body.append('nonce', cfg.nonce);
		body.append('attachment_id', row.getAttribute('data-attachment-id'));
		body.append('alt', alt);

		button.disabled = true;
		setStatus(row, cfg.i18n.saving);

		fetch(cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		})
			.then(function (response) {
				return response.json().then(function (json) {
					return { ok: response.ok, json: json };
				});
			})
			.then(function (result) {
				if (!result.ok || !result.json || !result.json.success) {
					throw new Error((result.json && result.json.data && result.json.data.message) || cfg.i18n.error);
				}
				row.classList.add('powerfolio-alt-saved');
				input.disabled = true;
				setStatus(row, cfg.i18n.saved);
			})
			.catch(function (error) {
				button.disabled = false;
				setStatus(row, error && error.message ? error.message : cfg.i18n.error);
			});
	}

	document.addEventListener('click', function (event) {
		var button = event.target.closest ? event.target.closest('.powerfolio-alt-save') : null;
		if (!button) {
			return;
		}
		var row = button.closest('tr[data-attachment-id]');
		if (row) {
			save(row);
		}
	});

	document.addEventListener('keydown', function (event) {
		if (event.key !== 'Enter' || !event.target.classList || !event.target.classList.contains('powerfolio-alt-input')) {
			return;
		}
		event.preventDefault();
		var row = event.target.closest('tr[data-attachment-id]');
		if (row) {
			save(row);
		}
	});
})();
