(function () {
    'use strict';

    const tg = window.Telegram && window.Telegram.WebApp ? window.Telegram.WebApp : null;
    const apiBase = document.body.dataset.apiBase || '/api/v1/tg';
    const supportHandle = (document.body.dataset.supportHandle || '@vaultkey_support').replace(/^@/, '');

    const state = {
        initData: tg ? (tg.initData || '') : '',
        tab: 'home',
        i18n: {},
        user: null,
        locales: [],
        sections: [],
        popular: [],
        paymentOffers: [],
        cartCount: 0,
        filters: {
            q: '',
            section: '',
            category: '',
            region: '',
            in_stock: false,
            instant_only: false,
            min_price: '',
            max_price: '',
            esim_data: '',
            esim_days: '',
            esim_plan: '',
            sort: 'popular',
            page: 1,
        },
        catalogData: [],
        catalogMeta: null,
        catalogFacets: { categories: [], regions: [], esim: null },
        orderGroup: 'all',
    };

    const $view = document.getElementById('vk-view');
    const $badge = document.getElementById('vk-cart-badge');
    const $langBtn = document.getElementById('vk-lang-btn');
    const $sheetBackdrop = document.getElementById('vk-sheet-backdrop');
    const $sheetTitle = document.getElementById('vk-sheet-title');
    const $sheetBody = document.getElementById('vk-sheet-body');
    const $toast = document.getElementById('vk-toast');

    if (tg) {
        try {
            tg.ready();
            tg.expand();
            tg.setHeaderColor('#050508');
            tg.setBackgroundColor('#050508');
            tg.BackButton.onClick(() => {
                if (!$sheetBackdrop.hidden) {
                    closeSheet();
                } else if (state.tab !== 'home') {
                    switchTab('home');
                }
            });
        } catch (_) {}
    }

    function t(key, fallback) {
        return state.i18n[key] || fallback || key;
    }

    function esc(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function haptic(type) {
        try {
            if (tg && tg.HapticFeedback) {
                tg.HapticFeedback.impactOccurred(type || 'light');
            }
        } catch (_) {}
    }

    let toastTimer = null;
    function toast(msg) {
        $toast.textContent = msg;
        $toast.hidden = false;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => { $toast.hidden = true; }, 2600);
    }

    async function api(path, opts) {
        const options = opts || {};
        const headers = Object.assign({
            'Accept': 'application/json',
            'X-Telegram-Init-Data': state.initData,
        }, options.headers || {});

        let body = options.body;
        if (body && !(body instanceof FormData) && typeof body === 'object') {
            headers['Content-Type'] = 'application/json';
            body = JSON.stringify(body);
        }

        const res = await fetch(apiBase + path, {
            method: options.method || 'GET',
            headers,
            body,
        });
        const data = await res.json().catch(() => ({ ok: false, message: t('error_generic') }));
        if (!res.ok || data.ok === false) {
            throw new Error(data.message || t('error_generic'));
        }
        return data;
    }

    function updateChrome() {
        document.documentElement.lang = (state.user && state.user.locale) || 'en';
        document.documentElement.dir = (state.user && state.user.dir) || 'ltr';
        $langBtn.textContent = 'Lang · ' + ((state.user && state.user.locale) || 'en').toUpperCase();
        document.querySelectorAll('[data-i18n]').forEach((el) => {
            const key = el.getAttribute('data-i18n');
            if (state.i18n[key]) el.textContent = state.i18n[key];
        });
        if (state.cartCount > 0) {
            $badge.textContent = String(state.cartCount);
            $badge.hidden = false;
        } else {
            $badge.hidden = true;
        }
    }

    function openSheet(title, html) {
        $sheetTitle.textContent = title;
        $sheetBody.innerHTML = html;
        $sheetBackdrop.hidden = false;
        try { if (tg) tg.BackButton.show(); } catch (_) {}
    }

    function closeSheet() {
        $sheetBackdrop.hidden = true;
        $sheetBody.innerHTML = '';
        try { if (tg && state.tab === 'home') tg.BackButton.hide(); } catch (_) {}
    }

    document.getElementById('vk-sheet-close').addEventListener('click', closeSheet);
    $sheetBackdrop.addEventListener('click', (e) => {
        if (e.target === $sheetBackdrop) closeSheet();
    });

    document.getElementById('vk-bottom-nav').addEventListener('click', (e) => {
        const btn = e.target.closest('.vk-nav-item');
        if (!btn) return;
        haptic('light');
        switchTab(btn.dataset.tab);
    });

    $langBtn.addEventListener('click', () => {
        const html = `<div class="vk-stack">${state.locales.map((l) => `
            <button type="button" class="vk-btn ${state.user && state.user.locale === l.code ? 'vk-btn-primary' : 'vk-btn-secondary'}" data-set-lang="${esc(l.code)}">
                ${esc(l.native)} (${esc(l.label)})
            </button>
        `).join('')}</div>`;
        openSheet(t('language', 'Language'), html);
        $sheetBody.querySelectorAll('[data-set-lang]').forEach((b) => {
            b.addEventListener('click', async () => {
                try {
                    const res = await api('/locale', { method: 'POST', body: { locale: b.dataset.setLang } });
                    state.user.locale = res.locale;
                    state.user.dir = res.dir;
                    state.i18n = res.i18n;
                    state.sections = res.sections;
                    updateChrome();
                    closeSheet();
                    switchTab(state.tab);
                } catch (err) {
                    toast(err.message);
                }
            });
        });
    });

    function switchTab(tab) {
        state.tab = tab;
        document.querySelectorAll('.vk-nav-item').forEach((el) => {
            el.classList.toggle('is-active', el.dataset.tab === tab);
        });
        try {
            if (tg) {
                if (tab === 'home') tg.BackButton.hide();
                else tg.BackButton.show();
            }
        } catch (_) {}

        if (tab === 'home') renderHome();
        else if (tab === 'catalog') loadCatalog(1, false);
        else if (tab === 'cart') loadCart();
        else if (tab === 'orders') loadOrders();
        else if (tab === 'help') loadHelp();
    }

    function productCardHtml(p) {
        const img = p.image_url
            ? `<img class="vk-product-img" src="${esc(p.image_url)}" alt="${esc(p.name)}" loading="lazy">`
            : `<div class="vk-product-img-placeholder">${esc(p.sku)}</div>`;
        const badgeClass = p.is_instant ? 'vk-tag-instant' : 'vk-tag-manual';
        const badgeLabel = p.is_instant ? '🟢 ' + esc(t('instant_badge')) : '🟡 ' + esc(t('manual_badge'));
        return `
            <button type="button" class="vk-product-card" data-product-id="${p.id}">
                ${img}
                <div class="vk-product-body">
                    <div class="vk-product-name">${esc(p.name)}</div>
                    <div class="vk-product-meta">
                        <span class="vk-tag">${esc(p.region)}</span>
                        <span class="vk-tag ${badgeClass}">${badgeLabel}</span>
                    </div>
                    <div class="vk-price-row">
                        <span class="vk-price">$${esc(p.price_usd)}</span>
                        <span class="vk-muted" style="font-size:10px">USD</span>
                    </div>
                </div>
            </button>`;
    }

    function bindProductCards(container) {
        container.querySelectorAll('[data-product-id]').forEach((el) => {
            el.addEventListener('click', () => {
                haptic('light');
                openProduct(Number(el.dataset.productId));
            });
        });
    }

    function renderHome() {
        $view.innerHTML = `
            <div class="vk-hero-card">
                <div class="vk-hero-badge">● AES-256 DIGITAL VAULT</div>
                <h1 class="vk-hero-title">${esc(t('brand', 'VaultKey Digital'))}</h1>
                <div class="vk-muted" style="font-size:12.5px;margin-bottom:12px;">${esc(t('tagline', 'Digital Vault • USD'))}</div>
                <div class="vk-search-bar" style="margin-bottom:0">
                    <input type="search" class="vk-input" id="vk-home-search" placeholder="${esc(t('search_placeholder'))}">
                </div>
            </div>
            <div class="vk-section-head">
                <h2 class="vk-section-title">${esc(t('nav_catalog'))}</h2>
            </div>
            <div class="vk-sections-grid">
                ${state.sections.map((s) => `
                    <button type="button" class="vk-section-tile" data-open-section="${esc(s.key)}">
                        <strong style="font-size:13px">${esc(s.label)}</strong>
                        <span class="vk-section-count">${s.count} items</span>
                    </button>
                `).join('')}
            </div>
            <div class="vk-section-head">
                <h2 class="vk-section-title">${esc(t('popular'))}</h2>
                <button type="button" class="vk-pill-btn" id="vk-see-all">${esc(t('nav_catalog'))}</button>
            </div>
            <div class="vk-product-grid">${state.popular.map(productCardHtml).join('')}</div>
        `;

        bindProductCards($view);
        $view.querySelectorAll('[data-open-section]').forEach((btn) => {
            btn.addEventListener('click', () => {
                state.filters.section = btn.dataset.openSection === 'all' ? '' : btn.dataset.openSection;
                state.filters.category = '';
                state.filters.q = '';
                switchTab('catalog');
            });
        });
        document.getElementById('vk-see-all').addEventListener('click', () => switchTab('catalog'));
        document.getElementById('vk-home-search').addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                state.filters.q = e.target.value.trim();
                switchTab('catalog');
            }
        });
    }

    async function loadCatalog(page, append) {
        state.filters.page = page || 1;
        if (!append) {
            $view.innerHTML = `<div class="vk-loader-wrap"><div class="vk-spinner"></div></div>`;
        }
        const params = new URLSearchParams();
        Object.entries(state.filters).forEach(([k, v]) => {
            if (v !== '' && v !== false && v != null) params.set(k, String(v));
        });
        params.set('limit', '16');

        try {
            const res = await api('/catalog?' + params.toString());
            state.catalogMeta = res.meta;
            state.catalogFacets = res.facets || { categories: [], regions: [], esim: null };
            state.catalogData = append ? state.catalogData.concat(res.data) : res.data;
            renderCatalog();
        } catch (err) {
            $view.innerHTML = `<div class="vk-empty">${esc(err.message)}<br><br><button class="vk-btn vk-btn-secondary vk-btn-sm" id="vk-retry">${esc(t('retry'))}</button></div>`;
            document.getElementById('vk-retry').addEventListener('click', () => loadCatalog(1, false));
        }
    }

    function renderDynamicFieldHtml(fld, value, attrName, attrVal) {
        const key = String(fld.key || '');
        const label = String(fld.label || fld.placeholder || key);
        const placeholder = String(fld.placeholder || '');
        const info = String(fld.info || '');
        const requiredAttr = fld.required ? ' *' : '';
        const val = value != null ? String(value) : '';
        const dataAttrs = `${attrName}="${esc(attrVal)}" data-field-key="${esc(key)}" data-field-required="${fld.required ? '1' : '0'}" data-field-label="${esc(label)}"`;

        let controlHtml = '';
        if (Array.isArray(fld.values) && fld.values.length > 0) {
            const optionsHtml = fld.values.map((opt) => {
                const optVal = (opt && typeof opt === 'object') ? String(opt.value ?? opt.id ?? opt.key ?? '') : String(opt);
                const optLbl = (opt && typeof opt === 'object') ? String(opt.label ?? opt.name ?? optVal) : optVal;
                return `<option value="${esc(optVal)}" ${optVal === val ? 'selected' : ''}>${esc(optLbl)}</option>`;
            }).join('');
            controlHtml = `<select class="vk-select" ${dataAttrs}><option value="">—</option>${optionsHtml}</select>`;
        } else {
            controlHtml = `<input type="text" class="vk-input" ${dataAttrs} value="${esc(val)}" placeholder="${esc(placeholder)}">`;
        }

        return `
            <div>
                <label class="vk-muted" style="font-size:11px;display:block;margin-bottom:4px;">${esc(label)}${requiredAttr}</label>
                ${controlHtml}
                ${info ? `<div class="vk-muted" style="font-size:10.5px;margin-top:3px;">${esc(info)}</div>` : ''}
            </div>`;
    }

    function renderCatalog() {
        const f = state.filters;
        const m = state.catalogMeta || { total: 0, current_page: 1, last_page: 1 };
        const cats = (state.catalogFacets && Array.isArray(state.catalogFacets.categories)) ? state.catalogFacets.categories : [];
        $view.innerHTML = `
            <div class="vk-search-bar">
                <input type="search" class="vk-input" id="vk-cat-q" value="${esc(f.q)}" placeholder="${esc(t('search_placeholder'))}">
                <button type="button" class="vk-btn vk-btn-secondary vk-btn-sm" id="vk-open-filters">${esc(t('filters'))}</button>
            </div>
            <div class="vk-chips">
                <button type="button" class="vk-chip ${f.section === '' ? 'is-active' : ''}" data-sec="">All</button>
                ${state.sections.filter((s) => s.key !== 'all').map((s) => `
                    <button type="button" class="vk-chip ${f.section === s.key ? 'is-active' : ''}" data-sec="${esc(s.key)}">${esc(s.label)}</button>
                `).join('')}
            </div>
            ${cats.length > 1 ? `
                <div class="vk-chips">
                    <button type="button" class="vk-chip ${f.category === '' ? 'is-active' : ''}" data-cat="">All brands</button>
                    ${cats.map((c) => `
                        <button type="button" class="vk-chip ${String(f.category) === String(c.id) ? 'is-active' : ''}" data-cat="${esc(c.id)}">${esc(c.name)} (${c.count})</button>
                    `).join('')}
                </div>
            ` : ''}
            <div class="vk-chips">
                <button type="button" class="vk-chip ${f.in_stock ? 'is-active' : ''}" id="vk-chip-stock">${esc(t('in_stock_only'))}</button>
                <button type="button" class="vk-chip ${f.instant_only ? 'is-active' : ''}" id="vk-chip-instant">${esc(t('instant_only'))}</button>
                <button type="button" class="vk-chip" id="vk-chip-reset">${esc(t('reset'))}</button>
            </div>
            <div class="vk-muted vk-mono" style="font-size:11px;margin-bottom:10px;">${m.total} items • Page ${m.current_page}/${m.last_page}</div>
            ${state.catalogData.length === 0
                ? `<div class="vk-empty">${esc(t('empty_catalog'))}</div>`
                : `<div class="vk-product-grid" id="vk-cat-grid">${state.catalogData.map(productCardHtml).join('')}</div>`}
            ${m.current_page < m.last_page
                ? `<div style="margin-top:14px"><button type="button" class="vk-btn vk-btn-secondary" id="vk-load-more">${esc(t('load_more'))}</button></div>`
                : ''}
        `;

        bindProductCards($view);
        const $q = document.getElementById('vk-cat-q');
        $q.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') { state.filters.q = $q.value.trim(); loadCatalog(1, false); }
        });
        $view.querySelectorAll('[data-sec]').forEach((c) => {
            c.addEventListener('click', () => { state.filters.section = c.dataset.sec; state.filters.category = ''; loadCatalog(1, false); });
        });
        $view.querySelectorAll('[data-cat]').forEach((c) => {
            c.addEventListener('click', () => { state.filters.category = c.dataset.cat; loadCatalog(1, false); });
        });
        document.getElementById('vk-chip-stock').addEventListener('click', () => { state.filters.in_stock = !state.filters.in_stock; loadCatalog(1, false); });
        document.getElementById('vk-chip-instant').addEventListener('click', () => { state.filters.instant_only = !state.filters.instant_only; loadCatalog(1, false); });
        document.getElementById('vk-chip-reset').addEventListener('click', () => {
            state.filters = { q: '', section: '', category: '', region: '', in_stock: false, instant_only: false, min_price: '', max_price: '', esim_data: '', esim_days: '', esim_plan: '', sort: 'popular', page: 1 };
            loadCatalog(1, false);
        });
        document.getElementById('vk-open-filters').addEventListener('click', openFiltersSheet);
        const $more = document.getElementById('vk-load-more');
        if ($more) $more.addEventListener('click', () => loadCatalog(m.current_page + 1, true));
    }

    function openFiltersSheet() {
        const f = state.filters;
        const esim = state.catalogFacets.esim;
        openSheet(t('filters'), `
            <div class="vk-stack">
                <div>
                    <label class="vk-muted" style="font-size:11px">${esc(t('sort'))}</label>
                    <select class="vk-select" id="flt-sort">
                        <option value="popular" ${f.sort === 'popular' ? 'selected' : ''}>${esc(t('popular'))}</option>
                        <option value="price_asc" ${f.sort === 'price_asc' ? 'selected' : ''}>${esc(t('price_asc'))}</option>
                        <option value="price_desc" ${f.sort === 'price_desc' ? 'selected' : ''}>${esc(t('price_desc'))}</option>
                        <option value="relevance" ${f.sort === 'relevance' ? 'selected' : ''}>${esc(t('relevance'))}</option>
                    </select>
                </div>
                <div>
                    <label class="vk-muted" style="font-size:11px">${esc(t('region'))}</label>
                    <select class="vk-select" id="flt-region">
                        <option value="">${esc(t('all_regions'))}</option>
                        ${(state.catalogFacets.regions || []).map((r) => `<option value="${esc(r)}" ${f.region === r ? 'selected' : ''}>${esc(r)}</option>`).join('')}
                    </select>
                </div>
                <div class="vk-btn-row">
                    <input type="number" class="vk-input" id="flt-min" placeholder="${esc(t('min_price'))}" value="${esc(f.min_price)}">
                    <input type="number" class="vk-input" id="flt-max" placeholder="${esc(t('max_price'))}" value="${esc(f.max_price)}">
                </div>
                ${esim ? `
                    <div>
                        <label class="vk-muted" style="font-size:11px">eSIM Data</label>
                        <select class="vk-select" id="flt-esim-data">
                            <option value="">Any</option>
                            ${esim.data_tiers.map((d) => `<option value="${esc(d)}" ${f.esim_data === d ? 'selected' : ''}>${esc(d.toUpperCase())}</option>`).join('')}
                        </select>
                    </div>
                    <div>
                        <label class="vk-muted" style="font-size:11px">eSIM Validity (days)</label>
                        <select class="vk-select" id="flt-esim-days">
                            <option value="">Any</option>
                            ${(esim.validity_days || []).map((d) => `<option value="${esc(d)}" ${String(f.esim_days) === String(d) ? 'selected' : ''}>${esc(d)} days</option>`).join('')}
                        </select>
                    </div>
                    <div>
                        <label class="vk-muted" style="font-size:11px">eSIM Plan</label>
                        <select class="vk-select" id="flt-esim-plan">
                            <option value="">Any</option>
                            ${esim.plan_types.map((pt) => `<option value="${esc(pt.key)}" ${f.esim_plan === pt.key ? 'selected' : ''}>${esc(pt.label)}</option>`).join('')}
                        </select>
                    </div>
                ` : ''}
                <div class="vk-btn-row">
                    <button type="button" class="vk-btn vk-btn-secondary" id="flt-reset">${esc(t('reset'))}</button>
                    <button type="button" class="vk-btn vk-btn-primary" id="flt-apply">${esc(t('apply'))}</button>
                </div>
            </div>
        `);

        document.getElementById('flt-reset').addEventListener('click', () => {
            state.filters.region = ''; state.filters.min_price = ''; state.filters.max_price = '';
            state.filters.esim_data = ''; state.filters.esim_days = ''; state.filters.esim_plan = ''; state.filters.sort = 'popular';
            closeSheet(); loadCatalog(1, false);
        });
        document.getElementById('flt-apply').addEventListener('click', () => {
            state.filters.sort = document.getElementById('flt-sort').value;
            state.filters.region = document.getElementById('flt-region').value;
            state.filters.min_price = document.getElementById('flt-min').value;
            state.filters.max_price = document.getElementById('flt-max').value;
            const ed = document.getElementById('flt-esim-data');
            const ey = document.getElementById('flt-esim-days');
            const ep = document.getElementById('flt-esim-plan');
            if (ed) state.filters.esim_data = ed.value;
            if (ey) state.filters.esim_days = ey.value;
            if (ep) state.filters.esim_plan = ep.value;
            closeSheet(); loadCatalog(1, false);
        });
    }

    async function openProduct(id) {
        openSheet('...', `<div class="vk-loader-wrap"><div class="vk-spinner"></div></div>`);
        try {
            const res = await api('/products/' + id);
            const p = res.data;
            const badgeClass = p.is_instant ? 'vk-tag-instant' : 'vk-tag-manual';
            const badgeText = p.is_instant ? '🟢 ' + t('instant_badge') : '🟡 ' + t('manual_badge');
            const fieldsHtml = (p.required_fields || []).map((fld) => renderDynamicFieldHtml(fld, '', 'data-req-field', fld.key)).join('');

            openSheet(p.name, `
                <div class="vk-stack">
                    ${p.image_url ? `<img class="vk-product-img" style="border-radius:12px" src="${esc(p.image_url)}" alt="${esc(p.name)}">` : ''}
                    <div class="vk-product-meta">
                        <span class="vk-tag ${badgeClass}">${esc(badgeText)}</span>
                        <span class="vk-tag">${esc(p.region)}</span>
                        <span class="vk-tag vk-mono">${esc(p.sku)}</span>
                    </div>
                    <div style="font-size:22px;font-weight:700;color:var(--vk-cyan);font-family:var(--vk-mono)">$${esc(p.price_usd)} USD</div>
                    <div class="vk-warning-box">⚠ ${esc(p.region_restrictions || ('Region: ' + p.region))}</div>
                    <div class="vk-muted" style="font-size:12.5px">${esc(p.delivery_note || '')}</div>
                    ${p.description ? `<div style="font-size:12.5px">${esc(p.description)}</div>` : ''}
                    ${fieldsHtml}
                    <label class="vk-checkbox-row">
                        <input type="checkbox" id="prd-region-ok">
                        <span>${esc(t('region_confirm_label'))}</span>
                    </label>
                    ${p.in_stock ? `
                        <div class="vk-btn-row">
                            <button type="button" class="vk-btn vk-btn-secondary" id="prd-add-cart">${esc(t('add_to_cart'))}</button>
                            <button type="button" class="vk-btn vk-btn-primary" id="prd-buy-now">${esc(t('buy_now'))}</button>
                        </div>
                    ` : `<div class="vk-tag vk-tag-manual" style="text-align:center;padding:8px">Out of stock</div>`}
                    ${p.activation_instructions ? `
                        <details class="vk-card">
                            <summary style="cursor:pointer;font-weight:600">${esc(t('instructions'))}</summary>
                            <div class="vk-muted" style="margin-top:8px;font-size:12px;white-space:pre-line">${esc(p.activation_instructions)}</div>
                        </details>
                    ` : ''}
                    ${(res.related || []).length > 0 ? `
                        <div class="vk-section-title" style="margin-top:8px">${esc(t('similar'))}</div>
                        <div class="vk-product-grid">${res.related.map(productCardHtml).join('')}</div>
                    ` : ''}
                </div>
            `);

            const collectFields = () => {
                const map = {};
                $sheetBody.querySelectorAll('[data-req-field]').forEach((inp) => {
                    if (inp.value.trim()) map[inp.dataset.reqField] = inp.value.trim();
                });
                return map;
            };

            const $add = document.getElementById('prd-add-cart');
            if ($add) $add.addEventListener('click', async () => {
                try {
                    const out = await api('/cart/items', { method: 'POST', body: { product_id: p.id, quantity: 1, customer_fields: collectFields() } });
                    state.cartCount = out.data.item_count;
                    updateChrome();
                    haptic('medium');
                    toast(t('added', 'Added'));
                } catch (err) { toast(err.message); }
            });

            const $buy = document.getElementById('prd-buy-now');
            if ($buy) $buy.addEventListener('click', () => {
                const missingEl = Array.from($sheetBody.querySelectorAll('[data-req-field]')).find(
                    (el) => el.dataset.fieldRequired === '1' && !el.value.trim()
                );
                if (missingEl) {
                    toast((missingEl.dataset.fieldLabel || 'Field') + ' is required');
                    missingEl.focus();
                    return;
                }
                if (!document.getElementById('prd-region-ok').checked) {
                    toast(t('region_confirm_label'));
                    return;
                }
                openCheckoutSheet({ directProduct: p, directFields: collectFields() });
            });

            bindProductCards($sheetBody);
        } catch (err) {
            openSheet('Error', `<div class="vk-empty">${esc(err.message)}</div>`);
        }
    }

    async function loadCart() {
        $view.innerHTML = `<div class="vk-loader-wrap"><div class="vk-spinner"></div></div>`;
        try {
            const res = await api('/cart');
            const c = res.data;
            state.cartCount = c.item_count;
            updateChrome();

            if (!c.items.length) {
                $view.innerHTML = `<div class="vk-empty">${esc(t('empty_cart'))}<br><br><button type="button" class="vk-btn vk-btn-primary vk-btn-sm" id="vk-go-cat">${esc(t('nav_catalog'))}</button></div>`;
                document.getElementById('vk-go-cat').addEventListener('click', () => switchTab('catalog'));
                return;
            }

            $view.innerHTML = `
                <div class="vk-stack">
                    ${c.items.map((item) => `
                        <div class="vk-card">
                            <div style="display:flex;justify-content:space-between;gap:8px;margin-bottom:8px;">
                                <div>
                                    <div style="font-weight:600">${esc(item.product.name)}</div>
                                    <div class="vk-muted vk-mono" style="font-size:11px">${esc(item.product.region)} • ${item.product.is_instant ? '🟢 Instant' : '🟡 Manual'}</div>
                                </div>
                                <div class="vk-price">$${esc(item.line_total_usd)}</div>
                            </div>
                            <div style="display:flex;justify-content:space-between;align-items:center;">
                                <div class="vk-qty-ctrl">
                                    <button type="button" data-qty-pid="${item.product_id}" data-qty="${item.quantity - 1}">−</button>
                                    <span class="vk-mono">${item.quantity}</span>
                                    <button type="button" data-qty-pid="${item.product_id}" data-qty="${item.quantity + 1}">+</button>
                                </div>
                                <button type="button" class="vk-btn vk-btn-danger vk-btn-sm" data-rm-pid="${item.product_id}">✕</button>
                            </div>
                        </div>
                    `).join('')}
                    ${c.has_manual_items ? `<div class="vk-warning-box">🟡 Manual operator processing applies to one or more items after payment.</div>` : ''}
                    <div class="vk-card" style="display:flex;justify-content:space-between;align-items:center;">
                        <span class="vk-muted">Total (USD)</span>
                        <span class="vk-price" style="font-size:18px">$${esc(c.subtotal_usd)}</span>
                    </div>
                    <button type="button" class="vk-btn vk-btn-primary" id="vk-cart-checkout">${esc(t('checkout'))}</button>
                </div>
            `;

            $view.querySelectorAll('[data-qty-pid]').forEach((b) => {
                b.addEventListener('click', async () => {
                    try {
                        await api('/cart/items/' + b.dataset.qtyPid, { method: 'PATCH', body: { quantity: Number(b.dataset.qty) } });
                        loadCart();
                    } catch (err) { toast(err.message); }
                });
            });
            $view.querySelectorAll('[data-rm-pid]').forEach((b) => {
                b.addEventListener('click', async () => {
                    try {
                        await api('/cart/items/' + b.dataset.rmPid, { method: 'DELETE' });
                        loadCart();
                    } catch (err) { toast(err.message); }
                });
            });
            document.getElementById('vk-cart-checkout').addEventListener('click', () => openCheckoutSheet({ cart: c }));
        } catch (err) {
            $view.innerHTML = `<div class="vk-empty">${esc(err.message)}</div>`;
        }
    }

    function openCheckoutSheet(opts) {
        const u = state.user || {};
        const total = opts.directProduct ? opts.directProduct.price_usd : (opts.cart ? opts.cart.subtotal_usd : '0.00');
        const idempKey = 'ma_' + Date.now() + '_' + Math.random().toString(36).slice(2, 10);

        let cartFieldsHtml = '';
        if (opts.cart && Array.isArray(opts.cart.items)) {
            cartFieldsHtml = opts.cart.items.map((item) => {
                const reqs = (item.product && Array.isArray(item.product.required_fields)) ? item.product.required_fields : [];
                if (!reqs.length) return '';
                const existing = item.customer_fields || {};
                return `
                    <div class="vk-card vk-stack" style="gap:8px">
                        <div style="font-size:12px;font-weight:600;color:var(--vk-cyan)">${esc(item.product.name)}</div>
                        ${reqs.map((fld) => renderDynamicFieldHtml(fld, existing[fld.key] || '', 'data-cart-field-pid', item.product_id)).join('')}
                    </div>`;
            }).join('');
        }

        openSheet(t('checkout'), `
            <div class="vk-stack">
                <div class="vk-card" style="display:flex;justify-content:space-between;">
                    <span>Total (USD)</span><strong class="vk-price">$${esc(total)}</strong>
                </div>
                ${cartFieldsHtml}
                ${(state.paymentOffers && state.paymentOffers.length > 1) ? `
                    <div class="vk-card vk-stack" style="gap:6px">
                        <div style="font-size:12px;font-weight:600;color:var(--vk-cyan)">Payment Method</div>
                        ${state.paymentOffers.map((off, idx) => `
                            <label class="vk-checkbox-row" style="margin:0;">
                                <input type="radio" name="chk-gw" value="${esc(off.code)}" ${idx === 0 ? 'checked' : ''}>
                                <span>${esc(off.label)}${off.extra_commission_percent > 0 ? ' (+' + off.extra_commission_percent + '%)' : ''}</span>
                            </label>
                        `).join('')}
                    </div>
                ` : ''}
                <input type="text" class="vk-input" id="chk-name" placeholder="Name" value="${esc(u.name || '')}">
                <input type="email" class="vk-input" id="chk-email" placeholder="Email" value="${esc(u.email || '')}">
                <input type="text" class="vk-input" id="chk-tg" placeholder="@username" value="${esc(u.telegram || '')}">
                <textarea class="vk-textarea" id="chk-notes" rows="2" placeholder="Comment (optional)"></textarea>
                <label class="vk-checkbox-row"><input type="checkbox" id="chk-region" ${opts.directProduct ? 'checked' : ''}><span>${esc(t('region_confirm_label'))}</span></label>
                <label class="vk-checkbox-row"><input type="checkbox" id="chk-terms"><span>${esc(t('terms_confirm_label'))}</span></label>
                <button type="button" class="vk-btn vk-btn-primary" id="chk-submit">${esc(t('create_and_pay'))}</button>
            </div>
        `);

        document.getElementById('chk-submit').addEventListener('click', async (e) => {
            const btn = e.currentTarget;
            btn.disabled = true;
            try {
                const payload = {
                    name: document.getElementById('chk-name').value.trim(),
                    email: document.getElementById('chk-email').value.trim(),
                    telegram: document.getElementById('chk-tg').value.trim(),
                    notes: document.getElementById('chk-notes').value.trim(),
                    region_confirmed: document.getElementById('chk-region').checked ? 1 : 0,
                    accept_terms: document.getElementById('chk-terms').checked ? 1 : 0,
                    idempotency_key: idempKey,
                };
                const checkedGw = $sheetBody.querySelector('input[name="chk-gw"]:checked');
                if (checkedGw && checkedGw.value) {
                    payload.gateway = checkedGw.value;
                } else if (state.paymentOffers && state.paymentOffers.length === 1) {
                    payload.gateway = state.paymentOffers[0].code;
                }
                if (opts.directProduct) {
                    payload.product_id = opts.directProduct.id;
                    payload.quantity = 1;
                    payload.customer_fields = opts.directFields || {};
                } else {
                    const itemFields = {};
                    $sheetBody.querySelectorAll('[data-cart-field-pid]').forEach((el) => {
                        const pid = el.dataset.cartFieldPid;
                        const key = el.dataset.fieldKey;
                        const val = el.value.trim();
                        if (pid && key && val) {
                            if (!itemFields[pid]) itemFields[pid] = {};
                            itemFields[pid][key] = val;
                        }
                    });
                    payload.item_fields = itemFields;
                }
                const res = await api('/checkout', { method: 'POST', body: payload });
                if (!opts.directProduct) {
                    state.cartCount = 0;
                    updateChrome();
                }
                if (res.payment_error) {
                    toast(res.payment_error);
                } else if (res.payment_url && /^https?:\/\//i.test(res.payment_url)) {
                    if (tg && tg.openLink) tg.openLink(res.payment_url);
                    else window.open(res.payment_url, '_blank');
                }
                openOrderDetail(res.order.order_number);
            } catch (err) {
                btn.disabled = false;
                toast(err.message);
            }
        });
    }

    async function loadOrders() {
        $view.innerHTML = `<div class="vk-loader-wrap"><div class="vk-spinner"></div></div>`;
        try {
            const res = await api('/orders?status_group=' + encodeURIComponent(state.orderGroup));
            const list = res.data || [];
            $view.innerHTML = `
                <div class="vk-card" style="margin-bottom:12px;">
                    <div class="vk-mono" style="font-size:11px;color:var(--vk-cyan)">TG ID: ${esc(state.user.telegram_id)}</div>
                    <div style="font-weight:700">${esc(state.user.name)}</div>
                    <div class="vk-muted" style="font-size:12px">${esc(state.user.email || '—')}</div>
                </div>
                <div class="vk-chips">
                    ${['all', 'active', 'completed', 'unpaid'].map((g) => `
                        <button type="button" class="vk-chip ${state.orderGroup === g ? 'is-active' : ''}" data-og="${g}">${g.toUpperCase()}</button>
                    `).join('')}
                    <button type="button" class="vk-chip" id="vk-lookup-btn">${esc(t('check_order'))}</button>
                </div>
                ${list.length === 0 ? `<div class="vk-empty">${esc(t('empty_orders'))}</div>` : `
                    <div class="vk-stack">
                        ${list.map((o) => `
                            <button type="button" class="vk-order-row" data-ord="${esc(o.order_number)}">
                                <div>
                                    <div class="vk-mono" style="font-weight:600;font-size:12.5px">${esc(o.order_number)}</div>
                                    <div class="vk-muted" style="font-size:11.5px">${esc(o.status_label)} • ${esc(o.delivery_status_label)}</div>
                                </div>
                                <div class="vk-price">$${esc(o.total_usd)}</div>
                            </button>
                        `).join('')}
                    </div>
                `}
            `;
            $view.querySelectorAll('[data-og]').forEach((b) => b.addEventListener('click', () => { state.orderGroup = b.dataset.og; loadOrders(); }));
            $view.querySelectorAll('[data-ord]').forEach((b) => b.addEventListener('click', () => openOrderDetail(b.dataset.ord)));
            document.getElementById('vk-lookup-btn').addEventListener('click', openLookupSheet);
        } catch (err) {
            $view.innerHTML = `<div class="vk-empty">${esc(err.message)}</div>`;
        }
    }

    async function openOrderDetail(orderNumber) {
        openSheet(orderNumber, `<div class="vk-loader-wrap"><div class="vk-spinner"></div></div>`);
        try {
            const res = await api('/orders/' + encodeURIComponent(orderNumber));
            const o = res.data;
            openSheet(o.order_number, `
                <div class="vk-stack">
                    <div class="vk-card vk-stack" style="gap:6px">
                        <div style="display:flex;justify-content:space-between"><span class="vk-muted">Status</span><strong>${esc(o.status_label)}</strong></div>
                        <div style="display:flex;justify-content:space-between"><span class="vk-muted">Payment</span><strong>${esc(o.payment_status_label)}</strong></div>
                        <div style="display:flex;justify-content:space-between"><span class="vk-muted">Delivery</span><strong>${esc(o.delivery_status_label)}</strong></div>
                        <div style="display:flex;justify-content:space-between"><span class="vk-muted">Total</span><strong class="vk-price">$${esc(o.total_usd)} USD</strong></div>
                    </div>
                    ${o.items.map((i) => `<div class="vk-card" style="font-size:12.5px"><strong>${esc(i.name)}</strong> ×${i.quantity}<div class="vk-muted vk-mono" style="font-size:11px">${esc(i.region)} • ${esc(i.sku)}</div></div>`).join('')}
                    ${(o.can_pay && o.payment_offers && o.payment_offers.length > 1) ? `
                        <div class="vk-card vk-stack" style="gap:6px">
                            <div style="font-size:12px;font-weight:600;color:var(--vk-cyan)">Payment Method</div>
                            ${o.payment_offers.map((off, idx) => `
                                <label class="vk-checkbox-row" style="margin:0;">
                                    <input type="radio" name="ord-gw" value="${esc(off.code)}" ${idx === 0 ? 'checked' : ''}>
                                    <span>${esc(off.label)}${off.extra_commission_percent > 0 ? ' (+' + off.extra_commission_percent + '%)' : ''}</span>
                                </label>
                            `).join('')}
                        </div>
                    ` : ''}
                    ${o.can_pay ? `<button type="button" class="vk-btn vk-btn-primary" id="ord-pay-btn">${esc((o.payment_offers && o.payment_offers.length === 1) ? o.payment_offers[0].label : t('pay_fkwallet'))}</button>` : ''}
                    ${o.is_delivered ? `<div id="ord-codes-area"><button type="button" class="vk-btn vk-btn-primary" id="ord-reveal-btn">🔓 ${esc(t('reveal_codes'))}</button></div>` : ''}
                    <button type="button" class="vk-btn vk-btn-secondary" id="ord-refresh-btn">↻ Refresh</button>
                </div>
            `);

            const $pay = document.getElementById('ord-pay-btn');
            if ($pay) $pay.addEventListener('click', async () => {
                try {
                    const checkedOrdGw = $sheetBody.querySelector('input[name="ord-gw"]:checked');
                    const payBody = {};
                    if (checkedOrdGw && checkedOrdGw.value) payBody.gateway = checkedOrdGw.value;
                    else if (o.payment_offers && o.payment_offers.length === 1) payBody.gateway = o.payment_offers[0].code;
                    const p = await api('/orders/' + encodeURIComponent(o.order_number) + '/pay', { method: 'POST', body: payBody });
                    if (p.payment_url && /^https?:\/\//i.test(p.payment_url)) {
                        if (tg && tg.openLink) tg.openLink(p.payment_url);
                        else window.open(p.payment_url, '_blank');
                    }
                } catch (err) { toast(err.message); }
            });

            const $reveal = document.getElementById('ord-reveal-btn');
            if ($reveal) $reveal.addEventListener('click', async () => {
                try {
                    const r = await api('/orders/' + encodeURIComponent(o.order_number) + '/reveal-codes', { method: 'POST' });
                    const area = document.getElementById('ord-codes-area');
                    if (!r.codes || !r.codes.length) {
                        area.innerHTML = `<div class="vk-muted" style="font-size:12px">No code strings stored (direct top-up delivered).</div>`;
                        return;
                    }
                    area.innerHTML = r.codes.map((c) => `
                        <div class="vk-code-box" style="margin-bottom:8px">
                            <div style="font-size:11px;color:var(--vk-muted);margin-bottom:4px">${esc(c.product_name)} (${esc(c.region)})</div>
                            <div style="font-size:14px;font-weight:700;margin-bottom:8px">${esc(c.code)}</div>
                            <button type="button" class="vk-btn vk-btn-secondary vk-btn-sm" data-copy="${esc(c.code)}">${esc(t('copy'))}</button>
                        </div>
                    `).join('');
                    area.querySelectorAll('[data-copy]').forEach((b) => {
                        b.addEventListener('click', async () => {
                            try { await navigator.clipboard.writeText(b.dataset.copy); toast(t('copied')); } catch (_) {}
                        });
                    });
                } catch (err) { toast(err.message); }
            });

            document.getElementById('ord-refresh-btn').addEventListener('click', () => openOrderDetail(o.order_number));
        } catch (err) {
            openSheet(orderNumber, `<div class="vk-empty">${esc(err.message)}</div>`);
        }
    }

    function openLookupSheet() {
        openSheet(t('lookup_title'), `
            <div class="vk-stack">
                <input type="text" class="vk-input" id="lk-num" placeholder="${esc(t('order_number'))}">
                <input type="text" class="vk-input" id="lk-val" placeholder="${esc(t('token_or_email'))}">
                <button type="button" class="vk-btn vk-btn-primary" id="lk-submit">${esc(t('check_order'))}</button>
                <div id="lk-result"></div>
            </div>
        `);
        document.getElementById('lk-submit').addEventListener('click', async () => {
            const num = document.getElementById('lk-num').value.trim();
            const val = document.getElementById('lk-val').value.trim();
            const body = { order_number: num };
            if (val.includes('@')) body.email = val;
            else body.token = val;
            try {
                const res = await api('/orders/lookup', { method: 'POST', body });
                if (res.mode === 'token_linked') {
                    toast('Order linked!');
                    openOrderDetail(res.order.order_number);
                } else {
                    document.getElementById('lk-result').innerHTML = `
                        <div class="vk-card vk-stack" style="gap:4px">
                            <strong>${esc(res.order.order_number)}</strong>
                            <div>Status: ${esc(res.order.status_label)}</div>
                            <div>Payment: ${esc(res.order.payment_status_label)}</div>
                            <div>Delivery: ${esc(res.order.delivery_status_label)}</div>
                            <div class="vk-warning-box">Codes remain locked on email-only lookup.</div>
                        </div>`;
                }
            } catch (err) {
                toast(err.message);
            }
        });
    }

    async function loadHelp(q) {
        $view.innerHTML = `<div class="vk-loader-wrap"><div class="vk-spinner"></div></div>`;
        try {
            const res = await api('/help' + (q ? '?q=' + encodeURIComponent(q) : ''));
            $view.innerHTML = `
                <div class="vk-search-bar">
                    <input type="search" class="vk-input" id="vk-help-q" value="${esc(q || '')}" placeholder="Search guides...">
                </div>
                <div class="vk-stack" style="margin-bottom:14px">
                    <a class="vk-btn vk-btn-primary" href="https://t.me/${esc(supportHandle)}" target="_blank" rel="noopener">${esc(t('contact_tg'))}</a>
                    <div class="vk-btn-row">
                        <button type="button" class="vk-btn vk-btn-secondary" id="vk-new-ticket-btn">${esc(t('create_ticket'))}</button>
                        <button type="button" class="vk-btn vk-btn-secondary" id="vk-my-tickets-btn">${esc(t('my_tickets', 'My Tickets'))}</button>
                    </div>
                </div>
                <div class="vk-stack">
                    ${(res.data || []).map((item) => `
                        <button type="button" class="vk-order-row" data-help-key="${esc(item.key)}">
                            <div>
                                <div style="font-weight:600">${esc(item.title)}</div>
                                <div class="vk-muted" style="font-size:11.5px">${esc(item.excerpt)}</div>
                            </div>
                            <span class="vk-muted">›</span>
                        </button>
                    `).join('')}
                </div>
            `;
            document.getElementById('vk-help-q').addEventListener('keydown', (e) => {
                if (e.key === 'Enter') loadHelp(e.target.value.trim());
            });
            document.getElementById('vk-new-ticket-btn').addEventListener('click', openTicketSheet);
            document.getElementById('vk-my-tickets-btn').addEventListener('click', openMyTicketsSheet);
            $view.querySelectorAll('[data-help-key]').forEach((b) => {
                b.addEventListener('click', async () => {
                    const key = b.dataset.helpKey;
                    try {
                        const art = await api('/help?topic=' + encodeURIComponent(key));
                        openSheet(art.article.title, `<div style="font-size:13px;line-height:1.55">${art.article.body}</div>`);
                    } catch (err) {
                        toast(err.message);
                    }
                });
            });
        } catch (err) {
            $view.innerHTML = `<div class="vk-empty">${esc(err.message)}</div>`;
        }
    }

    async function openMyTicketsSheet() {
        openSheet(t('my_tickets', 'My Tickets'), `<div class="vk-loader-wrap"><div class="vk-spinner"></div></div>`);
        try {
            const res = await api('/tickets');
            const list = res.data || [];
            if (!list.length) {
                openSheet(t('my_tickets', 'My Tickets'), `<div class="vk-empty">No tickets yet.</div>`);
                return;
            }
            openSheet(t('my_tickets', 'My Tickets'), `
                <div class="vk-stack">
                    ${list.map((tk) => `
                        <div class="vk-card vk-stack" style="gap:6px">
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px">
                                <span class="vk-mono" style="font-size:11.5px;color:var(--vk-cyan)">${esc(tk.ticket_number)}</span>
                                <span class="vk-tag">${esc(tk.status_label)}</span>
                            </div>
                            <div style="font-weight:600;font-size:13px">${esc(tk.subject)}</div>
                            ${tk.order_number ? `<div class="vk-muted vk-mono" style="font-size:11px">${esc(tk.order_number)}</div>` : ''}
                            ${(tk.messages || []).map((m) => `
                                <div style="font-size:12px;padding:6px 8px;border-radius:8px;background:rgba(255,255,255,0.04)">
                                    <span class="vk-muted" style="font-size:10px;text-transform:uppercase">${esc(m.sender_type)}</span>
                                    <div>${esc(m.body)}</div>
                                </div>
                            `).join('')}
                        </div>
                    `).join('')}
                </div>
            `);
        } catch (err) {
            openSheet(t('my_tickets', 'My Tickets'), `<div class="vk-empty">${esc(err.message)}</div>`);
        }
    }

    function openTicketSheet() {
        openSheet(t('create_ticket'), `
            <div class="vk-stack">
                <input type="text" class="vk-input" id="tk-subject" placeholder="${esc(t('subject'))}">
                <input type="text" class="vk-input" id="tk-order" placeholder="${esc(t('order_number'))} (optional)">
                <textarea class="vk-textarea" id="tk-msg" rows="4" placeholder="${esc(t('message'))}"></textarea>
                <label class="vk-muted" style="font-size:11px">${esc(t('screenshot'))}</label>
                <input type="file" class="vk-input" id="tk-file" accept="image/png,image/jpeg,image/webp">
                <button type="button" class="vk-btn vk-btn-primary" id="tk-send">${esc(t('send_ticket'))}</button>
            </div>
        `);
        document.getElementById('tk-send').addEventListener('click', async () => {
            const fd = new FormData();
            fd.append('subject', document.getElementById('tk-subject').value.trim());
            fd.append('order_number', document.getElementById('tk-order').value.trim());
            fd.append('message', document.getElementById('tk-msg').value.trim());
            const file = document.getElementById('tk-file').files[0];
            if (file) fd.append('attachment', file);
            try {
                const res = await api('/tickets', { method: 'POST', body: fd });
                toast('Ticket ' + res.data.ticket_number + ' created');
                closeSheet();
            } catch (err) {
                toast(err.message);
            }
        });
    }

    async function boot() {
        try {
            const data = await api('/bootstrap');
            state.user = data.user;
            state.locales = data.locales || [];
            state.i18n = data.i18n || {};
            state.sections = data.sections || [];
            state.popular = data.popular || [];
            state.paymentOffers = data.payment_offers || [];
            state.cartCount = data.cart_count || 0;
            updateChrome();

            const urlParams = new URLSearchParams(window.location.search);
            const productParam = urlParams.get('product');
            const orderParam = urlParams.get('order');
            const tabParam = urlParams.get('tab');
            const secParam = urlParams.get('section');
            const qParam = urlParams.get('q');

            if (secParam) state.filters.section = secParam;
            if (qParam) state.filters.q = qParam;

            if (orderParam) {
                switchTab('orders');
                openOrderDetail(orderParam);
            } else if (productParam && /^\d+$/.test(productParam)) {
                renderHome();
                openProduct(Number(productParam));
            } else if (tabParam) {
                switchTab(tabParam);
            } else {
                renderHome();
            }
        } catch (err) {
            $view.innerHTML = `<div class="vk-empty"><strong>VaultKey Digital</strong><br><br>${esc(err.message)}<br><br><span class="vk-muted" style="font-size:11.5px">Open this app inside Telegram to authenticate securely.</span></div>`;
        }
    }

    boot();
})();
