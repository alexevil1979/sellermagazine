document.addEventListener('DOMContentLoaded', () => {
    const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const isDesktopViewport = window.innerWidth >= 768;
    const body = document.body;
    const currentLocale = body?.dataset.locale || 'en';
    const catalogApiUrl = body?.dataset.catalogApi || '/api/v1/catalog';
    const productBaseUrl = body?.dataset.productBase || `/${currentLocale}/product`;
    const regionMatchLabel = body?.dataset.regionMatchLabel || 'Best match';

    // ------------------------------------------------------------------
    // 1. Header Language Switcher (preserves current path across /{locale}/...)
    // ------------------------------------------------------------------
    const langSelect = document.getElementById('vk-language-switcher');
    if (langSelect) {
        langSelect.addEventListener('change', (event) => {
            const targetLocale = event.target.value;
            const supported = (langSelect.dataset.locales || 'en,ru,zh,tr,fa,ar').split(',');
            const segments = window.location.pathname.split('/').filter(Boolean);

            if (segments.length > 0 && supported.includes(segments[0])) {
                segments[0] = targetLocale;
            } else {
                segments.unshift(targetLocale);
            }

            window.location.assign('/' + segments.join('/') + window.location.search);
        });
    }

    // ------------------------------------------------------------------
    // 2. Living Key Decryption Micro-Animation
    // ------------------------------------------------------------------
    const cipherChars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789#$%';
    const scrambleReveal = (el, targetText, durationMs = 420) => {
        if (!el || !targetText) return;
        if (prefersReducedMotion) {
            el.textContent = targetText;
            return;
        }
        if (el._vkScrambleTimer) {
            clearInterval(el._vkScrambleTimer);
        }
        const totalFrames = Math.max(8, Math.round(durationMs / 28));
        let frame = 0;

        el._vkScrambleTimer = setInterval(() => {
            frame++;
            const progress = frame / totalFrames;
            const revealedCount = Math.floor(progress * targetText.length);
            let output = '';
            for (let i = 0; i < targetText.length; i++) {
                const ch = targetText[i];
                if (i < revealedCount || ch === ' ' || ch === '-' || ch === '•' || ch === '/') {
                    output += ch;
                } else {
                    output += cipherChars[Math.floor(Math.random() * cipherChars.length)];
                }
            }
            el.textContent = output;
            if (frame >= totalFrames) {
                clearInterval(el._vkScrambleTimer);
                el.textContent = targetText;
            }
        }, 28);
    };

    // Hero Interactive Vault Token Card
    const heroVaultCard = document.getElementById('vk-hero-vault-card');
    const heroCipherText = document.getElementById('vk-hero-cipher-text');
    if (heroVaultCard && heroCipherText) {
        const encryptedText = heroCipherText.dataset.encrypted || heroCipherText.textContent.trim();
        const decryptedText = heroCipherText.dataset.decrypted || 'VKEY-PSN2-7X9K-VERIFIED';
        let isHovered = false;

        const decryptHero = () => {
            heroVaultCard.classList.add('is-decrypted');
            scrambleReveal(heroCipherText, decryptedText, 420);
        };
        const encryptHero = () => {
            heroVaultCard.classList.remove('is-decrypted');
            scrambleReveal(heroCipherText, encryptedText, 280);
        };

        heroVaultCard.addEventListener('pointerenter', (e) => {
            if (e.pointerType === 'mouse') {
                isHovered = true;
                decryptHero();
            }
        });
        heroVaultCard.addEventListener('pointerleave', (e) => {
            if (e.pointerType === 'mouse') {
                isHovered = false;
                encryptHero();
            }
        });
        heroVaultCard.addEventListener('click', () => {
            if (isHovered || !heroVaultCard.classList.contains('is-decrypted')) {
                decryptHero();
            } else {
                encryptHero();
            }
        });
        heroVaultCard.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                if (!heroVaultCard.classList.contains('is-decrypted')) {
                    decryptHero();
                } else {
                    encryptHero();
                }
            }
        });
    }

    // Trust Center Simulate Decryption Button
    const simDecryptBtn = document.getElementById('vk-sim-decrypt-btn');
    const trustPreview = document.getElementById('vk-trust-cipher-preview');
    if (simDecryptBtn && trustPreview) {
        let unlocked = false;
        simDecryptBtn.addEventListener('click', () => {
            unlocked = !unlocked;
            const target = unlocked
                ? (trustPreview.dataset.decrypted || 'UNLOCKED')
                : (trustPreview.dataset.encrypted || 'LOCKED');
            scrambleReveal(trustPreview, target, 480);
            trustPreview.classList.toggle('text-success', unlocked);
            trustPreview.classList.toggle('text-info', !unlocked);
        });
    }

    // ------------------------------------------------------------------
    // 3. Adaptive Spatial 3D Tilt & Cursor Spotlight
    // ------------------------------------------------------------------
    const initSpatialCards = (root = document) => {
        const spatialEls = root.querySelectorAll('.vk-card-spatial, [data-tilt]');
        spatialEls.forEach((card) => {
            if (card.dataset.vkTiltBound === '1') return;
            card.dataset.vkTiltBound = '1';

            const cipherEl = card.querySelector('.vk-cipher-strip');
            const originalCipher = cipherEl ? cipherEl.textContent.trim() : '';

            card.addEventListener('pointermove', (e) => {
                if (prefersReducedMotion || !isDesktopViewport || e.pointerType !== 'mouse') return;
                const rect = card.getBoundingClientRect();
                if (!rect.width || !rect.height) return;
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;

                card.style.setProperty('--mx', `${x}px`);
                card.style.setProperty('--my', `${y}px`);

                const rx = (((y / rect.height) - 0.5) * -5).toFixed(2);
                const ry = (((x / rect.width) - 0.5) * 5).toFixed(2);
                card.style.transform = `perspective(900px) rotateX(${rx}deg) rotateY(${ry}deg) translateY(-4px)`;
            });

            card.addEventListener('pointerenter', () => {
                if (cipherEl && cipherEl.dataset.decryptText) {
                    scrambleReveal(cipherEl, cipherEl.dataset.decryptText, 320);
                }
            });

            card.addEventListener('pointerleave', () => {
                card.style.transform = '';
                if (cipherEl && originalCipher) {
                    cipherEl.textContent = originalCipher;
                }
            });
        });
    };
    initSpatialCards();

    // ------------------------------------------------------------------
    // 4. Smart Region Personalization Layer
    // ------------------------------------------------------------------
    const detectUserRegion = () => {
        try {
            const tz = Intl.DateTimeFormat().resolvedOptions().timeZone || '';
            const tzMap = {
                'Europe/Istanbul': 'TR',
                'Europe/Moscow': 'RU',
                'Europe/Samara': 'RU',
                'Asia/Yekaterinburg': 'RU',
                'Europe/London': 'UK',
                'America/New_York': 'US',
                'America/Chicago': 'US',
                'America/Denver': 'US',
                'America/Los_Angeles': 'US',
                'Asia/Tokyo': 'JP',
                'Europe/Berlin': 'DE',
                'Europe/Paris': 'FR',
                'Europe/Madrid': 'ES',
                'Europe/Warsaw': 'PL',
                'Asia/Almaty': 'KZ',
                'Asia/Dubai': 'AE',
                'Asia/Kolkata': 'IN',
                'America/Sao_Paulo': 'BR',
            };
            if (tzMap[tz]) return tzMap[tz];
            if (tz.startsWith('America/')) return 'US';
            if (tz.startsWith('Europe/')) return 'EU';
        } catch (_) {
            // ignore Intl failure
        }

        const lang = (navigator.language || 'en').toLowerCase();
        if (lang.startsWith('tr')) return 'TR';
        if (lang.startsWith('ru')) return 'RU';
        if (lang.startsWith('ja')) return 'JP';
        if (lang.startsWith('de')) return 'DE';
        if (lang.startsWith('fr')) return 'FR';
        if (lang.startsWith('es')) return 'ES';
        if (lang.startsWith('pt-br')) return 'BR';
        return 'US';
    };

    const detectedRegion = detectUserRegion();

    const applySmartRegionBadges = (root = document) => {
        root.querySelectorAll('[data-region]').forEach((card) => {
            const prodRegion = (card.getAttribute('data-region') || '').toUpperCase();
            const badge = card.querySelector('[data-ai-match]');
            if (!badge) return;

            if (prodRegion === detectedRegion) {
                badge.textContent = `${regionMatchLabel} • 98%`;
                badge.classList.remove('d-none');
            } else if (prodRegion === 'GLOBAL') {
                badge.textContent = `${regionMatchLabel} • 95%`;
                badge.classList.remove('d-none');
            } else {
                badge.classList.add('d-none');
            }
        });
    };
    applySmartRegionBadges();

    // Homepage Region Assistant Pill
    const regionAssistant = document.getElementById('vk-region-assistant');
    if (regionAssistant) {
        const baseCatalogUrl = regionAssistant.dataset.catalogUrl || `/${currentLocale}/catalog`;
        const label = regionAssistant.dataset.label || 'Smart Region Match';
        regionAssistant.innerHTML = '';

        const wrap = document.createElement('div');
        wrap.className = 'd-flex align-items-center justify-content-between flex-wrap gap-2';

        const left = document.createElement('div');
        left.className = 'small d-flex align-items-center gap-2';
        const icon = document.createElement('i');
        icon.className = 'bi bi-stars text-warning';
        const txt = document.createElement('span');
        txt.textContent = `${label}: `;
        const regBadge = document.createElement('strong');
        regBadge.className = 'vk-mono text-info text-nowrap';
        regBadge.textContent = `${detectedRegion} / Global`;
        left.append(icon, txt, regBadge);

        const cta = document.createElement('a');
        cta.href = `${baseCatalogUrl}?region=${encodeURIComponent(detectedRegion)}`;
        cta.className = 'btn btn-sm btn-outline-info vk-mono text-nowrap';
        cta.textContent = document.documentElement.dir === 'rtl' ? `${detectedRegion} ←` : `${detectedRegion} →`;

        wrap.append(left, cta);
        regionAssistant.appendChild(wrap);
        regionAssistant.classList.remove('d-none');
    }

    // Product Page Compatibility Notice
    const productRegionCheck = document.getElementById('vk-product-region-check');
    if (productRegionCheck) {
        const pRegion = (productRegionCheck.dataset.productRegion || '').toUpperCase();
        const matchLabel = productRegionCheck.dataset.matchLabel || 'Best match';
        if (pRegion === 'GLOBAL' || pRegion === detectedRegion) {
            productRegionCheck.className = 'alert alert-success bg-success bg-opacity-10 border-success border-opacity-25 text-success-emphasis py-2 px-3 small mb-3';
            productRegionCheck.textContent = `${matchLabel}: ${pRegion} • 98%`;
            productRegionCheck.classList.remove('d-none');
        }
    }

    // Broken external image fallback (product cards & product hero)
    const initImageFallbacks = (root = document) => {
        const replaceWithIcon = (img) => {
            const parent = img.parentElement;
            if (!parent) return;
            const iconClass = img.dataset.fallbackIcon || 'bi-controller';
            const icon = document.createElement('i');
            icon.className = `bi ${iconClass} fs-1 text-info opacity-75`;
            img.replaceWith(icon);
        };

        const handleFail = (img) => {
            const fallbackLogo = (img.dataset.fallbackLogo || '').trim();
            if (fallbackLogo && img.dataset.fallbackTried !== '1' && img.src !== fallbackLogo) {
                img.dataset.fallbackTried = '1';
                img.src = fallbackLogo;
                return;
            }
            replaceWithIcon(img);
        };

        root.querySelectorAll('.vk-product-thumb img, .vk-product-hero-img').forEach((img) => {
            if (img.dataset.vkFallbackBound === '1') return;
            img.dataset.vkFallbackBound = '1';
            img.addEventListener('error', () => handleFail(img));
            if (img.complete && img.naturalWidth === 0) {
                handleFail(img);
            }
        });
    };
    initImageFallbacks();

    // Catalog Header Quick Region Pill
    const catalogRegionPill = document.getElementById('vk-catalog-region-pill');
    const catalogForm = document.getElementById('vk-catalog-filter-form');
    if (catalogRegionPill && catalogForm) {
        const triggerRegionFilter = () => {
            const regionSelect = catalogForm.querySelector('select[name="region"]');
            if (regionSelect) {
                const optionExists = Array.from(regionSelect.options).some((o) => o.value === detectedRegion);
                if (optionExists) {
                    regionSelect.value = detectedRegion;
                    regionSelect.dispatchEvent(new Event('change'));
                }
            }
        };

        if (catalogRegionPill.tagName === 'BUTTON') {
            catalogRegionPill.textContent = `${regionMatchLabel}: ${detectedRegion}`;
            catalogRegionPill.addEventListener('click', triggerRegionFilter);
        } else {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn btn-sm vk-btn-glass vk-mono';
            btn.textContent = `${regionMatchLabel}: ${detectedRegion}`;
            btn.addEventListener('click', triggerRegionFilter);
            catalogRegionPill.appendChild(btn);
        }
        catalogRegionPill.classList.remove('d-none');
    }

    // ------------------------------------------------------------------
    // 5. AJAX / Fetch API Catalog Filter Enhancement
    // ------------------------------------------------------------------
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
                    const countBadge = document.getElementById('vk-catalog-count-badge');
                    if (countBadge && typeof data.total === 'number' && countBadge.dataset.template) {
                        countBadge.textContent = countBadge.dataset.template.replace('__COUNT__', String(data.total));
                    }
                    initSpatialCards(catalogGrid);
                    applySmartRegionBadges(catalogGrid);
                    initImageFallbacks(catalogGrid);
                    observeReveals(catalogGrid);
                }
            } catch (_) {
                // Fallback silently; regular form submit still works.
            }
        };

        catalogForm.querySelectorAll('select, input[type="checkbox"]').forEach((el) => {
            el.addEventListener('change', submitAsync);
        });
    }

    // ------------------------------------------------------------------
    // 6. Predictive Command Search (Ctrl+K / Cmd+K + Modal)
    // ------------------------------------------------------------------
    const cmdModalEl = document.getElementById('vkCommandSearchModal');
    const cmdInput = document.getElementById('vk-cmd-search-input');
    const cmdResults = document.getElementById('vk-cmd-search-results');

    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            if (cmdModalEl && window.bootstrap) {
                e.preventDefault();
                window.bootstrap.Modal.getOrCreateInstance(cmdModalEl).show();
            }
        }
    });

    if (cmdModalEl && cmdInput && cmdResults) {
        cmdModalEl.addEventListener('shown.bs.modal', () => {
            cmdInput.focus();
        });

        let debounceTimer = null;
        cmdInput.addEventListener('input', () => {
            clearTimeout(debounceTimer);
            const q = cmdInput.value.trim();
            if (q.length < 2) {
                cmdResults.innerHTML = '';
                return;
            }
            debounceTimer = setTimeout(async () => {
                try {
                    const url = `${catalogApiUrl}?locale=${encodeURIComponent(currentLocale)}&q=${encodeURIComponent(q)}&limit=8`;
                    const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const json = await res.json();
                    const items = Array.isArray(json.data) ? json.data : [];

                    cmdResults.innerHTML = '';
                    if (items.length === 0) {
                        const empty = document.createElement('div');
                        empty.className = 'small vk-text-muted text-center py-3';
                        empty.textContent = '0 results';
                        cmdResults.appendChild(empty);
                        return;
                    }

                    items.forEach((item) => {
                        const link = document.createElement('a');
                        link.className = 'vk-cmd-result';
                        link.href = `${productBaseUrl}/${encodeURIComponent(item.slug)}`;

                        const left = document.createElement('div');
                        left.className = 'd-flex align-items-center gap-2 min-w-0';
                        if (item.image_url) {
                            const img = document.createElement('img');
                            img.src = item.image_url;
                            img.alt = '';
                            left.appendChild(img);
                        }
                        const info = document.createElement('div');
                        info.className = 'min-w-0';
                        const title = document.createElement('div');
                        title.className = 'fw-semibold text-truncate';
                        title.textContent = item.name || item.sku;
                        const sub = document.createElement('div');
                        sub.className = 'small vk-text-muted vk-mono';
                        sub.textContent = `${item.region || 'Global'} • ${item.category_name || ''}`;
                        info.append(title, sub);
                        left.appendChild(info);

                        const price = document.createElement('span');
                        price.className = 'vk-price vk-mono flex-shrink-0';
                        price.textContent = `$${item.price_usd} USD`;

                        link.append(left, price);
                        cmdResults.appendChild(link);
                    });
                } catch (_) {
                    // ignore search error
                }
            }, 220);
        });
    }

    // ------------------------------------------------------------------
    // 7. Expandable Brands Grid, Interactive Journey & FAQ Search
    // ------------------------------------------------------------------
    const toggleBrandsBtn = document.getElementById('vk-toggle-brands-btn');
    if (toggleBrandsBtn) {
        let expanded = false;
        toggleBrandsBtn.addEventListener('click', () => {
            expanded = !expanded;
            document.querySelectorAll('.vk-extra-brand').forEach((el) => {
                el.classList.toggle('d-none', !expanded);
            });
            toggleBrandsBtn.textContent = expanded
                ? (toggleBrandsBtn.dataset.hideText || 'Collapse')
                : (toggleBrandsBtn.dataset.showText || 'Show all');
        });
    }

    const journeyFill = document.getElementById('vk-journey-fill');
    const journeySteps = document.querySelectorAll('.vk-journey-step');
    if (journeyFill && journeySteps.length > 0) {
        journeySteps.forEach((step) => {
            const activate = () => {
                const idx = parseInt(step.dataset.stepIndex || '1', 10);
                journeySteps.forEach((s) => s.classList.remove('is-active'));
                step.classList.add('is-active');
                journeyFill.style.width = `${Math.min(100, idx * 25)}%`;
            };
            step.addEventListener('mouseenter', activate);
            step.addEventListener('click', activate);
        });
    }

    const faqSearch = document.getElementById('vk-faq-search');
    if (faqSearch) {
        faqSearch.addEventListener('input', () => {
            const term = faqSearch.value.trim().toLowerCase();
            document.querySelectorAll('.vk-faq-row').forEach((row) => {
                const matches = term === '' || row.textContent.toLowerCase().includes(term);
                row.classList.toggle('d-none', !matches);
            });
        });
    }

    // ------------------------------------------------------------------
    // 8. Checkout Live USD Calculation & Biometric Confirmation Feedback
    // ------------------------------------------------------------------
    const qtyInput = document.getElementById('vk-checkout-qty');
    const totalEl = document.getElementById('vk-checkout-total');
    if (qtyInput && totalEl) {
        const unitPrice = parseFloat(totalEl.dataset.unitPrice || '0');
        const minQty = parseInt(qtyInput.min || '1', 10) || 1;
        const maxQty = parseInt(qtyInput.max || '999', 10) || 999;
        const updateTotal = (clampInputValue = false) => {
            const parsed = parseInt(qtyInput.value || String(minQty), 10) || minQty;
            const qty = Math.min(maxQty, Math.max(minQty, parsed));
            if (clampInputValue && String(qty) !== String(qtyInput.value)) {
                qtyInput.value = String(qty);
            }
            totalEl.textContent = `$${(unitPrice * qty).toFixed(2)} USD`;
        };
        qtyInput.addEventListener('input', () => updateTotal(false));
        qtyInput.addEventListener('change', () => updateTotal(true));
    }

    const checkoutForm = document.getElementById('vk-checkout-form');
    const checkoutSubmit = document.getElementById('vk-checkout-submit');
    if (checkoutForm && checkoutSubmit) {
        checkoutSubmit.dataset.originalHtml = checkoutSubmit.innerHTML;
        checkoutForm.addEventListener('submit', () => {
            const label = checkoutForm.dataset.encryptingLabel || 'Encrypting...';
            checkoutSubmit.disabled = true;
            checkoutSubmit.textContent = label;
        });
        window.addEventListener('pageshow', () => {
            if (checkoutSubmit.disabled && checkoutSubmit.dataset.originalHtml) {
                checkoutSubmit.disabled = false;
                checkoutSubmit.innerHTML = checkoutSubmit.dataset.originalHtml;
            }
        });
    }

    // ------------------------------------------------------------------
    // 9. Copy-to-clipboard & Live Order Status Refresh (Existing Core)
    // ------------------------------------------------------------------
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

    // ------------------------------------------------------------------
    // 10. Progressive Scroll Reveals
    // ------------------------------------------------------------------
    const observeReveals = (root = document) => {
        if (prefersReducedMotion || !('IntersectionObserver' in window)) return;
        const els = Array.from(root.querySelectorAll('.vk-reveal')).filter((el) => {
            const rect = el.getBoundingClientRect();
            return rect.top > window.innerHeight * 0.95;
        });
        if (els.length === 0) return;

        const observer = new IntersectionObserver((entries, obs) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    obs.unobserve(entry.target);
                }
            });
        }, { rootMargin: '0px 0px 140px 0px', threshold: 0.01 });

        els.forEach((el) => {
            el.classList.add('vk-reveal-pending');
            observer.observe(el);
        });
    };
    observeReveals();

    // ------------------------------------------------------------------
    // 11. Ambient Quantum Particle Field (Lightweight Canvas, Reduced-Motion Safe)
    // ------------------------------------------------------------------
    const canvas = document.getElementById('vk-particle-canvas');
    if (canvas && !prefersReducedMotion && isDesktopViewport) {
        const ctx = canvas.getContext('2d');
        if (ctx) {
            let w = (canvas.width = window.innerWidth);
            let h = (canvas.height = window.innerHeight);
            let mouseX = -9999;
            let mouseY = -9999;
            let rafId = null;

            const particleCount = Math.min(38, Math.max(18, Math.floor(w / 42)));
            const particles = Array.from({ length: particleCount }, (_, i) => ({
                x: Math.random() * w,
                y: Math.random() * h,
                vx: (Math.random() - 0.5) * 0.28,
                vy: (Math.random() - 0.5) * 0.28,
                r: 1.1 + Math.random() * 1.4,
                color: i % 3 === 0 ? 'rgba(139, 92, 255, 0.42)' : 'rgba(0, 240, 255, 0.38)',
            }));

            window.addEventListener('resize', () => {
                w = canvas.width = window.innerWidth;
                h = canvas.height = window.innerHeight;
            });

            window.addEventListener('pointermove', (e) => {
                mouseX = e.clientX;
                mouseY = e.clientY;
            }, { passive: true });

            const tick = () => {
                if (!document.hidden) {
                    ctx.clearRect(0, 0, w, h);
                    for (const p of particles) {
                        const dx = p.x - mouseX;
                        const dy = p.y - mouseY;
                        const dist = Math.hypot(dx, dy);
                        if (dist > 0 && dist < 110) {
                            const force = (110 - dist) / 110;
                            p.x += (dx / dist) * force * 0.65;
                            p.y += (dy / dist) * force * 0.65;
                        }

                        p.x += p.vx;
                        p.y += p.vy;
                        if (p.x < 0) p.x = w;
                        if (p.x > w) p.x = 0;
                        if (p.y < 0) p.y = h;
                        if (p.y > h) p.y = 0;

                        ctx.beginPath();
                        ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
                        ctx.fillStyle = p.color;
                        ctx.fill();
                    }
                }
                rafId = window.requestAnimationFrame(tick);
            };

            rafId = window.requestAnimationFrame(tick);
        }
    }
});
