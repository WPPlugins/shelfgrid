/**
 * ShelfGrid Product Filters: one filter state for the whole page, shared by every filter block
 * ([data-sgpf] roots: terms, dropdown, price, rating, toggle, search, sort, active) and the
 * Filtered Products block ([data-sgpf="results"]).
 *
 * With a Filtered Products block on the page a change fetches the index endpoint (api.php,
 * SHORTINIT; the WooCommerce REST route when the index can't answer), redraws the grid and
 * updates every filter's counts, without a page load; the URL follows (history.pushState).
 * Without one, a change loads the shop / archive URL with the filter parameters.
 *
 * No dependencies. Config: window.shelfgridPF (SHELFGRID_PF\Frontend::enqueue()).
 */
(() => {
	'use strict';

	const C = window.shelfgridPF;
	if (!C || !C.api) return;
	const F = C.facets || {};
	const KEYS = C.keys || [];
	const T = C.i18n || {};
	const nf = new Intl.NumberFormat();

	const $ = (s, el = document) => el.querySelector(s);
	const $$ = (s, el = document) => Array.from(el.querySelectorAll(s));
	const esc = (s) => String(s == null ? '' : s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
	const ids = (v) => String(v || '').split(',').filter(Boolean);
	const facetByParam = (param) => Object.values(F).find((f) => f.param === param) || null;
	const taxByParam = (param) => Object.keys(F).find((t) => F[t].param === param) || '';

	const money = (n) => {
		const cur = C.currency || { symbol: '$', pos: 'left', dec: 2 };
		const v = Number(n).toLocaleString(undefined, { minimumFractionDigits: cur.dec, maximumFractionDigits: cur.dec });
		switch (cur.pos) {
			case 'right': return v + cur.symbol;
			case 'left_space': return cur.symbol + ' ' + v;
			case 'right_space': return v + ' ' + cur.symbol;
			default: return cur.symbol + v;
		}
	};

	/* ------------------------------------------------------------ state */

	let state = Object.assign({}, C.state || {});
	const base = C.base || {};
	const results = $$('[data-sgpf="results"]');
	const live = results.length > 0;
	const lead = results[0] || null;

	// Without a Filtered Products block, a Product Filter block with AJAX Filtering on refreshes
	// the ShelfGrid product blocks its Target selector finds (.shelfgrid-kc-paged by default)
	// through the card kit's REST route, the filters applied on the server.
	const kits = (() => {
		const embed = $('.shelfgrid-pf-embed[data-ajax-target]');
		if (live || !embed || !C.kitApi) return [];
		let found = [];
		try { found = $$(embed.dataset.ajaxTarget); } catch (e) { return []; }
		const boxes = found.map((el) => (el.matches('.shelfgrid-kc-paged') ? el : el.closest('.shelfgrid-kc-paged') || $('.shelfgrid-kc-paged', el)));
		// Theme Builder blocks show the shop's own query, which only a page load filters.
		const tb = (b) => { try { return !!JSON.parse(b.dataset.shelfgridKc).tb; } catch (e) { return false; } };
		return boxes.filter((b, i) => b && boxes.indexOf(b) === i && !b.closest('.shelfgrid-pf-embed') && !tb(b));
	})();
	const kitLive = kits.length > 0;
	// Theme Builder archive block ("Load Pages Without Reload" on) with a Product Filter block's
	// AJAX Filtering: a change loads the filtered shop / category page in the background and
	// swaps the block, as its page links do (assets/js/tb-paging.js).
	const tbPag = !live && !kitLive && $('.shelfgrid-pf-embed[data-ajax-target]') ? $('.shelfgrid-tb-pagination[data-tb-ajax]') : null;
	const tbBox = tbPag ? tbPag.parentElement : null;
	const tbId = tbPag ? tbPag.getAttribute('data-tb-ajax') : '';
	const anchor = lead || kits[0] || tbBox;

	const clean = (s) => {
		Object.keys(s).forEach((k) => { if (s[k] === '' || s[k] == null || s[k] === false) delete s[k]; });
		return s;
	};

	/** URL of a state: the page (live) or the shop / archive (reload), our keys replaced. */
	const urlFor = (s, target) => {
		const u = new URL(target || location.href, location.href);
		KEYS.forEach((k) => u.searchParams.delete(k));
		u.pathname = u.pathname.replace(/\/page\/\d+\/?$/, '/');
		u.searchParams.delete('paged');
		// Page / category of ShelfGrid product blocks (?sgp_{id}, ?sgc_{id}) start over too.
		[...u.searchParams.keys()].filter((k) => /^sg[pc]_|^pg-/.test(k)).forEach((k) => u.searchParams.delete(k));
		u.searchParams.delete('pcat'); // Old name of ?category.
		// Readable URLs: term slugs (?category=bags&color=red,blue), not ids.
		Object.keys(s).forEach((k) => {
			const f = facetByParam(k);
			u.searchParams.set(k, f ? ids(s[k]).map((id) => (f.terms[id] && f.terms[id].s) || id).join(',') : s[k]);
		});
		return u.toString().replace(/%2C/g, ',');
	};

	const set = (patch, opts = {}) => {
		state = clean(Object.assign({}, state, patch));
		if (!opts.keepPage) delete state.pg;
		// Settings → General: close an open drawer on a change, scroll up to a grid out of view.
		if (C.drawerClose) embeds.forEach((root) => { if (root.classList.contains('is-open')) drawer(root, false); });
		if (C.scrollTop && anchor && anchor.getBoundingClientRect().top < 0) opts = Object.assign({}, opts, { scroll: true });
		if (!live && !kitLive && !tbBox) {
			// A product block with "Follow Product Filters" on this page: reload it, else go to the shop.
			location.href = urlFor(state, document.querySelector('[data-sgpf-follow]') ? '' : C.target);
			return;
		}
		history.pushState(tbBox ? { sgpf: state, sgTb: tbId } : { sgpf: state }, '', urlFor(state));
		load(opts);
	};

	const toggle = (param, id, multi) => {
		const cur = ids(state[param]);
		const has = cur.includes(String(id));
		const next = multi ? (has ? cur.filter((x) => x !== String(id)) : cur.concat(String(id))) : (has ? [] : [String(id)]);
		set({ [param]: next.join(',') });
	};

	/* ------------------------------------------------------------ requests */

	const call = (url, params, signal) => {
		const u = new URL(url, location.href);
		Object.entries(params).forEach(([k, v]) => { if (v !== '' && v != null) u.searchParams.set(k, v); });
		return fetch(u, { signal, credentials: 'same-origin' }).then((r) => r.json());
	};
	/** Fast endpoint first; when the index can't answer, WooCommerce through the REST fallback. */
	const api = (params, signal) => {
		const fb = C.fallbackApi && C.fallbackApi !== C.api ? C.fallbackApi : '';
		return call(C.api, params, signal)
			.catch((e) => { if (e.name === 'AbortError' || !fb) throw e; return { ok: false, fallback: true }; })
			.then((j) => (!j.ok && j.fallback && fb ? call(fb, params, signal) : j));
	};

	const params = (extra = {}) => {
		const p = Object.assign({}, state, base, { b: C.blog }, extra);
		if (lead) {
			p.per = lead.dataset.per;
			if (!state.sort && !state.q) p.sort = lead.dataset.sort;
		}
		return p;
	};

	let ctl;
	function load(opts = {}) {
		if (ctl) ctl.abort();
		ctl = new AbortController();
		if (!live) {
			// Product blocks render again on the server; the index only gives the counts.
			if (tbBox) loadTb(opts);
			else loadKits(kits, opts);
			api(Object.assign({}, state, base, { b: C.blog, per: 1 }), ctl.signal)
				.then((r) => { if (r.ok) renderFacets(r.facets || {}); renderControls(); })
				.catch((e) => { if (e.name !== 'AbortError') renderControls(); });
			return;
		}
		results.forEach((r) => r.classList.add('is-loading'));
		api(params(), ctl.signal)
			.then((r) => {
				results.forEach((el) => { el.classList.remove('is-loading'); renderResults(el, r, false); });
				autoClose();
				if (r.ok) renderFacets(r.facets || {});
				renderControls();
				if (opts.scroll && lead) lead.scrollIntoView({ behavior: 'smooth', block: 'start' });
			})
			.catch((e) => { if (e.name !== 'AbortError') results.forEach((el) => el.classList.remove('is-loading')); });
	}

	/** Theme Builder archive block: the filtered page (this URL) fetched, the block swapped. */
	function loadTb(opts = {}) {
		if (tbBox._sgpf) tbBox._sgpf.abort();
		const c = (tbBox._sgpf = new AbortController());
		tbBox.classList.add('is-loading');
		tbBox.setAttribute('aria-busy', 'true');
		const url = location.href;
		fetch(url, { credentials: 'same-origin', signal: c.signal })
			.then((r) => { if (!r.ok) throw new Error(r.status); return r.text(); })
			.then((html) => {
				const doc = new DOMParser().parseFromString(html, 'text/html');
				const pag = doc.querySelector('.shelfgrid-tb-pagination[data-tb-ajax="' + tbId + '"]');
				if (!pag) throw new Error('no block');
				tbBox.innerHTML = pag.parentElement.innerHTML;
				if (doc.title) document.title = doc.title;
				if (opts.scroll) tbBox.scrollIntoView({ behavior: 'smooth', block: 'start' });
				autoClose();
				document.dispatchEvent(new CustomEvent('shelfgrid:tb-paged', { detail: { box: tbBox, url } }));
			})
			.catch((e) => { if (e.name !== 'AbortError') location.reload(); })
			.then(() => {
				if (tbBox._sgpf !== c) return;
				tbBox._sgpf = null;
				tbBox.classList.remove('is-loading');
				tbBox.removeAttribute('aria-busy');
			});
	}

	/** Card-kit product blocks: render each again through shelfgrid/v1/kit-page with the filters. */
	function loadKits(boxes, opts = {}) {
		const url = location.href;
		let first = true;
		boxes.forEach((box) => {
			let d = {};
			try { d = JSON.parse(box.getAttribute('data-shelfgrid-kc') || '{}'); } catch (e) { d = {}; }
			if (!d.k) return;
			let page = 1;
			if (opts.initial) {
				// A page-reload pagination link: keep the page it asked for.
				try { page = Number(new URL(url).searchParams.get('sgp_' + (d.id || ''))) || 1; } catch (e) { page = 1; }
			}
			if (box._sgpf) box._sgpf.abort();
			const c = (box._sgpf = new AbortController());
			const scroll = opts.scroll && first;
			first = false;
			box.classList.add('is-loading');
			box.setAttribute('aria-busy', 'true');
			fetch(C.kitApi, {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				credentials: 'same-origin',
				signal: c.signal,
				body: JSON.stringify({ k: d.k, page, term: parseInt(box.getAttribute('data-term') || '0', 10), url, pf: true }),
			})
				.then((r) => { if (!r.ok) throw new Error(r.status); return r.json(); })
				.then((res) => {
					const tmp = document.createElement('div');
					tmp.innerHTML = res.html || '';
					const next = $('.shelfgrid-kc-paged', tmp);
					if (!next) return;
					const cur = $('.shelfgrid-kc-results', box);
					const nextResults = $('.shelfgrid-kc-results', next);
					if (cur && nextResults) cur.innerHTML = nextResults.innerHTML;
					const nav = $('.shelfgrid-kc-pagination', box);
					const nextNav = $('.shelfgrid-kc-pagination', next);
					if (nav) nav.remove();
					if (nextNav) box.appendChild(nextNav);
					// kit-paging.js sends pf with its next pages, so they stay filtered.
					box.setAttribute('data-sgpf-on', '1');
					if (scroll) box.scrollIntoView({ behavior: 'smooth', block: 'start' });
					autoClose();
					document.dispatchEvent(new CustomEvent('shelfgrid:kit-paged', { detail: { box, page } }));
				})
				.catch(() => {})
				.then(() => {
					if (box._sgpf !== c) return;
					box._sgpf = null;
					box.classList.remove('is-loading');
					box.removeAttribute('aria-busy');
				});
		});
	}

	/** Load more: the next page appended. */
	function more(el) {
		const page = Number(el.dataset.page || 1) + 1;
		el.classList.add('is-loading');
		api(params({ pg: page, facets: 0 })).then((r) => {
			el.classList.remove('is-loading');
			renderResults(el, r, true);
		}).catch(() => el.classList.remove('is-loading'));
	}

	/* ------------------------------------------------------------ results */

	const term = (tax, id) => (F[tax] && F[tax].terms && F[tax].terms[id]) || null;
	const itemUrl = (it) => it.u || C.productUrl.replace('%s', encodeURIComponent(it.s));
	const imgUrl = (src) => (src && src[0] === '/' && src[1] !== '/' ? location.origin + src : src);

	/** Mirrors Filter_Results_Block::card(). */
	const card = (it, o) => {
		const url = esc(itemUrl(it));
		const sale = it.os && it.rp > it.p;
		const off = sale ? Math.round((1 - it.p / it.rp) * 100) : 0;
		const brand = term('product_brand', it.b);
		const cat = term('product_cat', it.c);
		const meta = [brand && brand.n, cat && cat.n].filter(Boolean).join(' · ');
		let h = `<article class="shelfgrid-pf-card shelfgrid-d-flex${it.st ? '' : ' is-oos'}"><a class="shelfgrid-pf-card__media" href="${url}" tabindex="-1" aria-hidden="true">`;
		h += it.th ? `<img src="${esc(imgUrl(it.th))}" alt="" loading="lazy" decoding="async">` : '<span class="shelfgrid-pf-card__ph"></span>';
		if (o.badge && off) h += `<span class="shelfgrid-pf-card__badge">−${off}%</span>`;
		if (!it.st && o.oos) h += `<span class="shelfgrid-pf-card__oos">${esc(o.oos)}</span>`;
		h += '</a><div class="shelfgrid-pf-card__body shelfgrid-d-flex">';
		if (o.meta && meta) h += `<span class="shelfgrid-pf-card__meta">${esc(meta)}</span>`;
		h += `<a class="shelfgrid-pf-card__title" href="${url}">${esc(it.t)}</a>`;
		if (o.rating && it.rc) h += `<span class="shelfgrid-pf-card__rating shelfgrid-d-inline-flex"><span class="shelfgrid-pf-card__stars shelfgrid-d-inline-block" role="img" aria-label="${esc(String(it.r))} / 5">★★★★★<span class="shelfgrid-pf-card__stars-fill" style="width:${Math.round((it.r / 5) * 100)}%" aria-hidden="true">★★★★★</span></span><span class="shelfgrid-pf-card__rc">(${nf.format(it.rc)})</span></span>`;
		h += `<span class="shelfgrid-pf-card__price">${sale ? `<span class="is-sale">${esc(money(it.p))}</span> <del>${esc(money(it.rp))}</del>` : `<span>${esc(money(it.p))}</span>`}</span>`;
		if (o.button) h += `<a class="shelfgrid-pf-card__btn shelfgrid-d-inline-block" href="${url}">${esc(o.button)}</a>`;
		return h + '</div></article>';
	};

	/** Mirrors Filter_Results_Block::pager(). */
	const pager = (page, pages) => {
		if (pages <= 1) return '';
		const link = (n, label, cls = '') => `<a class="shelfgrid-pf-results__page shelfgrid-d-inline-flex${n === page && !cls ? ' is-current' : ''}${cls ? ' ' + cls : ''}" href="${esc(urlFor(Object.assign({}, state, { pg: n })))}" data-page="${n}"${n === page && !cls ? ' aria-current="page"' : ''}>${label}</a>`;
		let h = page > 1 ? link(page - 1, '‹', 'is-nav') : '';
		let prev = 0;
		Array.from(new Set([1, pages, page - 1, page, page + 1])).filter((n) => n >= 1 && n <= pages).sort((a, b) => a - b).forEach((n) => {
			if (n - prev > 1) h += '<span class="shelfgrid-pf-results__gap">…</span>';
			h += link(n, nf.format(n));
			prev = n;
		});
		return h + (page < pages ? link(page + 1, '›', 'is-nav') : '');
	};

	function renderResults(el, r, append) {
		const grid = $('.shelfgrid-pf-results__grid', el);
		const empty = $('.shelfgrid-pf-results__empty', el);
		const countEl = $('.shelfgrid-pf-results__count', el);
		if (!r || !r.ok) {
			grid.innerHTML = '';
			empty.textContent = el.dataset.error || T.unavail;
			empty.hidden = false;
			return;
		}
		let o = {};
		try { o = JSON.parse(el.dataset.card || '{}'); } catch (e) { o = {}; }
		const html = r.items.map((it) => card(it, o)).join('');
		if (append) grid.insertAdjacentHTML('beforeend', html); else grid.innerHTML = html;
		if (!append) empty.textContent = empty.dataset.text || empty.textContent;
		empty.hidden = r.total > 0;
		el.dataset.page = r.page;
		el.dataset.pages = r.pages;
		if (countEl) {
			const per = Number(r.per) || 1;
			const first = Number(el.dataset.first || 1);
			const from = r.total ? (append ? (first - 1) * per + 1 : (r.page - 1) * per + 1) : 0;
			if (!append) el.dataset.first = r.page;
			const to = Math.min(r.total, r.page * per);
			countEl.textContent = (el.dataset.countText || '').replace('{from}', nf.format(from)).replace('{to}', nf.format(to)).replace('{total}', nf.format(r.total));
			countEl.hidden = !r.total;
		}
		const nav = $('.shelfgrid-pf-results__pager', el);
		if (nav && el.dataset.pager === 'numbers') nav.innerHTML = pager(r.page, r.pages);
		const btn = $('[data-more]', el);
		if (btn) btn.hidden = r.page >= r.pages;
	}

	/* ------------------------------------------------------------ filters */

	/** New counts in every term / dropdown filter; empty terms hide when asked. */
	function renderFacets(counts) {
		$$('[data-sgpf="terms"]').forEach((root) => {
			const tax = taxByParam(root.dataset.param);
			const c = counts[tax] || {};
			const hide = root.dataset.hideEmpty === '1';
			const sel = ids(state[root.dataset.param] || base[root.dataset.param]);
			$$('[data-term]', root).forEach((item) => {
				const id = item.dataset.term;
				const n = Number(c[id] || 0);
				const on = sel.includes(id);
				item.hidden = hide && !n && !on;
				const badge = $(':scope > .shelfgrid-pf__option > .shelfgrid-pf__count, :scope > .shelfgrid-pf__count', item);
				if (badge) badge.textContent = nf.format(n);
			});
			refreshMore(root);
		});
		$$('[data-sgpf="dropdown"]').forEach((root) => {
			const tax = taxByParam(root.dataset.param);
			const c = counts[tax] || {};
			const hide = root.dataset.hideEmpty === '1';
			const showCounts = root.dataset.counts === '1';
			const sel = ids(state[root.dataset.param] || base[root.dataset.param]);
			$$('option[data-name]', root).forEach((o) => {
				const n = Number(c[o.value] || 0);
				o.textContent = o.dataset.name + (showCounts ? ` (${nf.format(n)})` : '');
				const off = hide && !n && !sel.includes(o.value);
				o.hidden = off;
				o.disabled = off;
			});
		});
	}

	/** "Show more": only the first N visible terms until expanded. */
	function refreshMore(root) {
		const limit = Number(root.dataset.limit || 0);
		const list = $('.shelfgrid-pf__list', root);
		const btn = $('.shelfgrid-pf__more', root);
		if (!limit || !list || !btn) return;
		const sel = ids(state[root.dataset.param]);
		let shown = 0;
		$$(':scope > .shelfgrid-pf__item', list).forEach((li) => {
			if (li.hidden) { li.classList.remove('is-extra'); return; }
			li.classList.toggle('is-extra', shown >= limit && !sel.includes(li.dataset.term));
			shown++;
		});
		const extra = $$(':scope > .is-extra', list).length;
		btn.hidden = !extra && !list.classList.contains('is-expanded');
		if (!extra) list.classList.remove('is-collapsed'); else if (!list.classList.contains('is-expanded')) list.classList.add('is-collapsed');
	}

	/** Checked states, price, search, sort and chips from the state. */
	function renderControls() {
		$$('[data-sgpf="terms"]').forEach((root) => {
			const sel = ids(state[root.dataset.param] || base[root.dataset.param]);
			$$('[data-term]', root).forEach((item) => {
				const on = sel.includes(item.dataset.term);
				const input = $(':scope > .shelfgrid-pf__option > .shelfgrid-pf__input', item);
				if (input) input.checked = on;
				if (item.matches('button')) item.setAttribute('aria-pressed', on ? 'true' : 'false');
			});
		});
		// Buttons, Category Levels "drill": sub-categories of the picked parent (or of the branch
		// holding a picked term) show in the second row.
		$$('[data-sgpf="terms"][data-drill="1"]').forEach((root) => {
			const f = facetByParam(root.dataset.param);
			const active = new Set();
			ids(state[root.dataset.param] || base[root.dataset.param]).forEach((id) => {
				for (let n = id, g = 0; n && g < 10; n = f && f.terms[n] && f.terms[n].p ? String(f.terms[n].p) : '', g++) active.add(String(n));
			});
			const row = $('.shelfgrid-pf__swatches--sub', root);
			if (!row) return;
			let any = false;
			$$('[data-parent]', row).forEach((b) => { const on = active.has(b.dataset.parent); b.classList.toggle('is-drill-off', !on); any = any || (on && !b.hidden); });
			row.hidden = !any;
		});
		// Dropdown (several): the button names the picked terms.
		$$('[data-sgpf="terms"][data-first]').forEach((root) => {
			const label = $('.shelfgrid-pf__dd-label', root);
			const f = facetByParam(root.dataset.param);
			if (!label || !f) return;
			const names = ids(state[root.dataset.param] || base[root.dataset.param]).map((id) => (f.terms[id] && f.terms[id].n) || '').filter(Boolean);
			label.textContent = !names.length ? root.dataset.first : names.length > 2 ? (root.dataset.many || '%d').replace('%d', names.length) : names.join(', ');
		});
		$$('[data-sgpf="dropdown"] select').forEach((s) => {
			const root = s.closest('[data-sgpf]');
			s.value = ids(state[root.dataset.param])[0] || '';
		});
		$$('[data-sgpf="price"]').forEach((root) => priceSync(root, state.min, state.max));
		$$('[data-sgpf="rating"] input').forEach((i) => { i.checked = String(Number(state.rating || 0)) === i.value; });
		$$('[data-sgpf="toggle"]').forEach((root) => { const i = $('input', root); if (i) i.checked = !!state[root.dataset.key]; });
		$$('[data-sgpf="search"] input').forEach((i) => { if (document.activeElement !== i) i.value = state.q || ''; });
		$$('[data-sgpf="sort"] select').forEach((s) => {
			const rel = $('option[value="relevance"]', s);
			if (rel) { rel.hidden = !state.q; rel.disabled = !state.q; }
			s.value = state.sort || (state.q ? 'relevance' : (lead ? lead.dataset.sort : 'popular'));
		});
		renderChips();
	}

	/** Mirrors Frontend::chips(); L = the Active Filters block's Chip Labels (data-labels). */
	function chips(L) {
		L = Object.assign({}, T, L || {});
		const out = [];
		if (state.q) out.push([(L.search || '%s').replace('%s', state.q), { q: '' }]);
		Object.values(F).forEach((f) => {
			const sel = ids(state[f.param]);
			sel.forEach((id) => {
				if (!f.terms[id]) return;
				out.push([`${f.label}: ${f.terms[id].n}`, { [f.param]: sel.filter((x) => x !== id).join(',') }]);
			});
		});
		if (state.min || state.max) {
			const root = $('[data-sgpf="price"]');
			const lo = state.min || (root ? root.dataset.min : 0);
			const hi = state.max || (root ? root.dataset.max : 0);
			out.push([`${L.price}: ${money(lo)} – ${money(hi)}`, { min: '', max: '' }]);
		}
		if (state.rating) out.push([(L.rating || '%s★').replace('%s', state.rating), { rating: '' }]);
		if (state.stock) out.push([L.stock, { stock: '' }]);
		if (state.sale) out.push([L.sale, { sale: '' }]);
		return out;
	}

	const X = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18"/></svg>';
	function renderChips() {
		$$('[data-sgpf="active"]').forEach((root) => {
			let labels = {};
			try { labels = JSON.parse(root.dataset.labels || '{}'); } catch (e) { labels = {}; }
			const list = chips(labels);
			const box = $('.shelfgrid-pf__chips', root);
			const clear = root.dataset.clear || '';
			box.innerHTML = list.map(([label, patch]) => `<button type="button" class="shelfgrid-pf__chip shelfgrid-d-inline-flex" data-remove="${esc(JSON.stringify(patch))}">${esc(label)}${X}</button>`).join('') +
				(clear && list.length ? `<button type="button" class="shelfgrid-pf__clear shelfgrid-d-inline-block" data-clear>${esc(clear)}</button>` : '');
			root.hidden = !list.length;
		});
	}

	/* ------------------------------------------------------------ price slider */

	function priceSync(root, min, max) {
		const lo = Number(root.dataset.min);
		const hi = Number(root.dataset.max);
		const a = Math.max(lo, Math.min(hi, min === undefined || min === '' ? lo : Number(min)));
		const b = Math.max(a, Math.min(hi, max === undefined || max === '' ? hi : Number(max)));
		$$('[data-end="min"]', root).forEach((i) => { i.value = a; });
		$$('[data-end="max"]', root).forEach((i) => { i.value = b; });
		const fill = $('.shelfgrid-pf__fill', root);
		if (fill && hi > lo) {
			fill.style.left = ((a - lo) / (hi - lo)) * 100 + '%';
			fill.style.right = (100 - ((b - lo) / (hi - lo)) * 100) + '%';
		}
		const label = $('.shelfgrid-pf__price-label', root);
		if (label) label.textContent = `${money(a)} – ${money(b)}`;
		return [a, b];
	}

	const priceCommit = (root) => {
		const lo = Number(root.dataset.min);
		const hi = Number(root.dataset.max);
		const a = Number($('.shelfgrid-pf__handle[data-end="min"]', root).value);
		const b = Number($('.shelfgrid-pf__handle[data-end="max"]', root).value);
		set({ min: a > lo ? String(a) : '', max: b < hi ? String(b) : '' });
	};

	/* ------------------------------------------------------------ events */

	document.addEventListener('change', (e) => {
		const el = e.target;
		const root = el.closest('[data-sgpf]');
		if (!root) return;
		const type = root.dataset.sgpf;
		if (type === 'terms' && el.matches('.shelfgrid-pf__input')) {
			toggle(root.dataset.param, el.value, root.dataset.multi === '1');
		} else if (type === 'dropdown' && el.matches('select')) {
			set({ [root.dataset.param]: el.value });
		} else if (type === 'rating') {
			set({ rating: el.value === '0' ? '' : el.value });
		} else if (type === 'toggle') {
			set({ [root.dataset.key]: el.checked ? '1' : '' });
		} else if (type === 'sort' && el.matches('select')) {
			set({ sort: el.value === (state.q ? 'relevance' : (lead ? lead.dataset.sort : 'popular')) ? '' : el.value });
		} else if (type === 'price') {
			if (el.matches('.shelfgrid-pf__num')) {
				const nums = $$('.shelfgrid-pf__num', root);
				priceSync(root, nums[0].value, nums[1].value);
			}
			priceCommit(root);
		}
	});

	document.addEventListener('input', (e) => {
		const el = e.target;
		const root = el.closest('[data-sgpf]');
		if (!root) return;
		if (root.dataset.sgpf === 'price' && el.matches('.shelfgrid-pf__handle')) {
			const a = $('.shelfgrid-pf__handle[data-end="min"]', root);
			const b = $('.shelfgrid-pf__handle[data-end="max"]', root);
			if (Number(a.value) > Number(b.value)) { if (el === a) a.value = b.value; else b.value = a.value; }
			priceSync(root, a.value, b.value);
		} else if (root.dataset.sgpf === 'search' && el.matches('input[type="search"]') && live) {
			clearTimeout(root._t);
			root._t = setTimeout(() => set({ q: el.value.trim(), sort: '' }), 300);
		} else if (el.matches('.shelfgrid-pf__find')) {
			const needle = el.value.trim().toLowerCase();
			const list = $('.shelfgrid-pf__list', root);
			if (list) list.classList.toggle('is-finding', !!needle);
			$$('.shelfgrid-pf__item', root).forEach((li) => {
				const name = ($('.shelfgrid-pf__name', li) || li).textContent.toLowerCase();
				li.classList.toggle('is-miss', !!needle && !name.includes(needle) && !$$('.shelfgrid-pf__name', li).some((n) => n.textContent.toLowerCase().includes(needle)));
			});
		}
	});

	document.addEventListener('submit', (e) => {
		const root = e.target.closest('[data-sgpf="search"]');
		if (!root) return;
		e.preventDefault();
		const input = $('input[type="search"]', root);
		clearTimeout(root._t);
		set({ q: input.value.trim(), sort: '' });
	});

	document.addEventListener('click', (e) => {
		const el = e.target.closest('.shelfgrid-pf__swatch,[data-remove],[data-clear],.shelfgrid-pf__more,[data-page],[data-more],[data-sgpf-open],[data-sgpf-close]');
		if (!el) return;
		if (el.matches('[data-sgpf-open]')) { drawer(el.closest('.shelfgrid-pf-embed'), true); return; }
		if (el.matches('[data-sgpf-close]')) { drawer(el.closest('.shelfgrid-pf-embed'), false); return; }
		const root = el.closest('[data-sgpf]');
		if (!root) return;
		if (el.matches('.shelfgrid-pf__swatch')) {
			toggle(root.dataset.param, el.dataset.term, root.dataset.multi === '1');
		} else if (el.matches('[data-remove]')) {
			try { set(JSON.parse(el.dataset.remove)); } catch (err) { /* ignore */ }
		} else if (el.matches('[data-clear]')) {
			state = {};
			set({});
		} else if (el.matches('.shelfgrid-pf__more')) {
			const list = $('.shelfgrid-pf__list', root);
			const open = !list.classList.contains('is-expanded');
			list.classList.toggle('is-expanded', open);
			list.classList.toggle('is-collapsed', !open);
			el.textContent = open ? el.dataset.less : el.dataset.more;
		} else if (el.matches('[data-page]') && live) {
			if (e.metaKey || e.ctrlKey || e.shiftKey) return;
			e.preventDefault();
			set({ pg: el.dataset.page }, { keepPage: true, scroll: true });
			return;
		} else if (el.matches('[data-more]')) {
			more(root);
		}
		if (el.tagName === 'A') e.preventDefault();
	});

	// Dropdown (several): open / close the check-box list; a click elsewhere or Escape closes it.
	const ddOpen = (dd, open) => {
		dd.classList.toggle('is-open', open);
		$('.shelfgrid-pf__dd-menu', dd).hidden = !open;
		$('.shelfgrid-pf__dd-btn', dd).setAttribute('aria-expanded', open ? 'true' : 'false');
		// Containers isolate their stacking layer; lift the ones around the list while it is open.
		for (let n = dd.parentElement; n && n !== document.body; n = n.parentElement) {
			if (open) {
				const cs = getComputedStyle(n);
				if (cs.position === 'fixed') break; // Inside the off-screen sidebar: it is already on top.
				if (!n.dataset.sgpfDdZ && (cs.isolation === 'isolate' || cs.zIndex !== 'auto')) {
					n.dataset.sgpfDdZ = n.style.zIndex || '-';
					n.style.zIndex = '50';
					if (cs.position === 'static') { n.dataset.sgpfDdPos = '1'; n.style.position = 'relative'; }
				}
			} else if (n.dataset.sgpfDdZ) {
				n.style.zIndex = '-' === n.dataset.sgpfDdZ ? '' : n.dataset.sgpfDdZ;
				if (n.dataset.sgpfDdPos) { n.style.position = ''; delete n.dataset.sgpfDdPos; }
				delete n.dataset.sgpfDdZ;
			}
		}
	};
	document.addEventListener('click', (e) => {
		const btn = e.target.closest && e.target.closest('.shelfgrid-pf__dd-btn');
		$$('.shelfgrid-pf__dd.is-open').forEach((dd) => { if (!dd.contains(e.target)) ddOpen(dd, false); });
		if (btn) { const dd = btn.closest('.shelfgrid-pf__dd'); ddOpen(dd, !dd.classList.contains('is-open')); }
	});
	document.addEventListener('keydown', (e) => { if (e.key === 'Escape') $$('.shelfgrid-pf__dd.is-open').forEach((dd) => ddOpen(dd, false)); });

	// Expandable category tree: + / − on a parent shows or hides its sub-categories.
	document.addEventListener('click', (e) => {
		const t = e.target.closest && e.target.closest('.shelfgrid-pf__toggle');
		if (!t) return;
		e.preventDefault();
		const li = t.closest('.shelfgrid-pf__item');
		const open = !li.classList.contains('is-open');
		li.classList.toggle('is-open', open);
		t.setAttribute('aria-expanded', open ? 'true' : 'false');
	});

	window.addEventListener('popstate', (e) => {
		if (!live && !kitLive && !tbBox) return;
		state = Object.assign({}, (e.state && e.state.sgpf) || {});
		if (!tbBox) {
			load();
			return;
		}
		// tb-paging.js swaps the block for this URL; the filters only need their counts.
		if (ctl) ctl.abort();
		ctl = new AbortController();
		api(Object.assign({}, state, base, { b: C.blog, per: 1 }), ctl.signal)
			.then((r) => { if (r.ok) renderFacets(r.facets || {}); renderControls(); })
			.catch((er) => { if (er.name !== 'AbortError') renderControls(); });
	});
	if (live || kitLive) history.replaceState({ sgpf: state }, '', location.href);
	else if (tbBox) history.replaceState(Object.assign({}, history.state, { sgpf: state, sgTb: tbId }), '', location.href);

	// Opened with filters in the URL: product blocks the server didn't filter (no "Follow
	// Product Filters" marker before them) render again with the filters.
	if (kitLive && Object.keys(state).length) {
		const followed = (box) => {
			for (let n = box; n && n !== document.body; n = n.parentElement) {
				if (n.previousElementSibling && n.previousElementSibling.matches('[data-sgpf-follow]')) return true;
			}
			return false;
		};
		loadKits(kits.filter((b) => !followed(b)), { initial: true });
	}

	/* ------------------------------------------------------------ drawer */

	const embeds = $$('.shelfgrid-pf-embed[class*="--drawer-"]');
	/** Sidebars with "Close After Filtering" (data-autoclose) close once the products have updated. */
	function autoClose() {
		const typing = document.activeElement && document.activeElement.matches('input:not([type="checkbox"]):not([type="radio"]):not([type="range"]), textarea');
		embeds.forEach((root) => {
			// Not while the visitor is still typing in the sidebar's search or price boxes.
			if (root.dataset.autoclose && root.classList.contains('is-open') && !(typing && root.contains(document.activeElement))) drawer(root, false);
		});
	}
	function drawer(root, open) {
		if (!root) return;
		root.classList.toggle('is-open', open);
		const scrim = $('.shelfgrid-pf-embed__scrim', root);
		if (scrim) scrim.hidden = !open;
		const btn = $('[data-sgpf-open]', root);
		if (btn) btn.setAttribute('aria-expanded', open ? 'true' : 'false');
		document.documentElement.classList.toggle('shelfgrid-pf-lock', open);
		// Containers isolate their own stacking layer, which would trap the fixed drawer
		// under later columns; lift every ancestor while the drawer is open.
		for (let n = root.parentElement; n && n !== document.body; n = n.parentElement) {
			if (open) {
				if (getComputedStyle(n).isolation === 'isolate' || getComputedStyle(n).zIndex !== 'auto') {
					n.dataset.sgpfZ = n.style.zIndex || '-';
					n.style.zIndex = '100000';
				}
			} else if (n.dataset.sgpfZ) {
				n.style.zIndex = '-' === n.dataset.sgpfZ ? '' : n.dataset.sgpfZ;
				delete n.dataset.sgpfZ;
			}
		}
	}
	if (embeds.length) {
		const tablet = matchMedia('(max-width: 1024px)');
		const mobile = matchMedia('(max-width: 767px)');
		const apply = () => embeds.forEach((root) => {
			const on = root.classList.contains('shelfgrid-pf-embed--drawer-all') || (root.classList.contains('shelfgrid-pf-embed--drawer-tablet') ? tablet.matches : mobile.matches);
			root.classList.toggle('is-drawer', on);
			if (!on) drawer(root, false);
		});
		[tablet, mobile].forEach((m) => m.addEventListener('change', apply));
		apply();
		document.addEventListener('keydown', (e) => { if (e.key === 'Escape') embeds.forEach((r) => drawer(r, false)); });
	}

	// The "No results" text of each grid, kept for when it was swapped for the error.
	results.forEach((el) => { const em = $('.shelfgrid-pf-results__empty', el); if (em) em.dataset.text = em.textContent; });
	$$('[data-sgpf="terms"]').forEach(refreshMore);
})();
