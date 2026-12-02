(function () {
    const EXPANDED_WIDTH_CLASSES = ['w-[260px]', 'md:w-[320px]', 'lg:w-[360px]'];
    let docBound = false;

    function getHeaderEls() {
        return {
            shell: document.getElementById('header-expand-search'),
            trigger: document.getElementById('header-expand-search-trigger'),
            fields: document.getElementById('header-expand-search-fields'),
            input: document.getElementById('global-search-input'),
            close: document.getElementById('header-expand-search-close'),
        };
    }

    function setHeaderSearchExpanded(expanded, focusInput) {
        const h = getHeaderEls();
        if (!h.shell || !h.fields || !h.trigger) {
            return;
        }
        h.shell.setAttribute('data-expanded', expanded ? '1' : '0');

        if (expanded) {
            h.shell.classList.remove('w-9', 'bg-[#F7F7F8]', 'border-[#E5E7EB]', 'hover:border-[#CBD5E1]');
            h.shell.classList.add(...EXPANDED_WIDTH_CLASSES, 'bg-white', 'border-[#2563EB]', 'ring-2', 'ring-[#2563EB]/15');
            h.trigger.classList.remove('text-[#4B5563]');
            h.trigger.classList.add('text-[#2563EB]');
            h.fields.classList.remove('opacity-0', 'pointer-events-none');
            h.fields.classList.add('opacity-100');

            if (focusInput && h.input) {
                window.setTimeout(function () {
                    h.input.focus();
                    h.input.select();
                }, 120);
            }
        } else {
            h.shell.classList.remove(...EXPANDED_WIDTH_CLASSES, 'bg-white', 'border-[#2563EB]', 'ring-2', 'ring-[#2563EB]/15');
            h.shell.classList.add('w-9', 'bg-[#F7F7F8]', 'border-[#E5E7EB]', 'hover:border-[#CBD5E1]');
            h.trigger.classList.remove('text-[#2563EB]');
            h.trigger.classList.add('text-[#4B5563]');
            h.fields.classList.add('opacity-0', 'pointer-events-none');
            h.fields.classList.remove('opacity-100');
        }
    }

    function filterModalItems() {
        const modal = document.getElementById('lp-quick-search-modal');
        const input = document.getElementById('lp-quick-search-input');
        const submitRow = document.getElementById('lp-quick-search-submit-row');
        const queryPreview = document.getElementById('lp-quick-search-query-preview');
        const navEmpty = document.getElementById('lp-quick-search-nav-empty');
        if (!modal || !input) return;

        const navItems = modal.querySelectorAll('[data-quick-nav-item]');
        const raw = input.value.trim();
        const q = raw.toLowerCase();

        if (submitRow && queryPreview) {
            if (raw.length > 0) {
                queryPreview.textContent = raw;
                submitRow.classList.remove('hidden');
            } else {
                submitRow.classList.add('hidden');
            }
        }

        let visibleCount = 0;
        navItems.forEach(function (item) {
            const label = item.getAttribute('data-quick-nav-label') || '';
            const matched = q === '' || label.includes(q);
            item.classList.toggle('hidden', !matched);
            if (matched) visibleCount++;
        });

        if (navEmpty) {
            navEmpty.classList.toggle('hidden', visibleCount > 0);
        }
    }

    function openModal() {
        const modal = document.getElementById('lp-quick-search-modal');
        const input = document.getElementById('lp-quick-search-input');
        if (!modal) return;
        modal.classList.remove('hidden');
        filterModalItems();
        if (input) {
            window.setTimeout(function () {
                input.focus();
                input.select();
            }, 10);
        }
    }

    function closeModal() {
        const modal = document.getElementById('lp-quick-search-modal');
        if (modal) {
            modal.classList.add('hidden');
        }
    }

    function initQuickSearch() {
        if (!docBound) {
            docBound = true;

            document.addEventListener('click', function (event) {
                const h = getHeaderEls();
                if (!h.shell || h.shell.getAttribute('data-expanded') !== '1') {
                    return;
                }
                if (h.shell.contains(event.target)) {
                    return;
                }
                if (!h.input || h.input.value.trim() === '') {
                    setHeaderSearchExpanded(false, false);
                }
            });

            document.addEventListener('keydown', function (event) {
                const modal = document.getElementById('lp-quick-search-modal');
                if (!modal) return;
                const key = (event.key || '').toLowerCase();

                if ((event.ctrlKey || event.metaKey) && key === 'k') {
                    event.preventDefault();
                    if (modal.classList.contains('hidden')) {
                        openModal();
                    } else {
                        closeModal();
                    }
                    return;
                }

                if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                    closeModal();
                }
            });

            document.addEventListener('turbo:load', initQuickSearch);
            document.addEventListener('turbo:before-cache', function () {
                closeModal();
                setHeaderSearchExpanded(false, false);
            });
        }

        const modal = document.getElementById('lp-quick-search-modal');
        if (!modal || modal.dataset.qsBound === '1') {
            return;
        }
        modal.dataset.qsBound = '1';

        const input = document.getElementById('lp-quick-search-input');
        const closeBtn = document.getElementById('lp-quick-search-close');
        const railSearchTrigger = document.getElementById('quick-search-trigger');
        const h = getHeaderEls();

        if (railSearchTrigger) {
            railSearchTrigger.addEventListener('click', openModal);
        }

        if (h.trigger && h.shell) {
            h.trigger.addEventListener('click', function () {
                if (window.innerWidth < 640) {
                    openModal();
                    return;
                }
                const isExpanded = h.shell.getAttribute('data-expanded') === '1';
                if (!isExpanded) {
                    setHeaderSearchExpanded(true, true);
                } else if (h.input && h.input.value.trim() !== '') {
                    if (typeof h.shell.requestSubmit === 'function') {
                        h.shell.requestSubmit();
                    } else {
                        h.shell.submit();
                    }
                } else if (h.input) {
                    h.input.focus();
                }
            });
        }

        if (h.close && h.shell) {
            h.close.addEventListener('click', function () {
                if (h.input && h.input.value.trim() !== '') {
                    h.input.value = '';
                    h.input.focus();
                    return;
                }
                setHeaderSearchExpanded(false, false);
            });
        }

        if (h.input) {
            h.input.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    event.preventDefault();
                    h.input.blur();
                    setHeaderSearchExpanded(false, false);
                }
            });
        }

        if (closeBtn) {
            closeBtn.addEventListener('click', closeModal);
        }

        modal.addEventListener('click', function (event) {
            if (event.target === modal) {
                closeModal();
            }
        });

        if (input) {
            input.addEventListener('input', filterModalItems);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initQuickSearch, { once: true });
    } else {
        initQuickSearch();
    }
})();
