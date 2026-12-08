(function () {
	'use strict';

	var data = window.bbasData || {};

	function qs(selector, scope) {
		return (scope || document).querySelector(selector);
	}

	function qsa(selector, scope) {
		return Array.prototype.slice.call((scope || document).querySelectorAll(selector));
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
	var charts = {};
	var rangeBusy = false;

	function cssToken(value) {
		var name = String(value || '');
		var match = name.match(/^var\((--[^)]+)\)$/);
		for (var depth = 0; match && depth < 4; depth++) {
			var resolved = window.getComputedStyle(document.documentElement).getPropertyValue(match[1]).trim();
			if (!resolved) {
				break;
			}
			name = resolved;
			match = name.match(/^var\((--[^)]+)\)$/);
		}
		return name || value;
	}

	function chartPalette() {
		return (data.chartPalette || []).map(cssToken);
	}

	function rgba(hex, alpha) {
		var m = (hex || '').match(/^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i);
		if (!m) {
			return hex;
		}
		return 'rgba(' + parseInt(m[1], 16) + ',' + parseInt(m[2], 16) + ',' + parseInt(m[3], 16) + ',' + alpha + ')';
	}

	function buildChart(canvas, parsed) {
		if (!canvas || !parsed || !parsed.labels || 'function' !== typeof window.Chart) {
			return;
		}

		var palette = chartPalette();
		var isDonut = 'doughnut' === parsed.type;
		var datasets = (parsed.datasets || []).map(function (set, index) {
			var color = cssToken(set.color) || palette[index % palette.length];
			return {
				label: set.label || '',
				data: set.data || [],
				backgroundColor: isDonut ? palette : rgba(color, 0.14),
				borderColor: isDonut ? cssToken('var(--bbas-s1)') : color,
				borderWidth: 2,
				borderRadius: isDonut ? 0 : 3,
				fill: false,
				tension: 0.35,
				pointRadius: 2,
				pointBackgroundColor: color
			};
		});
		var extra = parsed.options || {};
		var horizontal = 'y' === extra.indexAxis;

		if (charts[canvas.id]) {
			charts[canvas.id].destroy();
		}

		canvas.setAttribute('data-bbas-chart', JSON.stringify(parsed));

		charts[canvas.id] = new window.Chart(canvas.getContext('2d'), {
			type: parsed.type || 'line',
			data: { labels: parsed.labels, datasets: datasets },
			options: {
				indexAxis: extra.indexAxis || 'x',
				responsive: true,
				maintainAspectRatio: false,
				animation: { duration: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 300 },
				plugins: {
					legend: {
						display: isDonut || datasets.length > 1,
						position: 'bottom',
						labels: { boxWidth: 12, font: { size: 11 }, usePointStyle: true }
					}
				},
				scales: isDonut ? {} : {
					x: horizontal
						? { beginAtZero: true, grid: { color: 'rgba(0,0,0,.06)' }, ticks: { font: { size: 10 }, precision: 0 } }
						: { grid: { display: false }, ticks: { font: { size: 10 }, maxTicksLimit: 10 } },
					y: horizontal
						? { grid: { display: false }, ticks: { font: { size: 10 } } }
						: { beginAtZero: true, grid: { color: 'rgba(0,0,0,.06)' }, ticks: { font: { size: 10 }, precision: 0 } }
				}
			}
		});
	}

	function initCharts() {
		if ('function' !== typeof window.Chart) {
			return false;
		}

		qsa('canvas[data-bbas-chart]').forEach(function (canvas) {
			var parsed;
			try {
				parsed = JSON.parse(canvas.getAttribute('data-bbas-chart') || '{}');
			} catch (error) {
				return;
			}
			buildChart(canvas, parsed);
		});

		return true;
	}

	function formatNumber(value) {
		var number = Number(value) || 0;
		try {
			return number.toLocaleString(document.documentElement.lang || undefined);
		} catch (error) {
			return String(number);
		}
	}

	function setNodeText(selector, value) {
		qsa(selector).forEach(function (node) {
			node.textContent = value;
		});
	}

	function toggleChartState(kind, id, visible) {
		qsa('[data-bbas-chart-' + kind + '="' + id + '"]').forEach(function (node) {
			node.hidden = !visible;
		});
		var box = qs('[data-bbas-chart-box="' + id + '"]');
		if (box) {
			box.hidden = kind === 'empty' && visible;
		}
	}

	function writeSrTable(id, headers, rows) {
		var table = qs('[data-bbas-chart-sr="' + id + '"]');
		if (!table) {
			return;
		}
		var head = table.querySelector('thead tr');
		if (head) {
			head.textContent = '';
			headers.forEach(function (label) {
				var th = document.createElement('th');
				th.scope = 'col';
				th.textContent = label;
				head.appendChild(th);
			});
		}
		var body = table.querySelector('tbody');
		if (!body) {
			return;
		}
		body.textContent = '';
		rows.forEach(function (cells) {
			var tr = document.createElement('tr');
			cells.forEach(function (value, index) {
				var cell = document.createElement(index === 0 ? 'th' : 'td');
				if (index === 0) {
					cell.scope = 'row';
				}
				cell.textContent = String(value);
				tr.appendChild(cell);
			});
			body.appendChild(tr);
		});
	}

	function renderRange(payload) {
		var empty = !!payload.empty;
		var methods = payload.methods || [];
		var forms = payload.forms || [];
		var scores = payload.scores || [];

		setNodeText('[data-bbas-kpi="total"]', formatNumber(payload.kpi.total));
		setNodeText('[data-bbas-kpi="spam"]', formatNumber(payload.kpi.spam));
		setNodeText('[data-bbas-kpi="legit"]', formatNumber(payload.kpi.legit));
		setNodeText('[data-bbas-kpi-sub="total"]', payload.kpi.total_sub);
		setNodeText('[data-bbas-kpi-sub="rate"]', payload.kpi.rate_sub);
		setNodeText('[data-bbas-kpi-sub="legit"]', payload.kpi.legit_sub);
		qsa('[data-bbas-chart-sub="activity"]').forEach(function (node) {
			node.textContent = payload.kpi.activity_sub;
		});

		buildChart(qs('#bbas-chart-activity'), {
			type: 'line',
			labels: payload.labels,
			datasets: [
				{ label: data.i18n.spam || 'Spam', data: payload.series.spam, color: 'var(--bbas-red)' },
				{ label: data.i18n.legitimate || 'Legitimate', data: payload.series.legit, color: 'var(--bbas-green)' }
			]
		});
		buildChart(qs('#bbas-chart-methods'), {
			type: 'doughnut',
			labels: methods.map(function (item) { return item.label; }),
			datasets: [{ label: data.i18n.spam_events || 'Spam events', data: methods.map(function (item) { return item.value; }) }]
		});
		buildChart(qs('#bbas-chart-forms'), {
			type: 'bar',
			options: { indexAxis: 'y' },
			labels: forms.map(function (item) { return item.label; }),
			datasets: [
				{ label: data.i18n.total || 'Total', data: forms.map(function (item) { return item.count; }), color: 'var(--bbas-blue)' },
				{ label: data.i18n.spam || 'Spam', data: forms.map(function (item) { return item.spam; }), color: 'var(--bbas-red)' }
			]
		});
		buildChart(qs('#bbas-chart-scores'), {
			type: 'bar',
			labels: scores.map(function (item) { return item.bucket; }),
			datasets: [{ label: data.i18n.spam_events || 'Spam events', data: scores.map(function (item) { return item.count; }), color: 'var(--bbas-violet)' }]
		});

		toggleChartState('empty', 'activity', empty);
		toggleChartState('empty', 'methods', empty || !methods.length);
		toggleChartState('empty', 'forms', !forms.length);
		toggleChartState('empty', 'scores', empty || !scores.length);
		['activity', 'methods', 'forms', 'scores'].forEach(function (id) {
			toggleChartState('note', id, !!payload.one_day);
			toggleChartState('error', id, false);
		});

		writeSrTable('activity', [data.i18n.day || 'Day', data.i18n.spam || 'Spam', data.i18n.legitimate || 'Legitimate'], payload.sr.activity.map(function (row) {
			return [row.date, formatNumber(row.spam), formatNumber(row.legit)];
		}));
		writeSrTable('methods', [data.i18n.method || 'Method', data.i18n.events || 'Events'], payload.sr.methods.map(function (row) {
			return [row.label, formatNumber(row.value)];
		}));
		writeSrTable('forms', [data.i18n.form || 'Form', data.i18n.total || 'Total', data.i18n.spam || 'Spam'], forms.map(function (row) {
			return [row.label, formatNumber(row.count), formatNumber(row.spam)];
		}));
		writeSrTable('scores', [data.i18n.score_bucket || 'Score bucket', data.i18n.spam_events || 'Spam events'], payload.sr.scores.map(function (row) {
			return [row.bucket, formatNumber(row.count)];
		}));

		qsa('[data-bbas-range]').forEach(function (button) {
			var active = button.getAttribute('data-bbas-range') === payload.range;
			button.classList.toggle('is-active', active);
			button.setAttribute('aria-pressed', active ? 'true' : 'false');
		});
	}

	function requestRange(range, silent) {
		if (rangeBusy || !data.ajaxUrl) {
			return;
		}
		rangeBusy = true;
		['activity', 'methods', 'forms', 'scores'].forEach(function (id) {
			toggleChartState('error', id, false);
			toggleChartState('loading', id, !silent);
		});

		post('bbas_dashboard_charts', { range: range }).then(function (response) {
			if (!response || !response.success || !response.data) {
				throw new Error('bad response');
			}
			renderRange(response.data);
			var url = new URL(window.location.href);
			url.searchParams.set('range', response.data.range);
			window.history.replaceState({}, '', url.toString());
		}).catch(function () {
			['activity', 'methods', 'forms', 'scores'].forEach(function (id) {
				toggleChartState('error', id, true);
			});
		}).then(function () {
			['activity', 'methods', 'forms', 'scores'].forEach(function (id) {
				toggleChartState('loading', id, false);
			});
			rangeBusy = false;
		});
	}

	if (!initCharts()) {
		window.addEventListener('load', initCharts);
	}

	if (data.page === 'dashboard') {
		document.addEventListener('click', function (event) {
			var button = event.target.closest('[data-bbas-range]');
			if (button) {
				event.preventDefault();
				var range = button.getAttribute('data-bbas-range');
				if (button.getAttribute('aria-pressed') !== 'true') {
					requestRange(range, false);
				}
				return;
			}

			var retry = event.target.closest('[data-bbas-chart-retry]');
			if (retry) {
				event.preventDefault();
				var active = qs('[data-bbas-range][aria-pressed="true"]');
				requestRange(active ? active.getAttribute('data-bbas-range') : '30d', false);
			}
		});
	}
})();

