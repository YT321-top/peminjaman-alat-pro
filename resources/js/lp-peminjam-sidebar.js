import * as Turbo from '@hotwired/turbo';

(function () {
    const W_COLLAPSED = 60;
    const W_EXPANDED = 216;
    const R_COLLAPSED = 30;
    const R_EXPANDED = 20;
    const ANIM_DURATION_MS = 250;

    let globalBound = false;
    let themeObserver = null;
    let animFrame = null;
    let currentCy = 0;
    let currentExpandT = 0;
    let animTargetCy = 0;
    let animTargetExpandT = 0;
    let isExpanded = false;
    let initialized = false;
    let pendingRouteFromClick = null;
    let pendingVisitUrl = null;

    function normalizeUrl(rawUrl) {
        try {
            const u = new URL(rawUrl, window.location.href);
            return u.pathname + u.search;
        } catch (e) {
            return rawUrl;
        }
    }

    function prefersReducedMotion() {
        return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }

    function buildRailPath(cy, expandT, height) {
        const w = W_COLLAPSED + (W_EXPANDED - W_COLLAPSED) * expandT;
        const r = R_COLLAPSED + (R_EXPANDED - R_COLLAPSED) * expandT;
        const depth = 42 * (1 - expandT);
        const span = 46 * (1 - expandT * 0.45);
        const waistX = w - depth;
        const yTop = cy - span;
        const yBot = cy + span;
        const cOff = 24 * (1 - expandT * 0.5);
        const wOff = 27 * (1 - expandT * 0.5);

        return [
            `M 0.6 ${r.toFixed(2)}`,
            `A ${r.toFixed(2)} ${r.toFixed(2)} 0 0 1 ${r.toFixed(2)} 0.6`,
            `L ${(w - r).toFixed(2)} 0.6`,
            `A ${r.toFixed(2)} ${r.toFixed(2)} 0 0 1 ${(w - 0.6).toFixed(2)} ${r.toFixed(2)}`,
            `L ${(w - 0.6).toFixed(2)} ${yTop.toFixed(2)}`,
            `C ${(w - 0.6).toFixed(2)} ${(cy - cOff).toFixed(2)}, ${waistX.toFixed(2)} ${(cy - wOff).toFixed(2)}, ${waistX.toFixed(2)} ${cy.toFixed(2)}`,
            `C ${waistX.toFixed(2)} ${(cy + wOff).toFixed(2)}, ${(w - 0.6).toFixed(2)} ${(cy + cOff).toFixed(2)}, ${(w - 0.6).toFixed(2)} ${yBot.toFixed(2)}`,
            `L ${(w - 0.6).toFixed(2)} ${(height - r).toFixed(2)}`,
            `A ${r.toFixed(2)} ${r.toFixed(2)} 0 0 1 ${(w - r).toFixed(2)} ${(height - 0.6).toFixed(2)}`,
            `L ${r.toFixed(2)} ${(height - 0.6).toFixed(2)}`,
            `A ${r.toFixed(2)} ${r.toFixed(2)} 0 0 1 0.6 ${(height - r).toFixed(2)}`,
            `Z`,
        ].join(' ');
    }

    function getElements() {
        const rail = document.getElementById('peminjam-capsule-rail');
        if (!rail) return null;
        return {
            rail,
            backdrop: document.getElementById('lp-rail-backdrop'),
            svg: document.getElementById('lp-rail-svg'),
            bodyPath: document.getElementById('lp-rail-body-path'),
            clipPath: document.getElementById('lp-rail-clip-path'),
            strokePath: document.getElementById('lp-rail-stroke-path'),
            bottomCap: document.getElementById('lp-rail-bottom-cap'),
            orb: document.getElementById('lp-rail-orb'),
            hamBtn: document.getElementById('lp-rail-ham-btn'),
            hamOpen: document.getElementById('lp-rail-ham-open'),
            brandMark: document.getElementById('lp-rail-brand-mark'),
            avatarBtn: document.getElementById('lp-rail-avatar-btn'),
            items: Array.from(rail.querySelectorAll('[data-peminjam-rail-item]')),
        };
    }

    function syncSvgThemeColors(els) {
        if (!els) return;
        const isDark = document.documentElement.classList.contains('dark');
        els.bodyPath.setAttribute('fill', isDark ? '#182032' : '#FFFFFF');
        els.strokePath.setAttribute('stroke', isDark ? '#334155' : '#E2E8F0');
        els.bottomCap.setAttribute('fill', isDark ? '#243047' : '#F1F5F9');
    }

    function measureItemCy(rail, item) {
        if (!rail || !item) return 180;
        const railRect = rail.getBoundingClientRect();
        const itemRect = item.getBoundingClientRect();
        return itemRect.top - railRect.top + itemRect.height / 2;
    }

    function syncBagBadgeClasses(els) {
        if (!els) return;
        const count = parseInt(els.rail.getAttribute('data-bag-count') || '0', 10) || 0;
        const bagItem = els.items.find((el) => el.getAttribute('data-route-name') === 'peminjam.daftar-pinjam.index');
        if (!bagItem) return;
        const isActive = bagItem.getAttribute('data-active') === '1';
        const collapsed = bagItem.querySelector('[data-rail-bag-collapsed]');
        const inline = bagItem.querySelector('[data-rail-bag-inline]');
        const tip = bagItem.querySelector('[data-rail-bag-tip]');

        [collapsed, inline].forEach((badge) => {
            if (!badge) return;
            badge.textContent = String(count);
            badge.classList.toggle('hidden', count <= 0);
            badge.classList.toggle('bg-white', isActive);
            badge.classList.toggle('text-[#2563EB]', isActive);
            badge.classList.toggle('bg-[#2563EB]', !isActive);
            badge.classList.toggle('text-white', !isActive);
        });

        if (tip) {
            tip.textContent = count > 0 ? `Daftar Pinjam (${count})` : 'Daftar Pinjam';
        }
    }

    function setActiveItem(els, targetItem) {
        if (!els || !targetItem) return;
        els.items.forEach((item) => {
            const active = item === targetItem;
            item.setAttribute('data-active', active ? '1' : '0');
            item.setAttribute('aria-current', active ? 'page' : 'false');
            item.classList.toggle('is-active', active);
        });
        syncBagBadgeClasses(els);
    }

    function renderChassis(els, cy, expandT) {
        if (!els) return;
        const railRect = els.rail.getBoundingClientRect();
        const h = Math.max(360, Math.round(railRect.height) || els.rail.clientHeight || 560);
        els.svg.setAttribute('height', String(h));
        els.svg.setAttribute('viewBox', `0 0 ${W_EXPANDED} ${h}`);
        els.bottomCap.setAttribute('y', String(h - 15));

        const d = buildRailPath(cy, expandT, h);
        els.bodyPath.setAttribute('d', d);
        els.clipPath.setAttribute('d', d);
        els.strokePath.setAttribute('d', d);

        const orbLeft = 24 + (10 - 24) * expandT;
        const orbWidth = 40 + (196 - 40) * expandT;
        const orbRadius = 20 + (14 - 20) * expandT;
        els.orb.style.top = cy.toFixed(2) + 'px';
        els.orb.style.left = orbLeft.toFixed(2) + 'px';
        els.orb.style.width = orbWidth.toFixed(2) + 'px';
        els.orb.style.borderRadius = orbRadius.toFixed(2) + 'px';
        els.orb.style.opacity = '1';

        const railBoxW = 70 + (W_EXPANDED - 70) * expandT;
        els.rail.style.width = railBoxW.toFixed(1) + 'px';

        // Frame-lock every nav icon's horizontal offset and white fill to the live orb/notch position
        els.items.forEach((item) => {
            const slot = item.querySelector('.lp-rail-icon-slot');
            if (!slot) return;
            const itemRect = item.getBoundingClientRect();
            const itemCy = itemRect.top - railRect.top + itemRect.height / 2;
            const dist = Math.abs(cy - itemCy);
            const rawP = Math.max(0, Math.min(1, 1 - dist / 42));
            const smoothP = rawP * rawP * (3 - 2 * rawP);
            const tx = 14 * smoothP * (1 - expandT);

            slot.style.transform = tx > 0.05 ? `translate3d(${tx.toFixed(2)}px, 0, 0)` : '';
            const isItemActive = item.getAttribute('data-active') === '1';
            const inOrb = expandT > 0.5 ? isItemActive : smoothP > 0.55;
            slot.style.color = inOrb ? '#FFFFFF' : '';
        });
    }

    function animateChassis(els, targetCy, targetExpandT, duration, onComplete) {
        if (animFrame) {
            cancelAnimationFrame(animFrame);
            animFrame = null;
        }
        animTargetCy = targetCy;
        animTargetExpandT = targetExpandT;
        if (
            prefersReducedMotion() ||
            duration <= 0 ||
            (Math.abs(targetCy - currentCy) < 0.25 && Math.abs(targetExpandT - currentExpandT) < 0.005)
        ) {
            currentCy = targetCy;
            currentExpandT = targetExpandT;
            renderChassis(els, currentCy, currentExpandT);
            if (typeof onComplete === 'function') onComplete();
            return;
        }

        const startCy = currentCy;
        const startExpandT = currentExpandT;
        const deltaCy = targetCy - startCy;
        const deltaExpand = targetExpandT - startExpandT;
        const startTime = performance.now();

        function tick(now) {
            const liveEls = getElements();
            if (!liveEls) {
                animFrame = null;
                return;
            }
            const t = Math.min(1, (now - startTime) / duration);
            // easeOutQuart: instant initial response (no start delay) and smooth landing
            const eased = 1 - Math.pow(1 - t, 4);
            currentCy = startCy + deltaCy * eased;
            currentExpandT = startExpandT + deltaExpand * eased;
            renderChassis(liveEls, currentCy, currentExpandT);
            if (t < 1) {
                animFrame = requestAnimationFrame(tick);
            } else {
                currentCy = targetCy;
                currentExpandT = targetExpandT;
                renderChassis(liveEls, currentCy, currentExpandT);
                animFrame = null;
                if (typeof onComplete === 'function') onComplete();
            }
        }
        animFrame = requestAnimationFrame(tick);
    }

    function applyExpandedUi(els, expand) {
        isExpanded = !!expand;
        els.rail.classList.toggle('lp-rail-expanded', isExpanded);
        els.rail.classList.toggle('lp-rail-collapsed', !isExpanded);
        if (els.backdrop) {
            els.backdrop.classList.toggle('hidden', !isExpanded);
        }
        if (els.hamBtn) {
            els.hamBtn.setAttribute('aria-expanded', isExpanded ? 'true' : 'false');
        }
        if (els.hamOpen) {
            els.hamOpen.classList.toggle('hidden', isExpanded);
        }
        if (els.brandMark) {
            els.brandMark.classList.toggle('hidden', !isExpanded);
            els.brandMark.classList.toggle('inline-flex', isExpanded);
        }
    }

    function getActiveItem(els) {
        if (!els || !els.items.length) return null;
        return els.items.find((el) => el.getAttribute('data-active') === '1') || els.items[0];
    }

    function setExpanded(expand, immediate) {
        const els = getElements();
        if (!els) return;
        applyExpandedUi(els, expand);
        const active = getActiveItem(els);
        const targetCy = active ? measureItemCy(els.rail, active) : currentCy;
        animateChassis(els, targetCy, isExpanded ? 1 : 0, immediate ? 0 : 260);
    }

    function bindRailInteractions(els) {
        if (!els) return;

        if (els.hamBtn && els.hamBtn.dataset.bound !== '1') {
            els.hamBtn.dataset.bound = '1';
            els.hamBtn.addEventListener('click', function () {
                setExpanded(!isExpanded, false);
            });
        }

        if (els.avatarBtn && els.avatarBtn.dataset.bound !== '1') {
            els.avatarBtn.dataset.bound = '1';
            els.avatarBtn.addEventListener('click', function () {
                setExpanded(!isExpanded, false);
            });
        }

        if (els.backdrop && els.backdrop.dataset.bound !== '1') {
            els.backdrop.dataset.bound = '1';
            els.backdrop.addEventListener('click', function () {
                setExpanded(false, false);
            });
        }

        els.items.forEach(function (item) {
            if (item.dataset.bound === '1') return;
            item.dataset.bound = '1';
            item.addEventListener('click', function (event) {
                if (
                    event.defaultPrevented ||
                    event.button !== 0 ||
                    event.metaKey ||
                    event.ctrlKey ||
                    event.shiftKey ||
                    event.altKey ||
                    item.target === '_blank'
                ) {
                    return;
                }

                const liveEls = getElements();
                if (!liveEls) return;

                const href = item.getAttribute('href');
                if (!href) return;

                const targetUrl = new URL(href, window.location.href);
                const sameLocation =
                    targetUrl.pathname === window.location.pathname &&
                    targetUrl.search === window.location.search;

                event.preventDefault();

                const routeName = item.getAttribute('data-route-name');
                const normalizedTarget = normalizeUrl(href);

                setActiveItem(liveEls, item);
                const nextCy = measureItemCy(liveEls.rail, item);
                if (isExpanded) {
                    applyExpandedUi(liveEls, false);
                }

                if (sameLocation) {
                    if (pendingVisitUrl && pendingVisitUrl !== normalizedTarget && Turbo.navigator) {
                        Turbo.navigator.stop();
                    }
                    pendingRouteFromClick = null;
                    pendingVisitUrl = null;
                    animateChassis(liveEls, nextCy, 0, ANIM_DURATION_MS);
                    return;
                }

                pendingRouteFromClick = routeName;
                pendingVisitUrl = normalizedTarget;
                animateChassis(liveEls, nextCy, 0, ANIM_DURATION_MS);
                Turbo.visit(href);
            });
        });
    }

    function initPeminjamSidebar() {
        const els = getElements();
        if (!els) {
            initialized = false;
            return;
        }

        syncSvgThemeColors(els);
        bindRailInteractions(els);

        const activeItem =
            els.items.find((el) => el.getAttribute('data-active') === '1') || els.items[0];
        const targetCy = measureItemCy(els.rail, activeItem);

        if (!initialized) {
            initialized = true;
            isExpanded = false;
            currentExpandT = 0;
            currentCy = targetCy;
            animTargetExpandT = 0;
            animTargetCy = targetCy;
            applyExpandedUi(els, false);
            renderChassis(els, currentCy, 0);

            if (document.fonts && document.fonts.ready) {
                document.fonts.ready.then(function () {
                    if (animFrame || pendingRouteFromClick) return;
                    const liveEls = getElements();
                    if (!liveEls) return;
                    const active =
                        liveEls.items.find((el) => el.getAttribute('data-active') === '1') ||
                        liveEls.items[0];
                    currentCy = measureItemCy(liveEls.rail, active);
                    animTargetCy = currentCy;
                    renderChassis(liveEls, currentCy, isExpanded ? 1 : 0);
                });
            }
        } else {
            // Arrived via sidebar click, in-page link, form redirect, or browser back/forward
            const targetExpandT = isExpanded ? 1 : 0;
            const routeName = activeItem ? activeItem.getAttribute('data-route-name') : null;
            const animatingToSameTarget =
                animFrame !== null &&
                Math.abs(targetCy - animTargetCy) < 1 &&
                Math.abs(targetExpandT - animTargetExpandT) < 0.005;

            if (animatingToSameTarget) {
                if (pendingRouteFromClick === routeName) {
                    pendingRouteFromClick = null;
                    pendingVisitUrl = null;
                }
                return;
            }

            if (pendingRouteFromClick && pendingRouteFromClick === routeName && Math.abs(targetCy - currentCy) < 1) {
                pendingRouteFromClick = null;
                pendingVisitUrl = null;
                renderChassis(els, currentCy, targetExpandT);
            } else {
                pendingRouteFromClick = null;
                pendingVisitUrl = null;
                animateChassis(els, targetCy, targetExpandT, ANIM_DURATION_MS);
            }
        }
    }

    if (!globalBound) {
        globalBound = true;

        themeObserver = new MutationObserver(function () {
            syncSvgThemeColors(getElements());
        });
        themeObserver.observe(document.documentElement, {
            attributes: true,
            attributeFilter: ['class'],
        });

        document.addEventListener('turbo:before-visit', function (event) {
            const visitUrl = event.detail && event.detail.url ? normalizeUrl(event.detail.url) : null;
            if (pendingVisitUrl && visitUrl !== pendingVisitUrl) {
                pendingRouteFromClick = null;
                pendingVisitUrl = null;
            }
        });

        // Keep permanent sidebar's active item, bag badge, and logout CSRF synced with incoming pages
        document.addEventListener('turbo:before-render', function (event) {
            const newBody = event.detail && event.detail.newBody;
            const liveEls = getElements();
            if (!newBody || !liveEls) return;

            const incomingRail = newBody.querySelector('#peminjam-capsule-rail');
            if (!incomingRail) return;

            const newBagCount = incomingRail.getAttribute('data-bag-count');
            if (newBagCount !== null) {
                liveEls.rail.setAttribute('data-bag-count', newBagCount);
            }

            const incomingActive = incomingRail.querySelector('[data-peminjam-rail-item][data-active="1"]');
            if (incomingActive) {
                const incomingRoute = incomingActive.getAttribute('data-route-name');
                if (pendingRouteFromClick && incomingRoute !== pendingRouteFromClick) {
                    syncBagBadgeClasses(liveEls);
                } else {
                    const matched = liveEls.items.find(
                        (el) => el.getAttribute('data-route-name') === incomingRoute
                    );
                    if (matched) {
                        setActiveItem(liveEls, matched);
                        const nextCy = measureItemCy(liveEls.rail, matched);
                        if (!animFrame) {
                            currentCy = nextCy;
                            animTargetCy = nextCy;
                            renderChassis(liveEls, currentCy, isExpanded ? 1 : 0);
                        }
                    }
                }
            } else {
                syncBagBadgeClasses(liveEls);
            }

            const incomingToken = incomingRail.querySelector('input[name="_token"]');
            const liveToken = liveEls.rail.querySelector('input[name="_token"]');
            if (incomingToken && liveToken) {
                liveToken.value = incomingToken.value;
            }
        });

        document.addEventListener('turbo:before-cache', function () {
            if (isExpanded) {
                setExpanded(false, true);
            }
        });

        document.addEventListener('turbo:load', initPeminjamSidebar);

        window.addEventListener('resize', function () {
            if (animFrame) return;
            const els = getElements();
            if (!els) return;
            const active =
                els.items.find((el) => el.getAttribute('data-active') === '1') || els.items[0];
            currentCy = measureItemCy(els.rail, active);
            renderChassis(els, currentCy, isExpanded ? 1 : 0);
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && isExpanded) {
                const els = getElements();
                setExpanded(false, false);
                if (els && els.hamBtn) els.hamBtn.focus();
            }
        });

        window.addEventListener('lp:bag-count', function (event) {
            const count = event.detail && typeof event.detail.count === 'number'
                ? Math.max(0, Math.round(event.detail.count))
                : null;
            if (count === null) return;

            const els = getElements();
            if (els) {
                els.rail.setAttribute('data-bag-count', String(count));
                syncBagBadgeClasses(els);
            }
            document.querySelectorAll('[data-header-bag-count]').forEach(function (badge) {
                badge.textContent = String(count);
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPeminjamSidebar, { once: true });
    } else {
        initPeminjamSidebar();
    }
})();
