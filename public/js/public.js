/**
 * BotBlocker AntiSpam — Public JavaScript
 * Signed token acquisition, honeypot injection, local proof-of-work and timing.
 * by GLOBUS.studio
 */
(function () {
	'use strict';

	var BB = window.BotBlockerPublic || {};
	var requested = new WeakMap();
	var solving = new WeakMap();

	function field(form, name) {
		return form.querySelector('[name="' + name + '"]');
	}

	function ensureField(form, name, className) {
		var existing = field(form, name);
		if (existing) {
			return existing;
		}
		var input = document.createElement('input');
		input.type = 'hidden';
		input.name = name;
		if (className) {
			input.className = className;
		}
		form.appendChild(input);
		return input;
	}

	function inferFormType(form) {
		var explicit = field(form, 'bb_form_type');
		if (explicit && explicit.value) {
			return explicit.value;
		}
		if (form.id === 'commentform' || field(form, 'comment')) {
			return 'comment';
		}
		if (form.classList.contains('wpcf7-form')) {
			return 'cf7';
		}
		if (form.classList.contains('wpforms-form')) {
			return 'wpforms';
		}
		if (form.classList.contains('elementor-form')) {
			return 'elementor';
		}
		if (form.closest && form.closest('.gform_wrapper')) {
			return 'gravity';
		}
		if (form.classList.contains('frm-fluent-form')) {
			return 'fluent';
		}
		if (form.closest && form.closest('.nf-form-cont')) {
			return 'ninja';
		}
		if (form.closest && form.closest('.forminator-ui')) {
			return 'forminator';
		}
		if (form.closest && form.closest('.buddypress')) {
			return 'buddypress';
		}
		if (form.classList.contains('tnp-form') || form.closest('.tnp-subscription')) {
			return 'newsletter';
		}
		if (form.id === 'new-post' || form.id === 'new-reply' || (form.querySelector && form.querySelector('.bbp-form'))) {
			return 'bbpress';
		}
		return 'external';
	}

	function isProtectedForm(form) {
		if (form.querySelector('[name="bb_js_token"], [name="bb_form_token"], .bb-js-token')) {
			return true;
		}
		if (form.id === 'commentform' || form.querySelector('[name="comment"]')) {
			return true;
		}
		if (form.id === 'new-post' || form.id === 'new-reply' || (form.querySelector && form.querySelector('.bbp-form'))) {
			return true;
		}
		if (form.closest && form.closest('.buddypress #signup-form, .wpcf7-form, .wpforms-form, .elementor-form, .gform_wrapper, .frm-fluent-form, .forminator-ui, .nf-form-cont, .tnp-subscription')) {
			return true;
		}
		return !!form.closest('.wpcf7-form, .wpforms-form, .elementor-form, .gform_wrapper, .frm-fluent-form, .forminator-ui, .nf-form-cont, .tnp-form');
	}

	function setStartTime(form) {
		var start = ensureField(form, 'bb_start_time', 'bb-start-time');
		if (!start.value) {
			start.value = String(Math.floor(Date.now() / 1000));
		}
	}

	function injectHoneypot(form) {
		if (!BB.honeypot || field(form, BB.honeypot)) {
			return;
		}
		var input = document.createElement('input');
		input.type = 'text';
		input.name = BB.honeypot;
		input.value = '';
		input.setAttribute('tabindex', '-1');
		input.setAttribute('autocomplete', 'off');
		input.setAttribute('autocapitalize', 'off');
		input.setAttribute('spellcheck', 'false');
		input.setAttribute('aria-hidden', 'true');
		input.setAttribute('data-lpignore', 'true');
		input.setAttribute('data-1p-ignore', 'true');
		input.style.position = 'absolute';
		input.style.left = '-9999px';
		input.style.top = '0';
		input.style.width = '1px';
		input.style.height = '1px';
		input.style.opacity = '0';
		input.style.pointerEvents = 'none';
		input.className = 'bb-form-extra';
		form.appendChild(input);
	}

	function sha256Hex(text) {
		if (!window.crypto || !window.crypto.subtle || !window.TextEncoder) {
			return Promise.resolve('');
		}
		var data = new TextEncoder().encode(text);
		return window.crypto.subtle.digest('SHA-256', data).then(function (buffer) {
			return Array.prototype.map.call(new Uint8Array(buffer), function (byte) {
				return ('0' + byte.toString(16)).slice(-2);
			}).join('');
		});
	}

	/* Proof of work runs in a Worker so typing and submit stay responsive. */
	var workerSource = [
		'self.onmessage = function (event) {',
		'  var data = event.data || {};',
		'  var challenge = String(data.challenge || "");',
		'  var prefix = String(data.prefix || "");',
		'  var nonce = 0;',
		'  var max = 2500000;',
		'  var encoder = new TextEncoder();',
		'  function step() {',
		'    if (nonce > max) { self.postMessage({ solution: "" }); return; }',
		'    crypto.subtle.digest("SHA-256", encoder.encode(challenge + ":" + nonce)).then(function (buffer) {',
		'      var hex = Array.prototype.map.call(new Uint8Array(buffer), function (b) {',
		'        return ("0" + b.toString(16)).slice(-2);',
		'      }).join("");',
		'      if (hex.indexOf(prefix) === 0) { self.postMessage({ solution: String(nonce) }); return; }',
		'      nonce++;',
		'      step();',
		'    }).catch(function () { self.postMessage({ solution: "" }); });',
		'  }',
		'  step();',
		'};'
	].join('\n');

	function solveInWorker(challenge, difficulty) {
		var prefix = new Array(Math.max(1, parseInt(difficulty, 10) || 3) + 1).join('0');
		if (!window.Worker || !window.Blob || !window.URL || !window.crypto || !window.crypto.subtle) {
			return Promise.resolve('');
		}
		return new Promise(function (resolve) {
			var url = URL.createObjectURL(new Blob([workerSource], { type: 'text/javascript' }));
			var worker;
			var timer;
			try {
				worker = new Worker(url);
			} catch (e) {
				URL.revokeObjectURL(url);
				resolve('');
				return;
			}
			function finish(value) {
				if (timer) {
					clearTimeout(timer);
				}
				worker.terminate();
				URL.revokeObjectURL(url);
				resolve(value);
			}
			timer = setTimeout(function () { finish(''); }, 20000);
			worker.onmessage = function (event) {
				finish(event && event.data ? String(event.data.solution || '') : '');
			};
			worker.onerror = function () { finish(''); };
			worker.postMessage({ challenge: challenge, prefix: prefix });
		});
	}

	function solveOnMainThread(challenge, difficulty) {
		var prefix = new Array(Math.max(1, parseInt(difficulty, 10) || 3) + 1).join('0');
		var attempts = 0;
		var maxAttempts = 250000;

		function attempt() {
			if (attempts > maxAttempts) {
				return Promise.resolve('');
			}
			var nonce = String(attempts++);
			return sha256Hex(challenge + ':' + nonce).then(function (hash) {
				if (hash && hash.indexOf(prefix) === 0) {
					return nonce;
				}
				return attempt();
			});
		}

		return attempt();
	}

	function solveChallenge(form, challenge, difficulty) {
		if (!challenge) {
			return Promise.resolve('');
		}
		if (solving.has(form)) {
			return solving.get(form);
		}
		var promise = solveInWorker(challenge, difficulty).then(function (solution) {
			return solution ? solution : solveOnMainThread(challenge, difficulty);
		}).then(function (solution) {
			solving.delete(form);
			var solutionField = ensureField(form, 'bb_challenge_solution', 'bb-challenge-solution');
			if (solution) {
				solutionField.value = solution;
			}
			return solution;
		});
		solving.set(form, promise);
		return promise;
	}

	function applyTokenData(form, data) {
		if (!data) {
			return;
		}

		var formTokenField = ensureField(form, 'bb_form_token');
		if (data.form_token) {
			formTokenField.value = data.form_token;
		}

		var jsToken = ensureField(form, 'bb_js_token', 'bb-js-token');
		if (data.token) {
			jsToken.value = data.token;
		}

		var challengeField = ensureField(form, 'bb_challenge', 'bb-challenge');
		var solutionField = ensureField(form, 'bb_challenge_solution', 'bb-challenge-solution');

		if (data.challenge) {
			challengeField.value = data.challenge;
			solutionField.value = '';
			solveChallenge(form, data.challenge, data.difficulty);
		}
	}

	function requestToken(form) {
		if (!BB.ajaxUrl) {
			return;
		}

		var now = Date.now();
		var last = requested.get(form) || 0;
		if (now - last < 2000) {
			return;
		}
		requested.set(form, now);

		var formType = inferFormType(form);
		ensureField(form, 'bb_form_type').value = formType;

		var xhr = new XMLHttpRequest();
		xhr.open('POST', BB.ajaxUrl, true);
		xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
		xhr.onload = function () {
			if (xhr.status !== 200) {
				return;
			}
			try {
				var response = JSON.parse(xhr.responseText);
				if (response && response.success && response.data) {
					applyTokenData(form, response.data);
				}
			} catch (e) {
				// No token is better than a forged one.
			}
		};
		xhr.send('action=botblocker_generate_token&form=' + encodeURIComponent(formType));
	}

	function prepareForm(form) {
		setStartTime(form);
		injectHoneypot(form);
		requestToken(form);

		if (form.dataset.bbBound === '1') {
			return;
		}
		form.dataset.bbBound = '1';

		// Refresh once before the request leaves: tokens and start times from a
		// bfcache restore or a long-idle tab stay usable.
		form.addEventListener('submit', function (event) {
			setStartTime(form);
			var challenge = field(form, 'bb_challenge');
			var solution = field(form, 'bb_challenge_solution');

			if (challenge && challenge.value && solution && !solution.value && form.dataset.bbChallengeWait !== '1') {
				// Wait for the worker, then submit once. A guard flag prevents
				// an infinite requestSubmit loop when the solver gives up.
				event.preventDefault();
				form.dataset.bbChallengeWait = '1';
				var current = solving.get(form);
				var wait = current || solveChallenge(form, challenge.value, BB.challengeDifficulty);
				wait.then(function () {
					setTimeout(function () { delete form.dataset.bbChallengeWait; }, 2000);
					if (typeof form.requestSubmit === 'function') {
						form.requestSubmit();
					} else if (form.submit) {
						form.submit();
					}
				});
			}
		}, true);

		// A rejected submission leaves the page (or the token) stale; ask for a
		// fresh bundle so a retry is not blocked as invalid_challenge.
		form.addEventListener('submit', function () {
			setTimeout(function () { requestToken(form); }, 1200);
		});
	}

	function processForms(root) {
		var scope = root && root.querySelectorAll ? root : document;
		var forms = [];

		if (scope.tagName === 'FORM') {
			forms.push(scope);
		}

		Array.prototype.forEach.call(scope.querySelectorAll('form'), function (form) {
			forms.push(form);
		});

		forms.forEach(function (form) {
			if (!isProtectedForm(form)) {
				return;
			}
			prepareForm(form);
		});
	}

	function observeForms() {
		if (!window.MutationObserver) {
			return;
		}

		var observer = new MutationObserver(function (mutations) {
			mutations.forEach(function (mutation) {
				mutation.addedNodes.forEach(function (node) {
					if (node.nodeType === 1) {
						processForms(node);
					}
				});
			});
		});

		observer.observe(document.body, { childList: true, subtree: true });
	}

	/*
	 * WooCommerce block checkout. It posts JSON through wp.apiFetch, so form
	 * fields never reach the server. The server flags the checkout page; here
	 * a token bundle is kept in memory and sent as one header on same-origin
	 * API requests. Only the order placement hook reads it.
	 */
	var checkout = { fields: null, ready: null, loading: false };

	function loadCheckoutFields() {
		if (checkout.loading || !BB.ajaxUrl) {
			return;
		}
		checkout.loading = true;
		checkout.ready = new Promise(function (resolve) {
			var xhr = new XMLHttpRequest();
			xhr.open('POST', BB.ajaxUrl, true);
			xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
			xhr.onloadend = function () {
				var data = null;
				try {
					var response = JSON.parse(xhr.responseText);
					data = response && response.success ? response.data : null;
				} catch (e) {
					data = null;
				}
				if (!data) {
					checkout.loading = false;
					resolve();
					return;
				}
				var fields = {
					bb_form_type: 'woocommerce',
					bb_form_token: data.form_token || '',
					bb_js_token: data.token || ''
				};
				if (!data.challenge) {
					checkout.fields = fields;
					checkout.loading = false;
					resolve();
					return;
				}
				fields.bb_challenge = data.challenge;
				solveInWorker(data.challenge, data.difficulty).then(function (solution) {
					return solution ? solution : solveOnMainThread(data.challenge, data.difficulty);
				}).then(function (solution) {
					fields.bb_challenge_solution = solution || '';
					checkout.fields = fields;
					checkout.loading = false;
					resolve();
				});
			};
			xhr.send('action=botblocker_generate_token&form=woocommerce');
		});
	}

	function isSameOrigin(options) {
		if (options.path) {
			return true;
		}
		try {
			return new URL(String(options.url || ''), window.location.href).origin === window.location.origin;
		} catch (e) {
			return false;
		}
	}

	function withCheckoutHeader(options) {
		var copy = {};
		var headers = {};
		Object.keys(options).forEach(function (key) {
			copy[key] = options[key];
		});
		Object.keys(options.headers || {}).forEach(function (key) {
			headers[key] = options.headers[key];
		});
		headers['X-BotBlocker-Fields'] = JSON.stringify(checkout.fields || {});
		copy.headers = headers;
		return copy;
	}

	function registerCheckoutMiddleware() {
		var apiFetch = window.wp && window.wp.apiFetch;
		if (!BB.wooCheckout || !apiFetch || typeof apiFetch.use !== 'function') {
			return;
		}
		loadCheckoutFields();
		apiFetch.use(function (options, next) {
			var method = String(options.method || 'GET').toUpperCase();
			// Reads never place an order; send them without waiting.
			if (method === 'GET' || !isSameOrigin(options)) {
				return next(options);
			}
			return (checkout.ready || Promise.resolve()).then(function () {
				var result = next(withCheckoutHeader(options));
				// A rejected order may have spent the challenge; fetch a fresh bundle.
				if (result && typeof result.catch === 'function') {
					result.catch(function () {
						checkout.ready = null;
						loadCheckoutFields();
					});
				}
				return result;
			});
		});
	}

	function init() {
		processForms(document);
		observeForms();
		registerCheckoutMiddleware();
	}

	// Restored pages keep stale tokens; refresh them.
	window.addEventListener('pageshow', function (event) {
		if (event.persisted) {
			processForms(document);
		}
	});

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
