(function () {
    const CACHE_TTL_MS = 20000;
    const FLIP_DURATION_MS = 330;
    const KATALOG_PER_PAGE = 12;

    const pageCache = new Map();
    let bound = false;
    let activeController = null;
    let swapToken = 0;
    let searchInputTimer = null;

    function prefersReducedMotion() {
        return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function normalizeUrl(rawUrl) {
        try {
            const u = new URL(rawUrl, window.location.href);
            return u.pathname + u.search;
        } catch (e) {
            return rawUrl;
        }
    }

    function getCachedHtml(url) {
        const key = normalizeUrl(url);
        const entry = pageCache.get(key);
        if (!entry) return null;
        if (Date.now() - entry.ts > CACHE_TTL_MS) {
            pageCache.delete(key);
            return null;
        }
        return entry.html;
    }

    function setCachedHtml(url, html) {
        const key = normalizeUrl(url);
        if (pageCache.size >= 25) {
            const firstKey = pageCache.keys().next().value;
            if (firstKey) pageCache.delete(firstKey);
        }
        pageCache.set(key, { html: html, ts: Date.now() });
    }

    function fetchPageHtml(url, signal) {
        const cached = getCachedHtml(url);
        if (cached) {
            return Promise.resolve(cached);
        }
        return fetch(url, {
            method: 'GET',
            signal: signal,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                Accept: 'text/html',
            },
        }).then(function (res) {
            if (!res.ok) throw new Error('HTTP ' + res.status);
            return res.text().then(function (html) {
                setCachedHtml(url, html);
                return html;
            });
        });
    }

    function measureItemRect(track, item) {
        const mode = track.getAttribute('data-liquid-mode') || 'pill';
        let left;
        let top;
        let width;
        let height;

        if (item.offsetParent === track) {
            left = item.offsetLeft;
            top = item.offsetTop;
            width = item.offsetWidth;
            height = item.offsetHeight;
        } else {
            const trackRect = track.getBoundingClientRect();
            const itemRect = item.getBoundingClientRect();
            left = itemRect.left - trackRect.left + track.scrollLeft;
            top = itemRect.top - trackRect.top + track.scrollTop;
            width = itemRect.width;
            height = itemRect.height;
        }

        if (mode === 'underline') {
            return {
                left: left,
                top: track.clientHeight - 2.5,
                width: width,
                height: 2.5,
            };
        }

        return {
            left: left,
            top: top,
            width: width,
            height: height,
        };
    }

    function positionTrackGlider(track, targetItem, animate) {
        const glider = track.querySelector('[data-liquid-glider]');
        if (!glider) return;
        const item =
            targetItem ||
            track.querySelector('[data-liquid-item][data-active="1"]') ||
            track.querySelector('[data-liquid-item]');
        if (!item) return;

        const rect = measureItemRect(track, item);
        if (!animate) {
            glider.style.transition = 'none';
        }
        glider.style.width = Math.max(0, rect.width).toFixed(2) + 'px';
        glider.style.height = Math.max(2, rect.height).toFixed(2) + 'px';
        glider.style.transform =
            'translate3d(' + rect.left.toFixed(2) + 'px, ' + rect.top.toFixed(2) + 'px, 0)';
        track.classList.add('is-liquid-ready');

        if (!animate) {
            void glider.offsetWidth;
            glider.style.transition = '';
        }

        if (
            track.getAttribute('data-liquid-mode') === 'underline' &&
            typeof item.scrollIntoView === 'function' &&
            track.scrollWidth > track.clientWidth
        ) {
            item.scrollIntoView({
                block: 'nearest',
                inline: 'center',
                behavior: animate ? 'smooth' : 'auto',
            });
        }
    }

    function positionHoverGlider(track, item) {
        const hoverGlider = track ? track.querySelector('[data-liquid-hover-glider]') : null;
        if (!hoverGlider) return;

        if (!item || item.getAttribute('data-active') === '1' || prefersReducedMotion()) {
            hoverGlider.style.opacity = '0';
            return;
        }

        const rect = measureItemRect(track, item);
        hoverGlider.style.width = Math.max(0, rect.width).toFixed(2) + 'px';
        hoverGlider.style.height = Math.max(0, rect.height).toFixed(2) + 'px';
        hoverGlider.style.transform =
            'translate3d(' + rect.left.toFixed(2) + 'px, ' + (rect.top - 3).toFixed(2) + 'px, 0)';
        hoverGlider.style.opacity = '1';
    }

    function setTrackActiveByKey(group, key) {
        document
            .querySelectorAll('[data-liquid-track][data-liquid-group="' + group + '"]')
            .forEach(function (track) {
                let matched = null;
                track.querySelectorAll('[data-liquid-item]').forEach(function (item) {
                    const isMatch = item.getAttribute('data-liquid-key') === key;
                    item.setAttribute('data-active', isMatch ? '1' : '0');
                    if (isMatch) matched = item;
                });
                positionHoverGlider(track, null);
                if (matched) {
                    positionTrackGlider(track, matched, !prefersReducedMotion());
                }
            });
    }

    function syncTrackLinksFromDoc(group, doc) {
        document
            .querySelectorAll('[data-liquid-track][data-liquid-group="' + group + '"]')
            .forEach(function (liveTrack) {
                const trackName = liveTrack.getAttribute('data-liquid-track');
                const incomingTrack = doc.querySelector(
                    '[data-liquid-track="' + trackName + '"]'
                );
                if (!incomingTrack) return;

                let activeItem = null;
                liveTrack.querySelectorAll('[data-liquid-item]').forEach(function (liveItem) {
                    const key = liveItem.getAttribute('data-liquid-key');
                    const incomingItem = incomingTrack.querySelector(
                        '[data-liquid-item][data-liquid-key="' + CSS.escape(key) + '"]'
                    );
                    if (!incomingItem) return;

                    const href = incomingItem.getAttribute('href');
                    if (href) liveItem.setAttribute('href', href);

                    const isActive = incomingItem.getAttribute('data-active') === '1';
                    liveItem.setAttribute('data-active', isActive ? '1' : '0');
                    if (isActive) activeItem = liveItem;

                    const liveBadge = liveItem.querySelector('.lp-tab-badge');
                    const incomingBadge = incomingItem.querySelector('.lp-tab-badge');
                    if (liveBadge && incomingBadge) {
                        liveBadge.textContent = incomingBadge.textContent;
                    }
                });

                if (activeItem) {
                    positionTrackGlider(liveTrack, activeItem, !prefersReducedMotion());
                }
            });
    }

    function syncRegionsFromDoc(group, doc) {
        document
            .querySelectorAll('[data-liquid-sync][data-liquid-group="' + group + '"]')
            .forEach(function (liveEl) {
                const syncKey = liveEl.getAttribute('data-liquid-sync');
                const incomingEl = doc.querySelector('[data-liquid-sync="' + syncKey + '"]');
                if (incomingEl) {
                    liveEl.innerHTML = incomingEl.innerHTML;
                }
            });
    }

    function syncFormControlsFromUrl(group, url) {
        const parsedUrl = new URL(url, window.location.href);
        document
            .querySelectorAll('form[data-liquid-form="' + group + '"]')
            .forEach(function (form) {
                const qInput = form.querySelector('input[name="q"]');
                if (qInput && document.activeElement !== qInput) {
                    qInput.value = parsedUrl.searchParams.get('q') || '';
                }
                const ketVal = parsedUrl.searchParams.get('ketersediaan') || 'semua';
                form.querySelectorAll('input[name="ketersediaan"]').forEach(function (radio) {
                    radio.checked = radio.value === ketVal;
                });
                const sortSelect = form.querySelector('select[name="sort"]');
                if (sortSelect) {
                    const nextSort = parsedUrl.searchParams.get('sort') || 'nama_asc';
                    if (sortSelect.value !== nextSort) {
                        sortSelect.value = nextSort;
                        sortSelect.dispatchEvent(
                            new CustomEvent('lp:dropdown-sync', { bubbles: false })
                        );
                    }
                }
            });
    }

    function captureFlipRects(resultsEl) {
        const map = new Map();
        resultsEl.querySelectorAll('[data-flip-id]').forEach(function (el) {
            const id = el.getAttribute('data-flip-id');
            if (id) map.set(id, el.getBoundingClientRect());
        });
        return map;
    }

    function playFlipShuffle(resultsEl, oldRects) {
        const flipEls = Array.from(resultsEl.querySelectorAll('[data-flip-id]'));
        const allCards = resultsEl.querySelectorAll(
            '.lp-card, .lp-card-lg, .lp-panel-lg, article, tbody tr'
        );
        allCards.forEach(function (el) {
            el.classList.remove('lp-reveal', 'is-visible');
            el.classList.add('lp-revealed');
        });

        if (prefersReducedMotion()) return;

        const movements = [];
        let enterCount = 0;

        flipEls.forEach(function (el) {
            const id = el.getAttribute('data-flip-id');
            const prev = id ? oldRects.get(id) : null;
            if (!prev) {
                const delay = Math.min(enterCount * 22, 132);
                enterCount++;
                el.style.setProperty('--lp-flip-delay', delay + 'ms');
                el.classList.add('lp-flip-enter');
                window.setTimeout(function () {
                    el.classList.remove('lp-flip-enter');
                    el.style.removeProperty('--lp-flip-delay');
                }, 260 + delay);
                return;
            }

            const next = el.getBoundingClientRect();
            const dx = prev.left - next.left;
            const dy = prev.top - next.top;
            if (Math.abs(dx) >= 1 || Math.abs(dy) >= 1) {
                movements.push({ el: el, dx: dx, dy: dy });
            }
        });

        if (movements.length === 0) return;

        movements.forEach(function (m) {
            m.el.style.transition = 'none';
            m.el.style.transform =
                'translate3d(' + m.dx.toFixed(1) + 'px, ' + m.dy.toFixed(1) + 'px, 0)';
        });

        void resultsEl.offsetWidth;

        movements.forEach(function (m) {
            m.el.style.transition =
                'transform ' + FLIP_DURATION_MS + 'ms cubic-bezier(0.22, 1, 0.36, 1)';
            m.el.style.transform = 'translate3d(0, 0, 0)';
            window.setTimeout(function () {
                m.el.style.transition = '';
                m.el.style.transform = '';
            }, FLIP_DURATION_MS + 25);
        });
    }

    function buildKatalogUrl(basePath, params) {
        const sp = new URLSearchParams();
        if (params.kategori && params.kategori !== 'all') sp.set('kategori', params.kategori);
        if (params.ketersediaan && params.ketersediaan !== 'semua') {
            sp.set('ketersediaan', params.ketersediaan);
        }
        if (params.q) sp.set('q', params.q);
        if (params.sort && params.sort !== 'nama_asc') sp.set('sort', params.sort);
        if (params.page && params.page > 1) sp.set('page', String(params.page));
        const qs = sp.toString();
        return basePath + (qs ? '?' + qs : '');
    }

    function buildPaginationHtml(basePath, state, total, currentPage, lastPage) {
        if (lastPage <= 1) return '';
        const from = (currentPage - 1) * KATALOG_PER_PAGE + 1;
        const to = Math.min(total, currentPage * KATALOG_PER_PAGE);

        let pagesHtml = '';
        for (let p = 1; p <= lastPage; p++) {
            if (p === currentPage) {
                pagesHtml +=
                    '<span aria-current="page" class="inline-flex items-center justify-center min-w-[34px] h-9 px-2.5 rounded-lg bg-[#2563EB] text-white text-xs font-bold shadow-sm">' +
                    p +
                    '</span>';
            } else {
                const href = buildKatalogUrl(basePath, Object.assign({}, state, { page: p }));
                pagesHtml +=
                    '<a href="' +
                    escapeHtml(href) +
                    '" class="inline-flex items-center justify-center min-w-[34px] h-9 px-2.5 rounded-lg border border-[#E5E7EB] bg-white text-xs font-semibold text-[#1F2937] hover:border-[#2563EB] hover:text-[#2563EB] transition">' +
                    p +
                    '</a>';
            }
        }

        const prevHtml =
            currentPage <= 1
                ? '<span aria-disabled="true" class="inline-flex items-center justify-center h-9 px-3 rounded-lg border border-[#E5E7EB] bg-[#F7F7F8] text-xs font-medium text-[#9CA3AF] cursor-not-allowed">Prev</span>'
                : '<a href="' +
                  escapeHtml(
                      buildKatalogUrl(basePath, Object.assign({}, state, { page: currentPage - 1 }))
                  ) +
                  '" rel="prev" class="inline-flex items-center justify-center h-9 px-3 rounded-lg border border-[#E5E7EB] bg-white text-xs font-semibold text-[#1F2937] hover:border-[#2563EB] hover:text-[#2563EB] transition">Prev</a>';

        const nextHtml =
            currentPage >= lastPage
                ? '<span aria-disabled="true" class="inline-flex items-center justify-center h-9 px-3 rounded-lg border border-[#E5E7EB] bg-[#F7F7F8] text-xs font-medium text-[#9CA3AF] cursor-not-allowed">Next</span>'
                : '<a href="' +
                  escapeHtml(
                      buildKatalogUrl(basePath, Object.assign({}, state, { page: currentPage + 1 }))
                  ) +
                  '" rel="next" class="inline-flex items-center justify-center h-9 px-3 rounded-lg border border-[#E5E7EB] bg-white text-xs font-semibold text-[#1F2937] hover:border-[#2563EB] hover:text-[#2563EB] transition">Next</a>';

        return (
            '<div class="mt-6"><nav role="navigation" aria-label="Navigasi Halaman" class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">' +
            '<p class="text-xs text-[#6B7280]">Menampilkan <span class="font-semibold text-[#1F2937]">' +
            from +
            '</span> &ndash; <span class="font-semibold text-[#1F2937]">' +
            to +
            '</span> dari <span class="font-semibold text-[#1F2937]">' +
            total +
            '</span> data</p>' +
            '<div class="flex flex-wrap items-center gap-1">' +
            prevHtml +
            pagesHtml +
            nextHtml +
            '</div></nav></div>'
        );
    }

    function performInstantKatalogSwap(url, pushHistory) {
        const resultsEl = document.querySelector('[data-liquid-results="katalog"]');
        const poolTpl = document.getElementById('katalog-all-cards');
        const gridEl = resultsEl ? resultsEl.querySelector('[data-katalog-grid]') : null;
        if (!resultsEl || !poolTpl || !poolTpl.content || !gridEl) return false;

        const basePath =
            resultsEl.getAttribute('data-katalog-base-url') ||
            new URL(window.location.href).pathname;
        const parsed = new URL(url, window.location.href);
        const kategori = parsed.searchParams.get('kategori') || 'all';
        const ketersediaan = parsed.searchParams.get('ketersediaan') || 'semua';
        const sort = parsed.searchParams.get('sort') || 'nama_asc';
        const q = (parsed.searchParams.get('q') || '').trim();
        const qLower = q.toLowerCase();
        const rawPage = parseInt(parsed.searchParams.get('page') || '1', 10);

        const state = {
            kategori: kategori,
            ketersediaan: ketersediaan,
            sort: sort,
            q: q,
        };

        const poolCards = Array.from(poolTpl.content.querySelectorAll('[data-flip-id]'));
        const filtered = poolCards.filter(function (card) {
            if (kategori !== 'all' && card.getAttribute('data-kat-id') !== kategori) {
                return false;
            }
            if (ketersediaan === 'tersedia') {
                const stok = parseInt(card.getAttribute('data-stok') || '0', 10) || 0;
                if (stok <= 0) return false;
            }
            if (qLower !== '') {
                const nama = card.getAttribute('data-nama') || '';
                if (!nama.includes(qLower)) return false;
            }
            return true;
        });

        filtered.sort(function (a, b) {
            const aNama = a.getAttribute('data-nama') || '';
            const bNama = b.getAttribute('data-nama') || '';
            const aStok = parseInt(a.getAttribute('data-stok') || '0', 10) || 0;
            const bStok = parseInt(b.getAttribute('data-stok') || '0', 10) || 0;

            if (sort === 'nama_desc') {
                return bNama.localeCompare(aNama);
            }
            if (sort === 'stok_desc') {
                return bStok - aStok || aNama.localeCompare(bNama);
            }
            return aNama.localeCompare(bNama);
        });

        const total = filtered.length;
        const lastPage = Math.max(1, Math.ceil(total / KATALOG_PER_PAGE));
        const currentPage = Math.min(Math.max(1, Number.isNaN(rawPage) ? 1 : rawPage), lastPage);
        const startIdx = (currentPage - 1) * KATALOG_PER_PAGE;
        const pageItems = filtered.slice(startIdx, startIdx + KATALOG_PER_PAGE);

        // FIRST: snapshot live card rects right before mutating grid
        const oldRects = captureFlipRects(resultsEl);
        const liveById = new Map();
        gridEl.querySelectorAll('[data-flip-id]').forEach(function (el) {
            const id = el.getAttribute('data-flip-id');
            if (id) liveById.set(id, el);
        });

        // Update top & side category active markers + href query params
        setTrackActiveByKey('katalog', kategori);
        document
            .querySelectorAll('[data-liquid-track][data-liquid-group="katalog"] [data-liquid-item]')
            .forEach(function (link) {
                const key = link.getAttribute('data-liquid-key') || 'all';
                link.setAttribute(
                    'href',
                    buildKatalogUrl(basePath, Object.assign({}, state, { kategori: key }))
                );
            });

        // Update heading & count
        const headingWrap = document.querySelector('[data-liquid-sync="katalog-heading"]');
        if (headingWrap) {
            let katTitle = 'Semua Peralatan Lab';
            if (kategori !== 'all') {
                const activeCard = document.querySelector(
                    '#katalog-top-track [data-liquid-key="' + CSS.escape(kategori) + '"] p.font-semibold'
                );
                if (activeCard) katTitle = activeCard.textContent.trim();
            }
            headingWrap.innerHTML =
                '<h2 class="text-base font-bold text-[#1F2937]">' +
                escapeHtml(katTitle) +
                '</h2>' +
                '<p class="text-xs text-[#6B7280] mt-0.5">Menampilkan ' +
                total +
                ' alat' +
                (q !== ''
                    ? ' untuk pencarian "<span class="font-semibold text-[#1F2937]">' +
                      escapeHtml(q) +
                      '</span>"'
                    : '') +
                '</p>';
        }

        // Update top Reset link
        const resetWrap = document.querySelector('[data-liquid-sync="katalog-reset-top"]');
        if (resetWrap) {
            const hasFilter =
                kategori !== 'all' || ketersediaan !== 'semua' || q !== '' || sort !== 'nama_asc';
            resetWrap.innerHTML = hasFilter
                ? '<a href="' +
                  escapeHtml(basePath) +
                  '" data-liquid-link="katalog" class="text-xs font-semibold text-[#2563EB] hover:text-[#1D4ED8] transition">Reset</a>'
                : '';
        }

        // Sync hidden form inputs
        const stockHiddens = document.querySelector('[data-liquid-sync="katalog-stock-hiddens"]');
        if (stockHiddens) {
            stockHiddens.innerHTML =
                (kategori !== 'all'
                    ? '<input type="hidden" name="kategori" value="' + escapeHtml(kategori) + '">'
                    : '') +
                (q !== ''
                    ? '<input type="hidden" name="q" value="' + escapeHtml(q) + '">'
                    : '') +
                (sort !== 'nama_asc'
                    ? '<input type="hidden" name="sort" value="' + escapeHtml(sort) + '">'
                    : '');
        }
        const formHiddens = document.querySelector('[data-liquid-sync="katalog-form-hiddens"]');
        if (formHiddens) {
            formHiddens.innerHTML =
                (kategori !== 'all'
                    ? '<input type="hidden" name="kategori" value="' + escapeHtml(kategori) + '">'
                    : '') +
                (ketersediaan !== 'semua'
                    ? '<input type="hidden" name="ketersediaan" value="' +
                      escapeHtml(ketersediaan) +
                      '">'
                    : '');
        }

        const canonicalUrl = buildKatalogUrl(
            basePath,
            Object.assign({}, state, { page: currentPage })
        );
        syncFormControlsFromUrl('katalog', canonicalUrl);

        // Swap grid items reusing surviving live DOM elements (zero image flicker)
        const frag = document.createDocumentFragment();
        if (pageItems.length === 0) {
            const emptyTpl = document.getElementById('katalog-empty-tpl');
            if (emptyTpl && emptyTpl.content) {
                frag.appendChild(emptyTpl.content.cloneNode(true));
            }
        } else {
            pageItems.forEach(function (poolCard) {
                const flipId = poolCard.getAttribute('data-flip-id');
                const existing = flipId ? liveById.get(flipId) : null;
                let node;
                if (existing) {
                    existing.style.transition = '';
                    existing.style.transform = '';
                    node = existing;
                } else {
                    node = poolCard.cloneNode(true);
                }
                frag.appendChild(node);
            });
        }

        gridEl.innerHTML = '';
        gridEl.appendChild(frag);

        // Remove old pagination & render updated pagination
        const existingPag = resultsEl.querySelector('[data-katalog-pagination]');
        if (existingPag) existingPag.remove();
        const pagHtml = buildPaginationHtml(basePath, state, total, currentPage, lastPage);
        if (pagHtml) {
            const pagWrap = document.createElement('div');
            pagWrap.setAttribute('data-katalog-pagination', '');
            pagWrap.innerHTML = pagHtml;
            resultsEl.appendChild(pagWrap);
        }

        playFlipShuffle(resultsEl, oldRects);

        if (pushHistory) {
            window.history.pushState(
                { lpLiquidGroup: 'katalog', lpLiquidUrl: canonicalUrl },
                '',
                canonicalUrl
            );
        }

        return true;
    }

    function performFlipSwap(group, url, clickedItem, pushHistory) {
        if (group === 'katalog' && performInstantKatalogSwap(url, pushHistory)) {
            return;
        }

        const resultsEl = document.querySelector('[data-liquid-results="' + group + '"]');
        if (!resultsEl) {
            window.location.assign(url);
            return;
        }

        if (activeController) {
            activeController.abort();
        }
        activeController = new AbortController();
        const myToken = ++swapToken;

        if (clickedItem && clickedItem.hasAttribute('data-liquid-key')) {
            setTrackActiveByKey(group, clickedItem.getAttribute('data-liquid-key'));
        }

        fetchPageHtml(url, activeController.signal)
            .then(function (html) {
                if (myToken !== swapToken) return;
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const incomingResults = doc.querySelector(
                    '[data-liquid-results="' + group + '"]'
                );
                if (!incomingResults) {
                    window.location.assign(url);
                    return;
                }

                const oldRects = captureFlipRects(resultsEl);

                syncTrackLinksFromDoc(group, doc);
                syncRegionsFromDoc(group, doc);
                syncFormControlsFromUrl(group, url);

                resultsEl.innerHTML = incomingResults.innerHTML;
                playFlipShuffle(resultsEl, oldRects);

                if (pushHistory) {
                    window.history.pushState(
                        { lpLiquidGroup: group, lpLiquidUrl: url },
                        '',
                        url
                    );
                }
            })
            .catch(function (err) {
                if (err && err.name === 'AbortError') return;
                if (myToken === swapToken) {
                    window.location.assign(url);
                }
            });
    }

    function initAllTracks() {
        document.querySelectorAll('[data-liquid-track]').forEach(function (track) {
            positionTrackGlider(track, null, false);
            positionHoverGlider(track, null);
            if (track.dataset.hoverBound !== '1') {
                track.dataset.hoverBound = '1';
                track.addEventListener('mouseleave', function () {
                    positionHoverGlider(track, null);
                });
            }
        });
    }

    if (!bound) {
        bound = true;

        document.addEventListener(
            'pointerenter',
            function (event) {
                const hoverItem =
                    event.target && event.target.closest
                        ? event.target.closest('[data-liquid-item]')
                        : null;
                if (hoverItem) {
                    const track = hoverItem.closest('[data-liquid-track]');
                    if (track) positionHoverGlider(track, hoverItem);
                }
            },
            true
        );

        document.addEventListener('input', function (event) {
            const input = event.target;
            if (!input || input.name !== 'q') return;
            const form = input.closest('form[data-liquid-form="katalog"]');
            if (!form || !document.getElementById('katalog-all-cards')) return;

            if (searchInputTimer) window.clearTimeout(searchInputTimer);
            searchInputTimer = window.setTimeout(function () {
                const actionUrl = new URL(
                    form.getAttribute('action') || window.location.href,
                    window.location.href
                );
                const params = new URLSearchParams();
                const fd = new FormData(form);
                fd.forEach(function (val, key) {
                    const str = String(val).trim();
                    if (
                        str !== '' &&
                        !(key === 'ketersediaan' && str === 'semua') &&
                        !(key === 'sort' && str === 'nama_asc')
                    ) {
                        params.set(key, str);
                    }
                });
                actionUrl.search = params.toString();
                performFlipSwap('katalog', actionUrl.pathname + actionUrl.search, null, true);
            }, 100);
        });

        document.addEventListener('click', function (event) {
            if (
                event.defaultPrevented ||
                event.button !== 0 ||
                event.metaKey ||
                event.ctrlKey ||
                event.shiftKey ||
                event.altKey
            ) {
                return;
            }

            const link = event.target.closest('[data-liquid-link]');
            if (link) {
                const group = link.getAttribute('data-liquid-link');
                const href = link.getAttribute('href');
                if (!group || !href) return;
                if (!document.querySelector('[data-liquid-results="' + group + '"]')) return;

                event.preventDefault();
                performFlipSwap(group, href, link, true);
                return;
            }

            const resultsEl = event.target.closest('[data-liquid-results], [data-liquid-sync]');
            if (resultsEl) {
                const candidateLink = event.target.closest('a[href]');
                if (candidateLink) {
                    const group =
                        resultsEl.getAttribute('data-liquid-results') ||
                        resultsEl.getAttribute('data-liquid-group');
                    const href = candidateLink.getAttribute('href');
                    const isPagination = !!candidateLink.closest('nav, .lp-pagination');
                    let samePath = false;
                    try {
                        samePath =
                            new URL(href, window.location.href).pathname === window.location.pathname;
                    } catch (e) {}

                    if (group && href && (isPagination || samePath)) {
                        event.preventDefault();
                        performFlipSwap(group, href, null, true);
                        const targetZone = document.querySelector(
                            '[data-liquid-results="' + group + '"]'
                        );
                        if (targetZone && isPagination) {
                            targetZone.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                        }
                    }
                }
            }
        });

        document.addEventListener('submit', function (event) {
            const form = event.target;
            if (!form || !form.hasAttribute('data-liquid-form')) return;
            const group = form.getAttribute('data-liquid-form');
            if (!group || !document.querySelector('[data-liquid-results="' + group + '"]')) return;

            event.preventDefault();
            if (searchInputTimer) {
                window.clearTimeout(searchInputTimer);
                searchInputTimer = null;
            }
            const actionUrl = new URL(
                form.getAttribute('action') || window.location.href,
                window.location.href
            );
            const params = new URLSearchParams();
            const fd = new FormData(form);
            fd.forEach(function (val, key) {
                const str = String(val).trim();
                if (
                    str !== '' &&
                    !(key === 'ketersediaan' && str === 'semua') &&
                    !(key === 'sort' && str === 'nama_asc')
                ) {
                    params.set(key, str);
                }
            });
            actionUrl.search = params.toString();
            performFlipSwap(group, actionUrl.pathname + actionUrl.search, null, true);
        });

        window.addEventListener('popstate', function (event) {
            const state = event.state;
            if (state && state.lpLiquidGroup && state.lpLiquidUrl) {
                if (document.querySelector('[data-liquid-results="' + state.lpLiquidGroup + '"]')) {
                    performFlipSwap(state.lpLiquidGroup, state.lpLiquidUrl, null, false);
                }
            }
        });

        window.addEventListener('lp:bag-count', function () {
            pageCache.clear();
        });

        document.addEventListener('turbo:load', function () {
            pageCache.clear();
            initAllTracks();
        });

        window.addEventListener('resize', initAllTracks);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAllTracks, { once: true });
    } else {
        initAllTracks();
    }
})();
