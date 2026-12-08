(function () {
	'use strict';

	var data = window.bbasData || {};
	var i18n = data.i18n || {};


	function qs(selector, scope) {
		return (scope || document).querySelector(selector);
	}

	function qsa(selector, scope) {
		return Array.prototype.slice.call((scope || document).querySelectorAll(selector));
	}

	function on(el, type, handler) {
		if (el) {
			el.addEventListener(type, handler);
		}
	}

	function post(action, payload) {
		var body = new URLSearchParams();
		body.append('action', action);
		body.append('nonce', data.nonce || '');
		Object.keys(payload || {}).forEach(function (key) {
			body.append(key, payload[key]);
		});

		return fetch(data.ajaxUrl || window.ajaxurl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		}).then(function (response) {
			return response.json();
		});
	}

	function validIcon(name) {
		return String(name || 'gear').replace(/[^A-Za-z0-9_-]/g, '');
	}

	function icon(name, cls) {
		var svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
		svg.setAttribute('class', 'bbas-ico ' + (cls || 'bbas-ico--sm'));
		svg.setAttribute('aria-hidden', 'true');
		var use = document.createElementNS('http://www.w3.org/2000/svg', 'use');
		use.setAttribute('href', '#bbas-i-' + validIcon(name));
		svg.appendChild(use);
		return svg;
	}


	window.bbasToast = function (type, message) {
		var classes = {
			success: 'toast-success',
			error: 'toast-error',
			warning: 'toast-warning',
			info: 'toast-info'
		};

		if (typeof window.Toastify !== 'function') {
			return;
		}

		window.Toastify({
			text: String(message || ''),
			duration: 5000,
			close: true,
			gravity: 'top',
			position: 'right',
			offset: { y: 58 },
			className: 'bbas-toast ' + (classes[type] || classes.info),
			selector: qs('.bbas-app') || document.body,
			stopOnFocus: true
		}).showToast();
	};


	var lastTrigger = null;

	function focusables(overlay) {
		return qsa('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])', overlay)
			.filter(function (el) {
				return el.offsetParent !== null;
			});
	}

	function openModal(overlay) {
		if (!overlay) {
			return;
		}
		lastTrigger = document.activeElement;
		overlay.removeAttribute('hidden');
		var first = focusables(overlay)[0];
		if (first) {
			first.focus();
		}
	}

	function closeModal(overlay) {
		if (!overlay) {
			return;
		}
		overlay.setAttribute('hidden', '');
		if (lastTrigger && lastTrigger.focus) {
			lastTrigger.focus();
		}
	}

	document.addEventListener('click', function (event) {
		var closer = event.target.closest('[data-bbas-close]');
		if (closer) {
			closeModal(closer.closest('.bbas-modal-overlay'));
			return;
		}
		if (event.target.classList && event.target.classList.contains('bbas-modal-overlay')) {
			closeModal(event.target);
		}
	});

	document.addEventListener('keydown', function (event) {
		var open = qsa('.bbas-modal-overlay').filter(function (overlay) {
			return !overlay.hasAttribute('hidden');
		});
		if (!open.length) {
			return;
		}
		var overlay = open[open.length - 1];

		if ('Escape' === event.key) {
			event.preventDefault();
			closeModal(overlay);
			return;
		}
		if ('Tab' === event.key) {
			var list = focusables(overlay);
			if (!list.length) {
				return;
			}
			var first = list[0];
			var last = list[list.length - 1];
			if (event.shiftKey && document.activeElement === first) {
				event.preventDefault();
				last.focus();
			} else if (!event.shiftKey && document.activeElement === last) {
				event.preventDefault();
				first.focus();
			}
		}
	});

	window.bbasConfirm = function (message, onConfirm, options) {
		options = options || {};
		var overlay = document.createElement('div');
		overlay.className = 'bbas-modal-overlay';

		var modal = document.createElement('div');
		modal.className = 'bbas-modal bbas-modal--sm';
		modal.setAttribute('role', 'dialog');
		modal.setAttribute('aria-modal', 'true');

		var header = document.createElement('div');
		header.className = 'bbas-modal-header';
		var title = document.createElement('h2');
		title.className = 'bbas-modal-title';
		title.textContent = options.title || i18n.confirm_title || 'Please confirm';
		var close = document.createElement('button');
		close.type = 'button';
		close.className = 'bbas-modal-close';
		close.setAttribute('aria-label', i18n.close || 'Close');
		close.appendChild(icon('x'));
		header.appendChild(title);
		header.appendChild(close);

		var body = document.createElement('div');
		body.className = 'bbas-modal-body';
		var text = document.createElement('p');
		text.textContent = message;
		body.appendChild(text);

		var footer = document.createElement('div');
		footer.className = 'bbas-modal-footer';
		var cancel = document.createElement('button');
		cancel.type = 'button';
		cancel.className = 'bbas-btn bbas-btn--ghost';
		cancel.textContent = i18n.cancel || 'Cancel';
		var confirm = document.createElement('button');
		confirm.type = 'button';
		confirm.className = 'bbas-btn ' + (options.danger ? 'bbas-btn--danger' : 'bbas-btn--pri');
		confirm.textContent = options.confirmLabel || i18n.confirm || 'Confirm';
		footer.appendChild(cancel);
		footer.appendChild(confirm);

		modal.appendChild(header);
		modal.appendChild(body);
		modal.appendChild(footer);
		overlay.appendChild(modal);
		document.body.appendChild(overlay);
		openModal(overlay);

		function destroy() {
			if (overlay.parentNode) {
				overlay.parentNode.removeChild(overlay);
			}
			if (lastTrigger && lastTrigger.focus) {
				lastTrigger.focus();
			}
		}

		on(close, 'click', destroy);
		on(cancel, 'click', destroy);
		on(overlay, 'click', function (event) {
			if (event.target === overlay) {
				destroy();
			}
		});
		on(confirm, 'click', function () {
			destroy();
			if ('function' === typeof onConfirm) {
				onConfirm();
			}
		});
	};


	function closeDropdowns(except) {
		qsa('.bbas-drop-menu').forEach(function (menu) {
			if (menu !== except) {
				menu.setAttribute('hidden', '');
				var trigger = menu.parentNode.querySelector('.bbas-drop-trigger');
				if (trigger) {
					trigger.setAttribute('aria-expanded', 'false');
				}
			}
		});
	}

	document.addEventListener('click', function (event) {
		var trigger = event.target.closest('.bbas-drop-trigger');
		if (trigger) {
			event.stopPropagation();
			var menu = trigger.parentNode.querySelector('.bbas-drop-menu');
			if (!menu) {
				return;
			}
			var isHidden = menu.hasAttribute('hidden');
			closeDropdowns(menu);
			if (isHidden) {
				menu.removeAttribute('hidden');
				trigger.setAttribute('aria-expanded', 'true');
			} else {
				menu.setAttribute('hidden', '');
				trigger.setAttribute('aria-expanded', 'false');
			}
			return;
		}
		if (!event.target.closest('.bbas-drop')) {
			closeDropdowns();
		}
	});


	var palette = qs('#bbas-palette');
	var paletteInput = qs('#bbas-pal-input');
	var paletteList = qs('#bbas-pal-list');
	var paletteState = { items: [], selected: 0 };

	function openPalette() {
		if (!palette) {
			return;
		}
		palette.removeAttribute('hidden');
		if (paletteInput) {
			paletteInput.value = '';
			paletteInput.focus();
		}
		buildPalette('');
	}

	function closePalette() {
		if (palette) {
			palette.setAttribute('hidden', '');
		}
	}

	function buildPalette(query) {
		if (!paletteList) {
			return;
		}
		var needle = String(query || '').toLowerCase().trim();
		var source = data.searchIndex || [];
		var filtered = source.filter(function (item) {
			if (!needle) {
				return true;
			}
			return (item.t + ' ' + item.g + ' ' + (item.k || '')).toLowerCase().indexOf(needle) !== -1;
		}).slice(0, 60);

		paletteList.textContent = '';
		paletteState.items = filtered;
		paletteState.selected = 0;

		if (!filtered.length) {
			var empty = document.createElement('div');
			empty.className = 'bbas-pal-empty';
			empty.textContent = i18n.no_results || 'Nothing found.';
			paletteList.appendChild(empty);
			return;
		}

		var group = '';
		filtered.forEach(function (item, index) {
			if (item.g !== group) {
				group = item.g;
				var head = document.createElement('div');
				head.className = 'bbas-pal-head';
				head.textContent = group;
				paletteList.appendChild(head);
			}

			var row = document.createElement('a');
			row.className = 'bbas-pal-row' + (0 === index ? ' is-active' : '');
			row.href = item.u;
			row.setAttribute('role', 'option');
			row.id = 'bbas-pal-item-' + index;
			row.setAttribute('data-index', String(index));

			var tile = document.createElement('span');
			tile.className = 'bbas-pal-ic';
			tile.appendChild(icon(item.i || 'gear', 'bbas-ico--xs'));

			var label = document.createElement('span');
			label.className = 'bbas-pal-label';
			label.textContent = item.t;

			row.appendChild(tile);
			row.appendChild(label);
			paletteList.appendChild(row);
		});

		highlightPalette(0);
	}

	function highlightPalette(index) {
		var rows = qsa('.bbas-pal-row', paletteList);
		if (!rows.length) {
			return;
		}
		paletteState.selected = Math.max(0, Math.min(index, rows.length - 1));
		rows.forEach(function (row, i) {
			row.classList.toggle('is-active', i === paletteState.selected);
		});
		rows[paletteState.selected].scrollIntoView({ block: 'nearest' });
		if (paletteInput) {
			paletteInput.setAttribute('aria-activedescendant', 'bbas-pal-item-' + paletteState.selected);
		}
	}

	on(qs('#bbas-search'), 'click', openPalette);
	on(qs('#bbas-search-mob'), 'click', openPalette);
	on(qs('#bbas-pal-close'), 'click', closePalette);
	on(paletteInput, 'input', function (event) {
		buildPalette(event.target.value);
	});
	on(paletteInput, 'keydown', function (event) {
		if ('ArrowDown' === event.key) {
			event.preventDefault();
			highlightPalette(paletteState.selected + 1);
		} else if ('ArrowUp' === event.key) {
			event.preventDefault();
			highlightPalette(paletteState.selected - 1);
		} else if ('Enter' === event.key) {
			event.preventDefault();
			var rows = qsa('.bbas-pal-row', paletteList);
			if (rows[paletteState.selected]) {
				window.location.href = rows[paletteState.selected].href;
			}
		} else if ('Escape' === event.key) {
			closePalette();
		}
	});
	on(palette, 'click', function (event) {
		if (event.target === palette) {
			closePalette();
		}
	});

	document.addEventListener('keydown', function (event) {
		var isShortcut = (event.ctrlKey || event.metaKey) && 'k' === String(event.key).toLowerCase();
		if (!isShortcut) {
			return;
		}
		event.preventDefault();
		event.stopPropagation();
		if (typeof event.stopImmediatePropagation === 'function') {
			event.stopImmediatePropagation();
		}
		openPalette();
	}, true);


	document.addEventListener('click', function (event) {
		var mark = event.target.closest('[data-bbas-mark-read]');
		if (!mark) {
			return;
		}
		event.preventDefault();
		post('bbas_mark_notifications_read', {}).then(function (response) {
			if (!response || !response.success) {
				window.bbasToast('error', i18n.error || 'Request failed.');
				return;
			}
			qsa('[data-bbas-unread-badge]').forEach(function (badge) {
				badge.parentNode.removeChild(badge);
			});
			qsa('[data-bbas-unread-label]').forEach(function (label) {
				label.textContent = (i18n.unread || '%d unread').replace('%d', '0');
			});
			window.bbasToast('success', i18n.marked_read || 'All notifications marked as read.');
		}).catch(function () {
			window.bbasToast('error', i18n.error || 'Request failed.');
		});
	});

	on(qs('#bbas-notif-toggle'), 'click', function (event) {
		var button = event.currentTarget;
		var card = qs('#bbas-notif');
		var open = 'true' === button.getAttribute('aria-expanded');
		qsa('.bbas-notif-row--extra', card).forEach(function (row) {
			if (open) {
				row.setAttribute('hidden', '');
			} else {
				row.removeAttribute('hidden');
			}
		});
		button.setAttribute('aria-expanded', open ? 'false' : 'true');
		button.textContent = open ? button.getAttribute('data-more') : button.getAttribute('data-less');
	});


	document.addEventListener('click', function (event) {
		var toggle = event.target.closest('[data-bbas-toggle]');
		if (!toggle) {
			return;
		}
		event.preventDefault();

		var key = toggle.getAttribute('data-key');
		var next = '1' === toggle.getAttribute('data-value') ? 0 : 1;
		var group = qsa('[data-bbas-toggle][data-key="' + key + '"]');

		group.forEach(function (item) {
			item.disabled = true;
			item.setAttribute('aria-busy', 'true');
		});

		post('bbas_toggle_setting', { key: key, value: next }).then(function (response) {
			group.forEach(function (item) {
				item.disabled = false;
				item.removeAttribute('aria-busy');
				if (!response || !response.success) {
					return;
				}
				item.setAttribute('data-value', next ? '1' : '0');
				item.setAttribute('aria-checked', next ? 'true' : 'false');
				item.classList.toggle('is-on', !!next);
			});

			qsa('[data-bbas-toggle-input="' + key + '"]').forEach(function (input) {
				input.value = next ? '1' : '0';
			});

			if (!response || !response.success) {
				window.bbasToast('error', (response && response.data && response.data.message) || i18n.error || 'Request failed.');
				return;
			}

			if ('enabled' === key) {
				qsa('[data-bbas-state-title]').forEach(function (el) {
					el.textContent = next ? 'Protection is active' : 'Protection is paused';
				});
				qsa('[data-bbas-state-short]').forEach(function (el) {
					el.textContent = next ? 'Protection active' : 'Protection paused';
				});
				qsa('[data-bbas-state-icon]').forEach(function (el) {
					el.classList.toggle('bbas-tx-green', !!next);
					el.classList.toggle('bbas-tx-amber', !next);
					var use = el.querySelector('use');
					if (use) {
						use.setAttribute('href', next ? '#bbas-i-shieldCheck' : '#bbas-i-shield');
					}
				});
			}

			window.bbasToast('success', next ? (i18n.enabled || 'Setting enabled.') : (i18n.disabled || 'Setting disabled.'));
		}).catch(function () {
			group.forEach(function (item) {
				item.disabled = false;
				item.removeAttribute('aria-busy');
			});
			window.bbasToast('error', i18n.error || 'Request failed.');
		});
	});


	var snav = qs('#bbas-snav');
	var settingsForm = qs('[data-bbas-settings-form]');

	function activateTab(id, updateHash) {
		if (!id) {
			return;
		}

		qsa('.bbas-snav-item', snav).forEach(function (item) {
			var active = item.getAttribute('data-snav-tab') === id;
			item.classList.toggle('is-active', active);
			item.setAttribute('aria-current', active ? 'true' : 'false');
			item.setAttribute('aria-selected', active ? 'true' : 'false');
			if (active) {
				var name = item.getAttribute('data-snav-label') || id;
				var label = qs('.bbas-snav-toggle-label', snav);
				if (label) {
					label.textContent = name;
				}
				var toggleBtn = qs('.bbas-snav-toggle', snav);
				var format = toggleBtn && toggleBtn.getAttribute('data-label-format');
				if (format) {
					toggleBtn.setAttribute('aria-label', format.replace('%s', name));
				}
				if (item.classList.contains('is-advanced')) {
					setSimpleMode(false);
				}
			}
		});

		qsa('[data-tabpanel]', qs('.bbas-page')).forEach(function (panel) {
			if (panel.getAttribute('data-tabpanel') === id) {
				panel.removeAttribute('hidden');
			} else {
				panel.setAttribute('hidden', '');
			}
		});

		snav.classList.remove('is-open');
		var mobile = qs('.bbas-snav-toggle', snav);
		if (mobile) {
			mobile.setAttribute('aria-expanded', 'false');
		}

		if (updateHash && window.history && window.history.replaceState) {
			window.history.replaceState(null, '', '#' + id);
		}

		var activeTab = qs('[data-bbas-active-tab]');
		if (activeTab) {
			activeTab.value = id;
		}
	}

	function setSimpleMode(simple) {
		if (!snav) {
			return;
		}
		snav.classList.toggle('is-simple-mode', simple);
		var toggle = qs('[data-bbas-simple-toggle]');
		if (toggle) {
			toggle.checked = !simple;
		}
		try {
			window.localStorage.setItem('bbas_simple_mode', simple ? '1' : '0');
		} catch (error) {
		}
	}

	function focusSetting(key) {
		if (!key) {
			return;
		}
		var field = qs('[data-setting="' + key + '"]');
		if (!field) {
			return;
		}
		field.scrollIntoView({ behavior: 'smooth', block: 'center' });
		field.classList.add('is-hl');
		window.setTimeout(function () {
			field.classList.remove('is-hl');
		}, 2600);
		var controls = qsa('input:not([type="hidden"]), select, textarea, button', field).filter(function (node) {
			return node.offsetParent !== null && !node.disabled;
		});
		var control = controls.length ? controls[0] : qs('input, select, textarea, button', field);
		if (control) {
			control.focus({ preventScroll: true });
		}
	}

	if (snav) {
		var simpleDefault = snav.classList.contains('is-simple-mode');
		try {
			if ('0' === window.localStorage.getItem('bbas_simple_mode')) {
				simpleDefault = false;
			}
		} catch (error) {
		}
		setSimpleMode(simpleDefault);

		snav.addEventListener('click', function (event) {
			var toggle = event.target.closest('.bbas-snav-toggle');
			if (toggle) {
				var open = snav.classList.toggle('is-open');
				toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
				return;
			}

			var item = event.target.closest('.bbas-snav-item');
			if (item) {
				event.preventDefault();
				activateTab(item.getAttribute('data-snav-tab'), true);
				return;
			}

			var sub = event.target.closest('[data-snav-subitem]');
			if (sub) {
				event.preventDefault();
				activateTab(sub.getAttribute('data-snav-tab'), true);
				focusSetting(sub.getAttribute('data-snav-subitem'));
			}
		});

		var simpleToggle = qs('[data-bbas-simple-toggle]');
		on(simpleToggle, 'change', function () {
			setSimpleMode(!simpleToggle.checked);
			if (simpleToggle.checked) {
				return;
			}
			// Simple mode hides advanced sections; leave the hidden one for the
			// first section still listed so panel, selection and URL agree.
			var current = qs('.bbas-snav-item[aria-selected="true"]', snav);
			if (current && current.classList.contains('is-advanced')) {
				var fallback = qs('.bbas-snav-item:not(.is-advanced)', snav);
				if (fallback) {
					activateTab(fallback.getAttribute('data-snav-tab'), true);
				}
			}
		});

		var snavSearch = qs('.bbas-snav-search-input', snav);
		var snavClear = qs('.bbas-snav-search-clear', snav);

		function filterSnav() {
			if (!snavSearch) {
				return;
			}
			var needle = snavSearch.value.toLowerCase().trim();
			snav.classList.toggle('has-search', '' !== needle);

			qsa('.bbas-snav-item', snav).forEach(function (item) {
				var label = (item.getAttribute('data-snav-label') || '').toLowerCase();
				var subs = qsa('[data-snav-subitem]', item.nextElementSibling || document.createElement('div')).filter(function (sub) {
					var text = (sub.textContent + ' ' + (sub.getAttribute('data-snav-key') || '')).toLowerCase();
					return text.indexOf(needle) !== -1;
				});
				var visible = !needle || label.indexOf(needle) !== -1 || subs.length > 0;
				item.classList.toggle('is-hidden', !visible);
				item.classList.toggle('has-submatch', !!needle && subs.length > 0);
				var box = item.nextElementSibling;
				if (box && box.classList.contains('bbas-snav-subitems')) {
					qsa('[data-snav-subitem]', box).forEach(function (sub) {
						var text = (sub.textContent + ' ' + (sub.getAttribute('data-snav-key') || '')).toLowerCase();
						sub.classList.toggle('is-hidden', !!needle && text.indexOf(needle) === -1);
					});
				}
			});

			qsa('.bbas-snav-group', snav).forEach(function (group) {
				var visible = qsa('.bbas-snav-item', group).some(function (item) {
					return !item.classList.contains('is-hidden');
				});
				group.style.display = visible ? '' : 'none';
			});

			// Simple mode hides advanced matches with CSS, so count only what shows.
			var empty = qs('.bbas-snav-empty', snav);
			if (empty) {
				var simple = snav.classList.contains('is-simple-mode');
				var matches = qsa('.bbas-snav-item:not(.is-hidden)', snav);
				var shown = matches.filter(function (item) {
					return !simple || !item.classList.contains('is-advanced');
				});
				var message = '';
				if (needle && !shown.length) {
					message = matches.length ? empty.getAttribute('data-empty-advanced') : empty.getAttribute('data-empty');
				}
				if (empty.textContent !== message) {
					empty.textContent = message;
				}
			}
		}

		on(snavSearch, 'input', filterSnav);
		on(qs('[data-bbas-simple-toggle]'), 'change', filterSnav);
		on(snavClear, 'click', function () {
			if (!snavSearch) {
				return;
			}
			snavSearch.value = '';
			filterSnav();
			snavSearch.focus();
		});

		var hash = (window.location.hash || '').replace(/^#/, '');
		var initial = hash && qs('[data-tabpanel="' + hash + '"]') ? hash : snav.getAttribute('data-active');
		activateTab(initial, false);

		var focusKey = qs('[data-bbas-focus]') ? qs('[data-bbas-focus]').value : '';
		if (focusKey) {
			window.setTimeout(function () {
				focusSetting(focusKey);
			}, 80);
		}
	}


	document.addEventListener('keydown', function (event) {
		var tab = event.target.closest('[role="tab"]');
		if (!tab) {
			return;
		}
		var list = tab.closest('[role="tablist"]');
		if (!list) {
			return;
		}
		var tabs = qsa('[role="tab"]', list).filter(function (node) {
			return !node.disabled && node.offsetParent !== null && !node.hasAttribute('data-snav-subitem');
		});
		var index = tabs.indexOf(tab);
		if (index < 0) {
			return;
		}
		var next = null;
		if ('ArrowDown' === event.key || 'ArrowRight' === event.key) {
			next = tabs[(index + 1) % tabs.length];
		} else if ('ArrowUp' === event.key || 'ArrowLeft' === event.key) {
			next = tabs[(index - 1 + tabs.length) % tabs.length];
		} else if ('Home' === event.key) {
			next = tabs[0];
		} else if ('End' === event.key) {
			next = tabs[tabs.length - 1];
		}
		if (next) {
			event.preventDefault();
			next.focus();
			next.click();
		}
	});

	if (settingsForm) {
		var dirty = false;
		var saveButtons = qsa('button[type="submit"]', settingsForm);

		// Only named fields are saved. Sidebar search and the display-mode
		// switch live in the form but are unnamed, so they never mark it dirty.
		function markDirty(event) {
			if (event.target && event.target.name) {
				dirty = true;
			}
		}
		settingsForm.addEventListener('input', markDirty);
		settingsForm.addEventListener('change', markDirty);

		settingsForm.addEventListener('submit', function () {
			saveButtons.forEach(function (button) {
				button.disabled = true;
				button.setAttribute('aria-busy', 'true');
			});
			dirty = false;
		});

		window.addEventListener('beforeunload', function (event) {
			if (!dirty) {
				return;
			}
			event.preventDefault();
			event.returnValue = i18n.discard || 'Discard unsaved changes?';
			return event.returnValue;
		});

		function applyConditions() {
			qsa('[data-condition]', settingsForm).forEach(function (holder) {
				var condition;
				try {
					condition = JSON.parse(holder.getAttribute('data-condition'));
				} catch (error) {
					return;
				}
				var visible = Object.keys(condition).every(function (key) {
					var control = qs('[data-setting="' + key + '"] [data-bbas-toggle]');
					var expected = condition[key];
					if (control) {
						return (expected ? '1' : '0') === control.getAttribute('data-value');
					}
					return true;
				});
				holder.style.display = visible ? '' : 'none';
				if (!visible) {
					qs('input, select, textarea', holder) && qs('input, select, textarea', holder).setAttribute('disabled', 'disabled');
				} else {
					qs('input:disabled, select:disabled, textarea:disabled', holder) && qs('input:disabled, select:disabled, textarea:disabled', holder).removeAttribute('disabled');
				}
			});
		}

		applyConditions();
		document.addEventListener('click', function (event) {
			if (event.target.closest('[data-bbas-toggle]')) {
				window.setTimeout(applyConditions, 20);
			}
		});

		qsa('[data-bbas-reset]').forEach(function (link) {
			on(link, 'click', function (event) {
				if (!dirty) {
					return;
				}
				event.preventDefault();
				window.bbasConfirm(i18n.discard || 'Discard unsaved changes?', function () {
					dirty = false;
					window.location.href = link.href;
				}, { danger: true });
			});
		});
	}

	qsa('.bbas-input--textarea[data-setting]').forEach(function (textarea) {
		var counter = textarea.closest('[data-setting]') && qs('[data-line-count]', textarea.closest('[data-setting]'));
		if (!counter) {
			return;
		}
		function update() {
			var value = textarea.value.trim();
			counter.textContent = value ? value.split(/\r?\n/).length : '0';
		}
		on(textarea, 'input', update);
		update();
	});


	var logModal = qs('#bbas-log-modal');
	var currentLogId = 0;

	function setSeg(value) {
		var input = qs('[data-bbas-status-input]');
		if (input) {
			input.value = value;
		}
		qsa('[data-bbas-seg]').forEach(function (item) {
			item.classList.toggle('is-active', item.getAttribute('data-bbas-seg') === value);
		});
	}

	qsa('[data-bbas-seg]').forEach(function (button) {
		on(button, 'click', function () {
			setSeg(button.getAttribute('data-bbas-seg'));
			var form = button.closest('form');
			if (form) {
				form.submit();
			}
		});
	});

	function selectedChecks() {
		return qsa('[data-bbas-row-check]:checked');
	}

	function updateBulk() {
		var bar = qs('[data-bbas-bulkbar]');
		var count = qs('[data-bbas-selected-count]');
		var number = selectedChecks().length;
		if (bar) {
			bar.hidden = 0 === number;
		}
		if (count) {
			count.textContent = String(number);
		}
		var all = qs('[data-bbas-select-all]');
		var checks = qsa('[data-bbas-row-check]');
		if (all) {
			all.checked = number > 0 && number === checks.length;
			all.indeterminate = number > 0 && number < checks.length;
		}
	}

	on(qs('[data-bbas-select-all]'), 'change', function (event) {
		qsa('[data-bbas-row-check]').forEach(function (check) {
			check.checked = event.target.checked;
		});
		updateBulk();
	});

	document.addEventListener('change', function (event) {
		if (event.target.closest('[data-bbas-row-check]')) {
			updateBulk();
		}
	});

	on(qs('[data-bbas-clear-selection]'), 'click', function () {
		qsa('[data-bbas-row-check]').forEach(function (check) {
			check.checked = false;
		});
		updateBulk();
	});

	var bulkForm = qs('#bbas-bulk-form');
	if (bulkForm) {
		bulkForm.addEventListener('submit', function (event) {
			var checks = selectedChecks();
			if (!checks.length) {
				event.preventDefault();
				window.bbasToast('warning', i18n.select_rows || 'Select at least one row.');
				return;
			}
			var action = qs('[name="bulk_action"]', bulkForm).value;
			var message = 'delete' === action ? (i18n.delete_confirm || 'Delete the selected rows? This cannot be undone.') : (i18n.bulk_confirm || 'Apply this action to the selected rows?');
			event.preventDefault();
			window.bbasConfirm(message, function () {
				bulkForm.submit();
			}, { danger: 'delete' === action });
		});
	}

	function metaRow(label, value) {
		var row = document.createElement('div');
		row.className = 'bbas-kv';
		var left = document.createElement('span');
		left.className = 'bbas-muted';
		left.textContent = label;
		var right = document.createElement('b');
		right.textContent = value;
		row.appendChild(left);
		row.appendChild(right);
		return row;
	}

	function renderLog(log) {
		var body = qs('#bbas-log-modal-body');
		if (!body) {
			return;
		}
		body.textContent = '';

		var status = document.createElement('div');
		status.className = 'bbas-row bbas-g-2 bbas-mb-3';
		var chip = document.createElement('span');
		chip.className = 'bbas-chip ' + (log.is_spam ? 'bbas-chip--red' : 'bbas-chip--green');
		chip.textContent = log.is_spam ? 'Spam' : 'Legitimate';
		status.appendChild(chip);
		if (log.reviewed) {
			var reviewed = document.createElement('span');
			reviewed.className = 'bbas-chip bbas-chip--blue';
			reviewed.textContent = 'Reviewed';
			status.appendChild(reviewed);
		}
		if (log.held) {
			var held = document.createElement('span');
			held.className = 'bbas-chip bbas-chip--amber';
			held.textContent = 'Held';
			status.appendChild(held);
		}
		body.appendChild(status);

		var grid = document.createElement('div');
		grid.className = 'bbas-grid bbas-grid--2';
		var left = document.createElement('div');
		var right = document.createElement('div');
		left.appendChild(metaRow('Date', log.date || ''));
		left.appendChild(metaRow('Form', log.form || ''));
		left.appendChild(metaRow('Method', log.method || ''));
		left.appendChild(metaRow('Score', String(log.score) + '%'));
		right.appendChild(metaRow('Author', log.author || '—'));
		right.appendChild(metaRow('Email', log.email || '—'));
		right.appendChild(metaRow('IP', log.ip || '—'));
		grid.appendChild(left);
		grid.appendChild(right);
		body.appendChild(grid);

		var contentTitle = document.createElement('div');
		contentTitle.className = 'bbas-fw-semibold bbas-fs-sm bbas-mt-4h bbas-mb-2';
		contentTitle.textContent = 'Content';
		body.appendChild(contentTitle);

		var content = document.createElement('pre');
		content.className = 'bbas-pal-empty';
		content.style.textAlign = 'left';
		content.style.whiteSpace = 'pre-wrap';
		content.style.wordBreak = 'break-word';
		content.textContent = log.content_stored ? (log.content || '—') : 'Content was not stored because Log content is off.';
		body.appendChild(content);

		if (log.reasons && log.reasons.length) {
			var reasonsTitle = document.createElement('div');
			reasonsTitle.className = 'bbas-fw-semibold bbas-fs-sm bbas-mt-3 bbas-mb-2';
			reasonsTitle.textContent = 'Reasons';
			body.appendChild(reasonsTitle);
			var chips = document.createElement('div');
			chips.className = 'bbas-row bbas-g-2 bbas-row--wrap';
			log.reasons.forEach(function (reason) {
				var reasonChip = document.createElement('span');
				reasonChip.className = 'bbas-chip bbas-chip--amber';
				reasonChip.textContent = String(reason);
				chips.appendChild(reasonChip);
			});
			body.appendChild(chips);
		}

		if (log.ai_response) {
			var details = document.createElement('details');
			details.className = 'bbas-mt-3';
			var summary = document.createElement('summary');
			summary.className = 'bbas-fw-semibold bbas-fs-sm';
			summary.textContent = 'AI response';
			details.appendChild(summary);
			var pre = document.createElement('pre');
			pre.className = 'bbas-pal-empty';
			pre.style.textAlign = 'left';
			pre.style.whiteSpace = 'pre-wrap';
			pre.style.wordBreak = 'break-word';
			try {
				pre.textContent = JSON.stringify(JSON.parse(log.ai_response), null, 2);
			} catch (error) {
				pre.textContent = String(log.ai_response);
			}
			details.appendChild(pre);
			body.appendChild(details);
		}

		if (log.user_agent) {
			var uaTitle = document.createElement('div');
			uaTitle.className = 'bbas-fw-semibold bbas-fs-sm bbas-mt-3 bbas-mb-2';
			uaTitle.textContent = 'User agent';
			body.appendChild(uaTitle);
			var ua = document.createElement('code');
			ua.className = 'bbas-mono bbas-fs-2xs';
			ua.style.display = 'block';
			ua.style.wordBreak = 'break-word';
			ua.textContent = log.user_agent;
			body.appendChild(ua);
		}
	}

	function openLog(id, trigger) {
		currentLogId = Number(id) || 0;
		var body = qs('#bbas-log-modal-body');
		if (body) {
			body.textContent = 'Loading…';
		}
		var title = qs('#bbas-log-modal-title');
		if (title) {
			title.textContent = 'Log #' + currentLogId;
		}
		openModal(logModal);
		post('bbas_get_log', { id: currentLogId }).then(function (response) {
			if (!response || !response.success) {
				if (body) {
					body.textContent = (response && response.data && response.data.message) || i18n.error || 'Request failed.';
				}
				return;
			}
			renderLog(response.data);
		}).catch(function () {
			if (body) {
				body.textContent = i18n.error || 'Request failed.';
			}
		});
	}

	document.addEventListener('click', function (event) {
		var details = event.target.closest('[data-bbas-details]');
		if (details) {
			event.preventDefault();
			event.stopPropagation();
			openLog(details.getAttribute('data-bbas-details'), details);
			return;
		}

		var row = event.target.closest('[data-bbas-log-row]');
		if (row && !event.target.closest('input, button, a, select, textarea')) {
			openLog(row.getAttribute('data-bbas-log-row'), row);
		}
	});

	function reviewLog(id, verdict, onDone) {
		var message = 'legit' === verdict ? (i18n.not_spam || 'Mark as legitimate and add the author email and IP to the allowlist?') : null;

		function run() {
			post('bbas_review_log', { id: id, verdict: verdict }).then(function (response) {
				if (!response || !response.success) {
					window.bbasToast('error', (response && response.data && response.data.message) || i18n.error || 'Request failed.');
					return;
				}
				window.bbasToast('success', 'legit' === verdict ? 'Marked as legitimate and added to the allowlist.' : 'Marked as spam.');
				if (onDone) {
					onDone();
				} else {
					window.setTimeout(function () {
						window.location.reload();
					}, 400);
				}
			}).catch(function () {
				window.bbasToast('error', i18n.error || 'Request failed.');
			});
		}

		if (message) {
			window.bbasConfirm(message, run);
		} else {
			run();
		}
	}

	document.addEventListener('click', function (event) {
		var review = event.target.closest('[data-bbas-review]');
		if (review) {
			event.preventDefault();
			event.stopPropagation();
			reviewLog(review.getAttribute('data-bbas-review'), review.getAttribute('data-verdict'));
			return;
		}
		var modalReview = event.target.closest('[data-bbas-modal-review]');
		if (modalReview && currentLogId) {
			var verdict = modalReview.getAttribute('data-bbas-modal-review');
			reviewLog(currentLogId, verdict, function () {
				closeModal(logModal);
				window.setTimeout(function () {
					window.location.reload();
				}, 300);
			});
		}
	});

	on(qs('[data-bbas-open-clear]'), 'click', function () {
		openModal(qs('#bbas-clear-modal'));
	});

	on(qs('[data-bbas-clear-submit]'), 'click', function () {
		var modeInput = qs('[name="bbas_clear_mode"]:checked');
		var daysInput = qs('[data-bbas-clear-days]');
		var mode = modeInput ? modeInput.value : 'older';
		var days = daysInput ? Number(daysInput.value) : 90;
		window.bbasConfirm(i18n.clear_confirm || 'Delete logs? This cannot be undone.', function () {
			post('bbas_clear_logs', { mode: mode, days: days }).then(function (response) {
				if (!response || !response.success) {
					window.bbasToast('error', (response && response.data && response.data.message) || i18n.error || 'Request failed.');
					return;
				}
				closeModal(qs('#bbas-clear-modal'));
				window.bbasToast('success', (response.data && response.data.message) || 'Logs deleted.');
				window.setTimeout(function () {
					window.location.reload();
				}, 500);
			}).catch(function () {
				window.bbasToast('error', i18n.error || 'Request failed.');
			});
		}, { danger: true });
	});


	document.addEventListener('click', function (event) {
		var retrain = event.target.closest('[data-bbas-retrain]');
		if (retrain) {
			event.preventDefault();
			retrain.disabled = true;
			retrain.setAttribute('aria-busy', 'true');
			post('bbas_retrain_classifier', {}).then(function (response) {
				retrain.disabled = false;
				retrain.removeAttribute('aria-busy');
				if (!response || !response.success) {
					window.bbasToast('error', (response && response.data && response.data.message) || i18n.error || 'Request failed.');
					return;
				}
				window.bbasToast(response.data.ready ? 'success' : 'warning', response.data.message || '');
				if (response.data.ready) {
					window.setTimeout(function () {
						window.location.reload();
					}, 600);
				}
			}).catch(function () {
				retrain.disabled = false;
				retrain.removeAttribute('aria-busy');
				window.bbasToast('error', i18n.error || 'Request failed.');
			});
			return;
		}

		var cache = event.target.closest('[data-bbas-clear-cache]');
		if (cache) {
			event.preventDefault();
			post('bbas_clear_cache', {}).then(function (response) {
				if (!response || !response.success) {
					window.bbasToast('error', i18n.error || 'Request failed.');
					return;
				}
				window.bbasToast('success', (response.data && response.data.message) || 'Caches cleared.');
			}).catch(function () {
				window.bbasToast('error', i18n.error || 'Request failed.');
			});
			return;
		}

		var ai = event.target.closest('[data-bbas-ai-check]');
		if (ai) {
			event.preventDefault();
			ai.disabled = true;
			post('bbas_ai_health', {}).then(function (response) {
				ai.disabled = false;
				if (!response || !response.success) {
					window.bbasToast('error', i18n.error || 'Request failed.');
					return;
				}
				var status = response.data.status || 'unknown';
				window.bbasToast('connected' === status ? 'success' : 'warning', response.data.message || status);
				var holder = qs('[data-bbas-ai-status]');
				if (holder) {
					holder.textContent = '';
					var chip = document.createElement('span');
					chip.className = 'bbas-chip ' + ('connected' === status ? 'bbas-chip--green' : ('unreachable' === status ? 'bbas-chip--red' : 'bbas-chip--blue'));
					chip.textContent = status;
					holder.appendChild(chip);
				}
			}).catch(function () {
				ai.disabled = false;
				window.bbasToast('error', i18n.error || 'Request failed.');
			});
		}
	});

	on(qs('[data-bbas-copy-report]'), 'click', function () {
		var rows = qsa('.bbas-tabpanel[data-tabpanel="diagnostics"] .bbas-kv');
		var lines = ['Antispam by BotBlocker diagnostics'];
		rows.forEach(function (row) {
			lines.push(row.textContent.replace(/\s+/g, ' ').trim());
		});
		if (navigator.clipboard) {
			navigator.clipboard.writeText(lines.join('\n')).then(function () {
				window.bbasToast('success', i18n.copied_report || 'Diagnostics report copied.');
			});
		}
	});

	qsa('[data-bbas-tools-tab]').forEach(function (button) {
		on(button, 'click', function () {
			var id = button.getAttribute('data-snav-tab');
			qsa('.bbas-snav-item', qs('#bbas-tools-snav')).forEach(function (item) {
				var active = item === button;
				item.classList.toggle('is-active', active);
				item.setAttribute('aria-selected', active ? 'true' : 'false');
			});
			qsa('[data-tabpanel]').forEach(function (panel) {
				if (panel.getAttribute('data-tabpanel') === id) {
					panel.removeAttribute('hidden');
				} else {
					panel.setAttribute('hidden', '');
				}
			});
			if (window.history && window.history.replaceState) {
				window.history.replaceState(null, '', '#' + id);
			}
		});
	});

	document.addEventListener('click', function (event) {
		var link = event.target.closest('[data-bbas-confirm]');
		if (link) {
			event.preventDefault();
			var message = link.getAttribute('data-bbas-confirm');
			window.bbasConfirm(message, function () {
				window.location.href = link.href;
			}, { danger: true });
		}
	});

	qsa('[data-bbas-confirm-form]').forEach(function (form) {
		form.addEventListener('submit', function (event) {
			if (form.getAttribute('data-bbas-confirmed')) {
				form.removeAttribute('data-bbas-confirmed');
				return;
			}
			event.preventDefault();
			var message = form.getAttribute('data-bbas-confirm-form');
			window.bbasConfirm(message, function () {
				form.setAttribute('data-bbas-confirmed', '1');
				form.submit();
			}, { danger: true });
		});
	});

	document.addEventListener('click', function (event) {
		var copy = event.target.closest('[data-bbas-copy]');
		if (!copy) {
			return;
		}
		event.preventDefault();
		var text = copy.getAttribute('data-bbas-copy');
		if (navigator.clipboard && text) {
			navigator.clipboard.writeText(text).then(function () {
				window.bbasToast('success', i18n.copied || 'Copied to clipboard.');
			});
		}
	});


})();
