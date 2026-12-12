document.addEventListener('DOMContentLoaded', () => {
    // 1. Header Language Switcher (preserves current path across /{locale}/...)
    const langSelect = document.getElementById('vk-language-switcher');
    if (langSelect) {
        langSelect.addEventListener('change', (event) => {
            const targetLocale = event.target.value;
            const supported = (langSelect.dataset.locales || 'en,ru,zh,tr,fa,ar').split(',');
            const pathname = window.location.pathname;
            const segments = pathname.split('/').filter(Boolean);

            if (segments.length > 0 && supported.includes(segments[0])) {
                segments[0] = targetLocale;
            } else {
                segments.unshift(targetLocale);
            }

            const newPath = '/' + segments.join('/') + window.location.search;
            window.location.assign(newPath);
        });
    }

    // 2. AJAX / Fetch API Catalog Filter Enhancement
    const catalogForm = document.getElementById('vk-catalog-filter-form');
    const catalogGrid = document.getElementById('vk-catalog-grid');
    if (catalogForm && catalogGrid && window.fetch) {
        const submitAsync = async () => {
            const formData = new FormData(catalogForm);
            const params = new URLSearchParams();
            for (const [k, v] of formData.entries()) {
                if (String(v).trim() !== '') {
                    params.set(k, String(v));
                }
            }
            const targetUrl = catalogForm.action + (params.toString() ? '?' + params.toString() : '');
            try {
                const res = await fetch(targetUrl, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!res.ok) return;
                const data = await res.json();
                if (typeof data.html === 'string') {
                    catalogGrid.innerHTML = data.html;
                    window.history.replaceState({}, '', targetUrl);
                }
            } catch (_) {
                // Fallback silently; regular form submit still works.
            }
        };

        catalogForm.querySelectorAll('select, input[type="checkbox"]').forEach((el) => {
            el.addEventListener('change', submitAsync);
        });
    }

    // 3. Copy-to-clipboard buttons for delivered digital codes
    document.querySelectorAll('[data-copy-code]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const code = btn.getAttribute('data-copy-code') || '';
            const copiedLabel = btn.getAttribute('data-copied-label') || 'Copied!';
            const originalLabel = btn.textContent;
            try {
                await navigator.clipboard.writeText(code);
                btn.textContent = copiedLabel;
                setTimeout(() => { btn.textContent = originalLabel; }, 1800);
            } catch (_) {
                // Clipboard unavailable in restricted contexts
            }
        });
    });

    // 4. Live Order Status Refresh via Fetch API
    const refreshBtn = document.getElementById('vk-refresh-order-btn');
    if (refreshBtn && window.fetch) {
        refreshBtn.addEventListener('click', async () => {
            const endpoint = refreshBtn.dataset.endpoint;
            if (!endpoint) return;
            refreshBtn.disabled = true;
            try {
                const res = await fetch(endpoint, { headers: { 'Accept': 'application/json' } });
                if (res.ok) {
                    const data = await res.json();
                    const statusBadge = document.getElementById('vk-live-order-status');
                    const paymentBadge = document.getElementById('vk-live-payment-status');
                    const deliveryBadge = document.getElementById('vk-live-delivery-status');
                    if (statusBadge && data.status) statusBadge.textContent = data.status.toUpperCase();
                    if (paymentBadge && data.payment_status) paymentBadge.textContent = data.payment_status.toUpperCase();
                    if (deliveryBadge && data.delivery_status) deliveryBadge.textContent = data.delivery_status.toUpperCase();
                    if (data.status === 'delivered') {
                        window.location.reload();
                    }
                }
            } finally {
                refreshBtn.disabled = false;
            }
        });
    }
});
