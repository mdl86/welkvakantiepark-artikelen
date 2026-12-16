/* Welk vakantiepark: keuzehulp, filters en mijn lijstje. Geen externe bronnen, geen cookies. */
(function () {
	'use strict';

	var $ = function (s, b) { return (b || document).querySelector(s); };
	var $$ = function (s, b) { return Array.prototype.slice.call((b || document).querySelectorAll(s)); };

	/* ---------- Mijn lijstje (alleen in deze browser) ---------- */
	var SLEUTEL = 'wkp-lijstje';
	function lees() {
		try { var l = JSON.parse(localStorage.getItem(SLEUTEL) || '[]'); return Array.isArray(l) ? l.slice(0, 12) : []; } catch (e) { return []; }
	}
	function schrijf(l) {
		try { localStorage.setItem(SLEUTEL, JSON.stringify(l.slice(0, 12))); } catch (e) { /* privévenster: dan niet bewaren */ }
		toonLijstje();
	}
	function toonLijstje() {
		var l = lees();
		$$('[data-lijstje-aantal]').forEach(function (e) { e.textContent = l.length; });
		$$('[data-bewaar]').forEach(function (k) {
			var aan = l.indexOf(k.getAttribute('data-bewaar')) > -1;
			k.setAttribute('aria-pressed', aan ? 'true' : 'false');
			var t = $('[data-bewaar-tekst]', k);
			if (t) { t.textContent = aan ? 'Bewaard' : 'Bewaar'; }
		});
		$$('a.wkp-lijstje').forEach(function (a) {
			if (l.length) { a.href = a.href.split('?')[0] + '?parken=' + encodeURIComponent(l.join(',')); }
		});
	}
	document.addEventListener('click', function (e) {
		var k = e.target.closest('[data-bewaar]');
		if (k) {
			var s = k.getAttribute('data-bewaar'), l = lees(), i = l.indexOf(s);
			if (i > -1) { l.splice(i, 1); } else { l.push(s); }
			schrijf(l);
			return;
		}
		var v = e.target.closest('[data-vergelijk]');
		if (v) {
			var lv = lees(), sv = v.getAttribute('data-vergelijk');
			if (lv.indexOf(sv) < 0) { lv.push(sv); schrijf(lv); }
			v.href = v.href.split('?')[0] + '?parken=' + encodeURIComponent(lees().join(','));
			return;
		}
		var w = e.target.closest('[data-weg]');
		if (w) {
			var lw = lees().filter(function (x) { return x !== w.getAttribute('data-weg'); });
			schrijf(lw);
			location.replace(location.pathname + (lw.length ? '?parken=' + encodeURIComponent(lw.join(',')) : ''));
		}
	});
	toonLijstje();
	if ($('[data-lijstje-pagina]') && $('[data-lijstje-leeg]') && lees().length && location.search.indexOf('parken=') < 0) {
		location.replace(location.pathname + '?parken=' + encodeURIComponent(lees().join(',')));
	}

	/* ---------- Homepage: wensen, zoekbalk en provincies ---------- */
	var wensBlok = $('[data-wensen]');
	if (wensBlok) {
		var knop = $('[data-wensen-knop]');
		var tekenKnop = function () {
			var gekozen = $$('[data-wens][aria-pressed="true"]', wensBlok).map(function (b) { return b.getAttribute('data-wens'); });
			var basis = knop.getAttribute('data-basis');
			knop.href = gekozen.length ? basis + (basis.indexOf('?') > -1 ? '&' : '?') + 'wens=' + gekozen.join(',') : basis;
			knop.textContent = gekozen.length ? 'Toon parken met ' + gekozen.length + (gekozen.length === 1 ? ' wens' : ' wensen') : 'Toon alle parken';
		};
		wensBlok.addEventListener('click', function (e) {
			var b = e.target.closest('[data-wens]');
			if (!b) { return; }
			b.setAttribute('aria-pressed', b.getAttribute('aria-pressed') === 'true' ? 'false' : 'true');
			tekenKnop();
		});
		tekenKnop();
	}
	var zoek = $('[data-zoek]');
	if (zoek) {
		zoek.addEventListener('submit', function () {
			var w = $$('[data-wens-veld]', zoek).map(function (s) { return s.value; }).filter(Boolean);
			var uit = $('[data-wens-uit]', zoek);
			if (w.length) { uit.value = w.join(','); } else { uit.disabled = true; }
			var r = $('select[name="regio"]', zoek);
			if (r && !r.value) { r.disabled = true; }
		});
	}
	var regioData = $('#wkp-regios');
	if (regioData) {
		var regios = {};
		try { regios = JSON.parse(regioData.textContent); } catch (e) { regios = {}; }
		$$('[data-regio]').forEach(function (b) {
			b.addEventListener('click', function () {
				var r = regios[b.getAttribute('data-regio')];
				if (!r) { return; }
				$$('[data-regio]').forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
				$('[data-keuze-naam]').textContent = r.naam;
				$('[data-keuze-tekst]').textContent = r.tekst;
				$('[data-keuze-parken]').textContent = r.parken;
				$('[data-keuze-zwembad]').textContent = r.zwembad;
				var beeld = $('[data-keuze-beeld]');
				if (beeld && r.beeld) { beeld.src = r.beeld; beeld.alt = r.alt || ''; beeld.parentNode.hidden = false; }
				else if (beeld) { beeld.parentNode.hidden = true; }
				var k = $('[data-keuze-knop]');
				k.href = r.link;
				k.textContent = 'Bekijk parken in ' + r.naam;
			});
		});
	}

	/* ---------- Lijstpagina: filteren en sorteren ---------- */
	var lijst = $('[data-lijst]');
	if (lijst) {
		var filters = $('[data-filters]');
		var sorteer = $('[data-sorteer]');
		var parken = $$('.wkp-park', lijst);
		var spons = $('[data-gesponsord]', lijst);
		var start = (new URLSearchParams(location.search).get('wens') || '').split(',').filter(Boolean);
		$$('[data-wens]', filters).forEach(function (b) {
			if (start.indexOf(b.getAttribute('data-wens')) > -1) { b.setAttribute('aria-pressed', 'true'); }
		});
		var kenmerk = function (li) { try { return JSON.parse(li.getAttribute('data-kenmerken')); } catch (e) { return {}; } };
		var toepassen = function (bijwerkAdres) {
			var actief = $$('[data-wens][aria-pressed="true"]', filters).map(function (b) { return b.getAttribute('data-wens'); });
			var zichtbaar = [];
			parken.forEach(function (li) {
				var k = kenmerk(li);
				var past = actief.every(function (w) { return k[w] === 1; });
				li.hidden = !past;
				var m = $('[data-match]', li);
				if (past && actief.length) {
					m.hidden = false;
					m.innerHTML = '';
					actief.forEach(function () { m.appendChild(document.createElement('i')); });
					m.appendChild(document.createTextNode(actief.length === 1 ? 'Past bij je wens' : 'Past bij al je ' + actief.length + ' wensen'));
				} else { m.hidden = true; }
				if (past) { zichtbaar.push(li); }
			});
			var opNaam = sorteer && sorteer.value === 'naam';
			zichtbaar.sort(function (a, b) {
				if (!opNaam) {
					var va = a.getAttribute('data-volledig'), vb = b.getAttribute('data-volledig');
					if (va !== vb) { return vb - va; }
				}
				return a.getAttribute('data-naam').localeCompare(b.getAttribute('data-naam'), 'nl');
			});
			zichtbaar.forEach(function (li, i) {
				lijst.appendChild(li);
				var nr = $('[data-nr]', li);
				if (nr) { nr.textContent = i + 1; }
			});
			parken.filter(function (li) { return li.hidden; }).forEach(function (li) { lijst.appendChild(li); });
			if (spons) {
				if (zichtbaar.length >= 3) { lijst.insertBefore(spons, zichtbaar[2]); spons.hidden = false; } else { spons.hidden = true; }
			}
			$('[data-aantal]').textContent = zichtbaar.length;
			$('[data-aantal-woord]').textContent = zichtbaar.length === 1 ? 'park' : 'parken';
			$('[data-aantal-uitleg]').textContent = actief.length ? ' dat aan al je wensen voldoet'.replace('dat', zichtbaar.length === 1 ? 'dat' : 'die').replace('voldoet', zichtbaar.length === 1 ? 'voldoet' : 'voldoen') : (opNaam ? ', op naam' : ', nagekeken parken eerst');
			$('[data-leeg]').hidden = zichtbaar.length > 0;
			if (bijwerkAdres && window.history && history.replaceState) {
				var u = new URL(location.href);
				if (actief.length) { u.searchParams.set('wens', actief.join(',')); } else { u.searchParams.delete('wens'); }
				history.replaceState(null, '', u.toString());
			}
		};
		filters.addEventListener('click', function (e) {
			var b = e.target.closest('[data-wens]');
			if (!b) { return; }
			b.setAttribute('aria-pressed', b.getAttribute('aria-pressed') === 'true' ? 'false' : 'true');
			toepassen(true);
		});
		if (sorteer) { sorteer.addEventListener('change', function () { toepassen(false); }); }
		toepassen(false);
	}

	/* ---------- Parkpagina: actief anker ---------- */
	var anker = $('.wkp-anker');
	if (anker && 'IntersectionObserver' in window) {
		var links = $$('a', anker);
		var obs = new IntersectionObserver(function (items) {
			items.forEach(function (it) {
				if (it.isIntersecting) {
					links.forEach(function (a) { a.classList.toggle('actief', a.getAttribute('href') === '#' + it.target.id); });
				}
			});
		}, { rootMargin: '-20% 0px -70% 0px' });
		links.forEach(function (a) { var s = document.getElementById(a.getAttribute('href').slice(1)); if (s) { obs.observe(s); } });
	}

	// Kaart pas laden na een klik (geen verzoek naar OpenStreetMap zonder toestemming).
	document.querySelectorAll('[data-kaart-laden]').forEach(function (knop) {
		knop.addEventListener('click', function () {
			var vak = knop.closest('.wkp-kaart');
			var lat = parseFloat(vak.dataset.lat), lon = parseFloat(vak.dataset.lon);
			if (!isFinite(lat) || !isFinite(lon)) { return; }
			var d = 0.035;
			var src = 'https://www.openstreetmap.org/export/embed.html?bbox=' + (lon - d) + '%2C' + (lat - d / 2) + '%2C' + (lon + d) + '%2C' + (lat + d / 2) + '&layer=mapnik&marker=' + lat + '%2C' + lon;
			var groot = 'https://www.openstreetmap.org/?mlat=' + lat + '&mlon=' + lon + '#map=14/' + lat + '/' + lon;
			vak.innerHTML = '';
			var f = document.createElement('iframe');
			f.src = src; f.title = 'Kaart: ' + (vak.dataset.naam || 'ligging van het park'); f.loading = 'lazy';
			f.referrerPolicy = 'no-referrer';
			var p = document.createElement('p');
			p.className = 'wkp-kaart__bron';
			p.innerHTML = 'Kaart © <a href="https://www.openstreetmap.org/copyright" rel="noopener" target="_blank">OpenStreetMap</a> · <a href="' + groot + '" rel="noopener" target="_blank">grotere kaart</a>';
			vak.classList.add('is-geladen');
			vak.appendChild(f); vak.appendChild(p);
		});
	});
}());
