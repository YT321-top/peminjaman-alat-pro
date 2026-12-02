import * as Turbo from '@hotwired/turbo';

(function () {
    let bound = false;

    function getCsrfToken(form) {
        const tokenInput = form ? form.querySelector('input[name="_token"]') : null;
        if (tokenInput && tokenInput.value) return tokenInput.value;
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function updateCardsForAlat(added) {
        if (!added || !added.id_alat) return;
        const idStr = String(added.id_alat);
        const qtyInCart = parseInt(added.jumlah_di_keranjang || '0', 10) || 0;
        const maxStok = parseInt(added.stok_tersedia || '0', 10) || 0;
        const maksTercapai = maxStok > 0 && qtyInCart >= maxStok;

        const targets = Array.from(
            document.querySelectorAll('[data-cart-card="' + idStr + '"]')
        );
        const tpl = document.getElementById('katalog-all-cards');
        if (tpl && tpl.content) {
            const tplCard = tpl.content.querySelector('[data-cart-card="' + idStr + '"]');
            if (tplCard) targets.push(tplCard);
        }

        targets.forEach(function (card) {
            const pill = card.querySelector('[data-cart-badge-pill]');
            if (pill) {
                pill.textContent = qtyInCart + ' di daftar';
                pill.classList.remove('hidden');
            }

            const form = card.querySelector('form[data-async-cart-add]');
            const btn = form ? form.querySelector('button[type="submit"]') : null;
            if (!btn || !maksTercapai) return;

            btn.disabled = true;
            const mode = form.getAttribute('data-async-cart-add');
            if (mode === 'dashboard') {
                btn.className =
                    'w-full min-h-[44px] px-3 rounded-xl text-xs font-bold flex items-center justify-center gap-1.5 transition bg-[#F1F6FC] dark:bg-[#18263F] border border-[#D8E7F8] dark:border-[#2A3D5E] text-[#475D7A] dark:text-[#A6BAD4] cursor-not-allowed';
                btn.innerHTML = '<span>Maks. di Daftar</span>';
            } else if (mode === 'katalog') {
                btn.className =
                    'lp-plus-btn w-9 h-9 rounded-full flex items-center justify-center bg-[#E5E7EB] text-[#6B7280] cursor-not-allowed';
                btn.setAttribute('title', 'Maksimal stok sudah di Daftar Pinjam');
            }
        });
    }

    function updateDetailView(form, added) {
        if (!form || form.getAttribute('data-async-cart-add') !== 'detail' || !added) return;
        const qtyInCart = parseInt(added.jumlah_di_keranjang || '0', 10) || 0;
        const maxStok = parseInt(added.stok_tersedia || '0', 10) || 0;
        const sisa = Math.max(0, maxStok - qtyInCart);

        const inCartWrap = document.querySelector('[data-detail-in-cart-wrap]');
        const inCartQty = document.querySelector('[data-detail-in-cart-qty]');
        if (inCartWrap && inCartQty) {
            inCartQty.textContent = qtyInCart + ' unit';
            inCartWrap.classList.remove('hidden');
        }

        const sisaCount = document.querySelector('[data-detail-sisa-count]');
        if (sisaCount) {
            sisaCount.textContent = String(sisa);
        }

        const input = document.getElementById('qty-input');
        const btnMinus = document.getElementById('qty-minus');
        const btnPlus = document.getElementById('qty-plus');
        const submitBtn = form.querySelector('button[type="submit"]');

        if (input) {
            input.max = String(sisa);
            input.min = sisa > 0 ? '1' : '0';
            input.value = sisa > 0 ? '1' : '0';
            input.disabled = sisa <= 0;
        }
        if (btnMinus) btnMinus.disabled = sisa <= 0;
        if (btnPlus) btnPlus.disabled = sisa <= 0;
        if (submitBtn && sisa <= 0) {
            submitBtn.disabled = true;
            submitBtn.className =
                'lp-btn-red w-full h-10 rounded-full text-xs font-semibold bg-[#E5E7EB] text-[#6B7280] cursor-not-allowed';
            submitBtn.textContent = 'Maksimal Stok di Daftar Pinjam';
        }
    }

    function showAddedModal(modalHtml) {
        const existing = document.getElementById('added-cart-modal');
        if (existing) existing.remove();
        if (!modalHtml) return;
        document.body.insertAdjacentHTML('beforeend', modalHtml);
    }

    function handleAsyncAdd(form) {
        if (form.dataset.submitting === '1') return;
        form.dataset.submitting = '1';

        fetch(form.action, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': getCsrfToken(form),
            },
            body: new FormData(form),
        })
            .then(function (res) {
                return res.json().catch(function () { return null; }).then(function (data) {
                    return { ok: res.ok, data: data };
                });
            })
            .then(function (result) {
                if (!result.ok || !result.data || !result.data.ok) {
                    const msg =
                        (result.data && result.data.message) ||
                        'Gagal menambahkan alat ke Daftar Pinjam.';
                    if (typeof window.lpToast === 'function') {
                        window.lpToast('error', msg);
                    }
                    return;
                }

                const added = result.data.added_item || {};
                const totalUnit = parseInt(added.total_unit_keranjang || '0', 10) || 0;

                window.dispatchEvent(
                    new CustomEvent('lp:bag-count', { detail: { count: totalUnit } })
                );

                document.querySelectorAll('[data-dashboard-bag-cta]').forEach(function (cta) {
                    const label = cta.querySelector('span');
                    if (label) {
                        label.textContent = 'Daftar Pinjam (' + totalUnit + ')';
                    }
                });

                updateCardsForAlat(added);
                updateDetailView(form, added);
                showAddedModal(result.data.modal_html);
            })
            .catch(function () {
                if (typeof window.lpToast === 'function') {
                    window.lpToast('error', 'Terjadi kendala saat menambahkan alat.');
                }
            })
            .finally(function () {
                delete form.dataset.submitting;
            });
    }

    function handleAsyncRemove(form) {
        if (form.dataset.submitting === '1') return;
        form.dataset.submitting = '1';

        const row = form.closest('[data-cart-item]');

        fetch(form.action, {
            method: 'DELETE',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': getCsrfToken(form),
            },
        })
            .then(function (res) {
                return res.json().catch(function () { return null; }).then(function (data) {
                    return { ok: res.ok, data: data };
                });
            })
            .then(function (result) {
                if (!result.ok || !result.data || !result.data.ok) {
                    if (typeof window.lpToast === 'function') {
                        window.lpToast('error', 'Gagal menghapus alat dari Daftar Pinjam.');
                    }
                    return;
                }

                const data = result.data;
                window.dispatchEvent(
                    new CustomEvent('lp:bag-count', {
                        detail: { count: parseInt(data.total_unit || '0', 10) || 0 },
                    })
                );

                if ((parseInt(data.total_jenis || '0', 10) || 0) <= 0) {
                    if (typeof window.lpToast === 'function' && data.message) {
                        window.lpToast('success', data.message);
                    }
                    Turbo.visit(window.location.href);
                    return;
                }

                if (row) {
                    row.style.transition = 'opacity 160ms ease, transform 160ms ease';
                    row.style.opacity = '0';
                    row.style.transform = 'translateX(10px)';
                    window.setTimeout(function () {
                        row.remove();
                        if (typeof window.__lpDaftarRecalculate === 'function') {
                            window.__lpDaftarRecalculate();
                        }
                    }, 165);
                }

                if (typeof window.lpToast === 'function' && data.message) {
                    window.lpToast('success', data.message);
                }
            })
            .catch(function () {
                if (typeof window.lpToast === 'function') {
                    window.lpToast('error', 'Terjadi kendala saat menghapus alat.');
                }
            })
            .finally(function () {
                delete form.dataset.submitting;
            });
    }

    if (!bound) {
        bound = true;

        document.addEventListener('submit', function (event) {
            const form = event.target;
            if (!form || form.tagName !== 'FORM') return;

            if (form.hasAttribute('data-async-cart-add')) {
                event.preventDefault();
                handleAsyncAdd(form);
                return;
            }

            if (form.hasAttribute('data-async-cart-remove')) {
                event.preventDefault();
                handleAsyncRemove(form);
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                const modal = document.getElementById('added-cart-modal');
                if (modal) modal.remove();
            }
        });

        document.addEventListener('turbo:before-cache', function () {
            const modal = document.getElementById('added-cart-modal');
            if (modal) modal.remove();
        });
    }
})();
