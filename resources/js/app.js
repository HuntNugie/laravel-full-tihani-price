import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

function roundHalfUp(value, decimals = 2) {
    if (!Number.isFinite(value)) return 0;
    const factor = 10 ** decimals;
    const sign = value < 0 ? -1 : 1;
    return (sign * Math.floor(Math.abs(value) * factor + 0.5 + 1e-12)) / factor;
}

function formatRupiah(amount) {
    if (!Number.isFinite(amount)) return 'Rp0';
    const rounded = roundHalfUp(amount, 2);
    const hasCents = Math.abs(rounded - Math.round(rounded)) > 0.00001;
    return (
        'Rp' +
        rounded.toLocaleString('id-ID', {
            minimumFractionDigits: hasCents ? 2 : 0,
            maximumFractionDigits: hasCents ? 2 : 0,
        })
    );
}

function formatPercent(percent) {
    if (!Number.isFinite(percent)) return '0%';
    const rounded = roundHalfUp(percent, 4);
    return (
        rounded.toLocaleString('id-ID', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 4,
        }) + '%'
    );
}

function parseNumber(raw) {
    if (raw === null || raw === undefined) return NaN;
    const trimmed = String(raw).trim();
    if (trimmed === '') return NaN;
    const parsed = Number(trimmed);
    return Number.isFinite(parsed) ? parsed : NaN;
}

function initCalculationForm() {
    const form = document.querySelector('[data-calculation-form]');
    if (!form) return;

    const productSelect = form.querySelector('[data-product-select]');
    const quantityInput = form.querySelector('[data-calc-quantity]');
    const unitCostInput = form.querySelector('[data-calc-unit-cost]');
    const marginInput = form.querySelector('[data-calc-margin]');

    const productCodeEl = form.querySelector('[data-product-code]');
    const productNameEl = form.querySelector('[data-product-name]');
    const productCategoryEl = form.querySelector('[data-product-category]');
    const productUnitEl = form.querySelector('[data-product-unit]');

    const updateProductIdentity = () => {
        if (!productSelect) return;
        const option = productSelect.options[productSelect.selectedIndex];
        if (!option || !option.value) {
            if (productCodeEl) productCodeEl.textContent = '—';
            if (productNameEl) productNameEl.textContent = 'Belum dipilih';
            if (productCategoryEl) productCategoryEl.textContent = '—';
            if (productUnitEl) productUnitEl.textContent = '—';
            return;
        }

        if (productCodeEl) productCodeEl.textContent = option.dataset.code || '—';
        if (productNameEl) productNameEl.textContent = option.dataset.name || '—';
        if (productCategoryEl) productCategoryEl.textContent = option.dataset.category || '—';
        if (productUnitEl) productUnitEl.textContent = option.dataset.unit || '—';
    };

    const setPreviewText = (selector, text) => {
        form.querySelectorAll(selector).forEach((el) => {
            el.textContent = text;
        });
    };

    const sumCostGroup = (groupName) => {
        let total = 0;
        form.querySelectorAll(`[data-cost-rows="${groupName}"] [data-cost-amount]`).forEach((input) => {
            const val = parseNumber(input.value);
            if (Number.isFinite(val) && val > 0) {
                total = roundHalfUp(total + val, 2);
            }
        });
        return total;
    };

    const taxDppNum = Number(form.getAttribute('data-tax-dpp-num') || '11');
    const taxDppDen = Math.max(1, Number(form.getAttribute('data-tax-dpp-den') || '12'));
    const taxRatePercent = Number(form.getAttribute('data-tax-rate') || '12');

    const recalculatePreview = () => {
        const rawQty = parseNumber(quantityInput?.value);
        const rawUnitCost = parseNumber(unitCostInput?.value);
        const rawMargin = parseNumber(marginInput?.value);

        const validQty = Number.isFinite(rawQty) && rawQty > 0 ? rawQty : 0;
        const validUnitCost = Number.isFinite(rawUnitCost) && rawUnitCost > 0 ? rawUnitCost : 0;
        const validMargin = Number.isFinite(rawMargin) && rawMargin >= 0 ? rawMargin : 0;

        const totalModal = validQty > 0 && validUnitCost > 0 ? roundHalfUp(validQty * validUnitCost, 2) : 0;
        const procurementTotal = sumCostGroup('procurement');
        const operationalTotal = sumCostGroup('operational');
        const totalHpp = roundHalfUp(totalModal + procurementTotal + operationalTotal, 2);
        const hppPerUnit = validQty > 0 ? roundHalfUp(totalHpp / validQty, 2) : null;

        // Target keuntungan dihitung berdasarkan TOTAL MODAL PEMBELIAN, bukan Total HPP
        const profitAmount = roundHalfUp(totalModal * (validMargin / 100), 2);
        const baseSellingPrice = roundHalfUp(totalHpp + profitAmount, 2);
        const baseSellingPricePerUnit = validQty > 0 ? roundHalfUp(baseSellingPrice / validQty, 2) : null;

        // Simulasi Estimasi PPN (D07 — PMK 131/2024):
        // DPP Nilai Lain dibulatkan hanya untuk tampilan; Estimasi PPN dihitung dari DPP penuh tanpa pembulatan prematur.
        const dppNilaiLain = roundHalfUp((baseSellingPrice * taxDppNum) / taxDppDen, 2);
        const taxEstimation = roundHalfUp(
            (baseSellingPrice * taxDppNum * taxRatePercent) / (taxDppDen * 100),
            2
        );
        const simulatedSellingPrice = roundHalfUp(baseSellingPrice + taxEstimation, 2);
        const simulatedSellingPricePerUnit =
            validQty > 0 ? roundHalfUp(simulatedSellingPrice / validQty, 2) : null;

        setPreviewText('[data-preview-total-modal]', formatRupiah(totalModal));
        setPreviewText('[data-preview-procurement-total]', formatRupiah(procurementTotal));
        setPreviewText('[data-preview-operational-total]', formatRupiah(operationalTotal));
        setPreviewText('[data-preview-total-hpp]', formatRupiah(totalHpp));
        setPreviewText('[data-preview-hpp-per-unit]', hppPerUnit !== null ? formatRupiah(hppPerUnit) : '—');
        setPreviewText('[data-preview-margin-percent]', formatPercent(validMargin));
        setPreviewText('[data-preview-profit-amount]', formatRupiah(profitAmount));
        setPreviewText('[data-preview-base-selling-price]', formatRupiah(baseSellingPrice));
        setPreviewText(
            '[data-preview-base-selling-price-per-unit]',
            baseSellingPricePerUnit !== null ? formatRupiah(baseSellingPricePerUnit) : '—'
        );
        setPreviewText('[data-preview-dpp-nilai-lain]', formatRupiah(dppNilaiLain));
        setPreviewText('[data-preview-tax-estimation]', formatRupiah(taxEstimation));
        setPreviewText('[data-preview-simulated-selling-price]', formatRupiah(simulatedSellingPrice));
        setPreviewText(
            '[data-preview-simulated-selling-price-per-unit]',
            simulatedSellingPricePerUnit !== null ? formatRupiah(simulatedSellingPricePerUnit) : '—'
        );
    };

    // Track next unique array index per cost group
    const nextIndexes = {
        procurement: form.querySelectorAll('[data-cost-rows="procurement"] [data-cost-row]').length,
        operational: form.querySelectorAll('[data-cost-rows="operational"] [data-cost-row]').length,
    };

    const toggleEmptyHint = (groupName) => {
        const container = form.querySelector(`[data-cost-rows="${groupName}"]`);
        const emptyHint = form.querySelector(`[data-cost-empty="${groupName}"]`);
        if (!container || !emptyHint) return;
        const rowCount = container.querySelectorAll('[data-cost-row]').length;
        emptyHint.classList.toggle('d-none', rowCount > 0);
    };

    form.querySelectorAll('[data-add-cost-row]').forEach((addBtn) => {
        addBtn.addEventListener('click', () => {
            const groupName = addBtn.getAttribute('data-add-cost-row');
            const container = form.querySelector(`[data-cost-rows="${groupName}"]`);
            const template = document.getElementById(`tpl-cost-row-${groupName}`);
            if (!container || !template) return;

            const idx = nextIndexes[groupName]++;
            const html = template.innerHTML.replaceAll('__INDEX__', String(idx));
            const wrapper = document.createElement('div');
            wrapper.innerHTML = html.trim();
            const rowEl = wrapper.firstElementChild;
            if (!rowEl) return;

            container.appendChild(rowEl);
            toggleEmptyHint(groupName);
            const firstField = rowEl.querySelector('select, input');
            if (firstField) firstField.focus();
            recalculatePreview();
        });
    });

    form.addEventListener('click', (event) => {
        const removeBtn = event.target.closest('[data-remove-cost-row]');
        if (!removeBtn) return;

        const rowEl = removeBtn.closest('[data-cost-row]');
        const container = rowEl?.closest('[data-cost-rows]');
        const groupName = container?.getAttribute('data-cost-rows');
        if (rowEl) {
            rowEl.remove();
            if (groupName) toggleEmptyHint(groupName);
            recalculatePreview();
        }
    });

    form.addEventListener('input', (event) => {
        if (
            event.target.matches('[data-calc-quantity], [data-calc-unit-cost], [data-calc-margin], [data-cost-amount]')
        ) {
            recalculatePreview();
        }
    });

    if (productSelect) {
        productSelect.addEventListener('change', updateProductIdentity);
        updateProductIdentity();
    }

    toggleEmptyHint('procurement');
    toggleEmptyHint('operational');
    recalculatePreview();
}

document.addEventListener('DOMContentLoaded', () => {
    // Password show/hide toggle
    document.querySelectorAll('[data-password-toggle]').forEach((toggleBtn) => {
        const targetSelector = toggleBtn.getAttribute('data-password-toggle');
        const passwordInput = targetSelector ? document.querySelector(targetSelector) : null;
        if (!passwordInput) return;

        const eyeShow = toggleBtn.querySelector('[data-eye-show]');
        const eyeHide = toggleBtn.querySelector('[data-eye-hide]');

        toggleBtn.addEventListener('click', () => {
            const isHidden = passwordInput.type === 'password';
            passwordInput.type = isHidden ? 'text' : 'password';
            toggleBtn.setAttribute('aria-pressed', String(isHidden));
            toggleBtn.setAttribute('aria-label', isHidden ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');

            if (eyeShow && eyeHide) {
                eyeShow.classList.toggle('d-none', isHidden);
                eyeHide.classList.toggle('d-none', !isHidden);
            }
        });
    });

    // Reusable confirmation modal wiring
    const confirmModalEl = document.getElementById('tpConfirmModal');
    if (confirmModalEl) {
        confirmModalEl.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            if (!trigger) return;

            const title = trigger.getAttribute('data-confirm-title') || 'Konfirmasi Tindakan';
            const message = trigger.getAttribute('data-confirm-message') || 'Apakah Anda yakin ingin melanjutkan?';
            const action = trigger.getAttribute('data-confirm-action') || '#';
            const method = trigger.getAttribute('data-confirm-method') || 'POST';
            const buttonLabel = trigger.getAttribute('data-confirm-button') || 'Lanjutkan';

            const titleEl = confirmModalEl.querySelector('[data-confirm-modal-title]');
            const messageEl = confirmModalEl.querySelector('[data-confirm-modal-message]');
            const formEl = confirmModalEl.querySelector('[data-confirm-modal-form]');
            const methodEl = confirmModalEl.querySelector('[data-confirm-modal-method]');
            const submitEl = confirmModalEl.querySelector('[data-confirm-modal-submit]');

            if (titleEl) titleEl.textContent = title;
            if (messageEl) messageEl.textContent = message;
            if (formEl) formEl.setAttribute('action', action);
            if (methodEl) methodEl.value = method;
            if (submitEl) submitEl.textContent = buttonLabel;
        });
    }

    initCalculationForm();
    initReportSelection();
    initLoginBackdrop();
});

/**
 * Mulberry32 deterministic PRNG so organic grain texture stays stable across resizes.
 */
function createSeededRandom(seed) {
    let t = seed >>> 0;
    return () => {
        t += 0x6d2b79f5;
        let r = Math.imul(t ^ (t >>> 15), 1 | t);
        r ^= r + Math.imul(r ^ (r >>> 7), 61 | r);
        return ((r ^ (r >>> 14)) >>> 0) / 4294967296;
    };
}

/**
 * Generates an organic stippled micro-grain tile (0.4 - 1.3 CSS px irregular pores/highlights)
 * rendered once offscreen and stamped onto the static viewport canvas (zero per-frame cost).
 */
function initLoginBackdrop() {
    const grainCanvas = document.querySelector('[data-login-grain]');
    const motionToggle = document.querySelector('[data-motion-toggle]');

    if (grainCanvas) {
        const ctx = grainCanvas.getContext('2d', { alpha: true });
        if (ctx) {
            const tileCssSize = 384;
            let cachedDpr = 0;
            let cachedTile = null;

            const buildOrganicTile = (dpr) => {
                const tile = document.createElement('canvas');
                tile.width = Math.round(tileCssSize * dpr);
                tile.height = Math.round(tileCssSize * dpr);
                const tctx = tile.getContext('2d', { alpha: true });
                if (!tctx) return tile;

                tctx.scale(dpr, dpr);
                const rand = createSeededRandom(20261224);

                const drawWrappedDot = (x, y, r, fillStyle) => {
                    tctx.fillStyle = fillStyle;
                    const offsetsX = [0];
                    const offsetsY = [0];
                    if (x - r < 0) offsetsX.push(tileCssSize);
                    if (x + r > tileCssSize) offsetsX.push(-tileCssSize);
                    if (y - r < 0) offsetsY.push(tileCssSize);
                    if (y + r > tileCssSize) offsetsY.push(-tileCssSize);

                    for (const ox of offsetsX) {
                        for (const oy of offsetsY) {
                            tctx.beginPath();
                            tctx.arc(x + ox, y + oy, r, 0, Math.PI * 2);
                            tctx.fill();
                        }
                    }
                };

                // Pass 1: Fine irregular organic stipples (0.40 - 0.90 CSS px)
                const fineCount = 6400;
                for (let i = 0; i < fineCount; i++) {
                    const x = rand() * tileCssSize;
                    const y = rand() * tileCssSize;
                    const radius = 0.4 + rand() * 0.5;
                    const isLight = rand() > 0.46;
                    const alpha = isLight ? 0.08 + rand() * 0.16 : 0.12 + rand() * 0.22;
                    const color = isLight
                        ? `rgba(255, 250, 238, ${alpha.toFixed(3)})`
                        : `rgba(8, 16, 30, ${alpha.toFixed(3)})`;
                    drawWrappedDot(x, y, radius, color);
                }

                // Pass 2: Subtle organic micro-pore dimples (0.75 - 1.30 CSS px) with soft highlight/shadow pair
                const poreCount = 1550;
                for (let i = 0; i < poreCount; i++) {
                    const x = rand() * tileCssSize;
                    const y = rand() * tileCssSize;
                    const radius = 0.75 + rand() * 0.55;
                    const shadowAlpha = 0.12 + rand() * 0.18;
                    const highlightAlpha = 0.08 + rand() * 0.14;
                    drawWrappedDot(x, y, radius, `rgba(10, 19, 36, ${shadowAlpha.toFixed(3)})`);
                    drawWrappedDot(
                        x + 0.65,
                        y + 0.65,
                        Math.max(0.4, radius * 0.72),
                        `rgba(255, 252, 244, ${highlightAlpha.toFixed(3)})`
                    );
                }

                return tile;
            };

            const renderViewportGrain = () => {
                const width = Math.max(1, window.innerWidth);
                const height = Math.max(1, window.innerHeight);
                const dpr = Math.min(window.devicePixelRatio || 1, 1.5);

                if (!cachedTile || cachedDpr !== dpr) {
                    cachedDpr = dpr;
                    cachedTile = buildOrganicTile(dpr);
                }

                const targetW = Math.round(width * dpr);
                const targetH = Math.round(height * dpr);
                if (grainCanvas.width !== targetW || grainCanvas.height !== targetH) {
                    grainCanvas.width = targetW;
                    grainCanvas.height = targetH;
                }

                ctx.setTransform(1, 0, 0, 1, 0, 0);
                ctx.clearRect(0, 0, targetW, targetH);

                const pattern = ctx.createPattern(cachedTile, 'repeat');
                if (pattern) {
                    ctx.fillStyle = pattern;
                    ctx.fillRect(0, 0, targetW, targetH);
                }
            };

            renderViewportGrain();

            let resizeTimer = null;
            const scheduleRender = () => {
                if (resizeTimer) window.clearTimeout(resizeTimer);
                resizeTimer = window.setTimeout(renderViewportGrain, 120);
            };

            let observer = null;
            if (typeof ResizeObserver !== 'undefined') {
                observer = new ResizeObserver(scheduleRender);
                observer.observe(document.documentElement);
            } else {
                window.addEventListener('resize', scheduleRender, { passive: true });
            }

            window.addEventListener(
                'pagehide',
                () => {
                    if (resizeTimer) window.clearTimeout(resizeTimer);
                    if (observer) observer.disconnect();
                    else window.removeEventListener('resize', scheduleRender);
                },
                { once: true }
            );
        }
    }

    if (motionToggle) {
        const pauseIcon = motionToggle.querySelector('[data-motion-icon-pause]');
        const playIcon = motionToggle.querySelector('[data-motion-icon-play]');
        const labelEl = motionToggle.querySelector('[data-motion-label]');
        const prefersReduced =
            typeof window.matchMedia === 'function' &&
            window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        const applyMotionState = (paused) => {
            document.body.classList.toggle('is-motion-paused', paused);
            motionToggle.setAttribute('aria-pressed', String(paused));
            motionToggle.setAttribute(
                'aria-label',
                paused ? 'Jalankan animasi latar belakang' : 'Jeda animasi latar belakang'
            );
            if (pauseIcon) pauseIcon.classList.toggle('d-none', paused);
            if (playIcon) playIcon.classList.toggle('d-none', !paused);
            if (labelEl) labelEl.textContent = paused ? 'Jalankan Animasi' : 'Jeda Animasi';
        };

        if (prefersReduced) {
            applyMotionState(true);
            motionToggle.classList.add('d-none');
        } else {
            applyMotionState(false);
            motionToggle.addEventListener('click', () => {
                const currentlyPaused = document.body.classList.contains('is-motion-paused');
                applyMotionState(!currentlyPaused);
            });
        }
    }
}

function initReportSelection() {
    const root = document.querySelector('[data-report-root]');
    if (!root) return;

    const totalMatching = Number(root.getAttribute('data-total-matching') || '0');
    const filterKey = root.getAttribute('data-filter-key') || 'default';
    const storageKey = `tp_report_selection_${filterKey}`;
    let matchingIdSet = null;
    try {
        const rawIds = root.getAttribute('data-matching-ids');
        if (rawIds) {
            const parsedIds = JSON.parse(rawIds);
            if (Array.isArray(parsedIds)) {
                matchingIdSet = new Set(parsedIds.map(Number).filter(Boolean));
            }
        }
    } catch {
        matchingIdSet = null;
    }

    const selectAllCheckboxes = root.querySelectorAll('[data-report-select-all]');
    const rowCheckboxes = root.querySelectorAll('[data-report-row-checkbox]');
    const selectAllBtn = root.querySelector('[data-report-btn-select-all]');
    const clearBtn = root.querySelector('[data-report-btn-clear]');
    const countLabel = root.querySelector('[data-report-selected-count]');
    const modeNote = root.querySelector('[data-report-mode-note]');
    const exportForms = root.querySelectorAll('[data-report-export-form]');
    const alertBox = root.querySelector('[data-report-client-alert]');

    const pruneIds = (ids) => {
        const clean = Array.isArray(ids) ? ids.map(Number).filter(Boolean) : [];
        return matchingIdSet ? clean.filter((id) => matchingIdSet.has(id)) : clean;
    };

    const loadState = () => {
        try {
            const raw = sessionStorage.getItem(storageKey);
            if (!raw) return { mode: 'selected', selected: [], excluded: [] };
            const parsed = JSON.parse(raw);
            return {
                mode: parsed.mode === 'all' ? 'all' : 'selected',
                selected: pruneIds(parsed.selected),
                excluded: pruneIds(parsed.excluded),
            };
        } catch {
            return { mode: 'selected', selected: [], excluded: [] };
        }
    };

    let state = loadState();

    const saveState = () => {
        try {
            sessionStorage.setItem(storageKey, JSON.stringify(state));
        } catch {
            // Ignore storage quota errors
        }
    };

    const getSelectedCount = () => {
        if (state.mode === 'all') {
            return Math.max(0, totalMatching - state.excluded.length);
        }
        return state.selected.length;
    };

    const isIdSelected = (id) => {
        if (state.mode === 'all') {
            return !state.excluded.includes(id);
        }
        return state.selected.includes(id);
    };

    const showClientAlert = (message) => {
        if (!alertBox) return;
        alertBox.textContent = message;
        alertBox.classList.remove('d-none');
    };

    const hideClientAlert = () => {
        if (!alertBox) return;
        alertBox.classList.add('d-none');
    };

    const syncUI = () => {
        const count = getSelectedCount();

        rowCheckboxes.forEach((cb) => {
            const id = Number(cb.value);
            cb.checked = isIdSelected(id);
        });

        const allSelected = totalMatching > 0 && count === totalMatching;
        const someSelected = count > 0 && count < totalMatching;

        selectAllCheckboxes.forEach((cb) => {
            cb.checked = allSelected;
            cb.indeterminate = someSelected;
        });

        if (countLabel) {
            countLabel.textContent = String(count);
        }

        if (modeNote) {
            if (state.mode === 'all' && state.excluded.length === 0 && totalMatching > 0) {
                modeNote.textContent = `Seluruh ${totalMatching} data sesuai filter aktif dipilih.`;
            } else if (count > 0) {
                modeNote.textContent = `${count} dari ${totalMatching} data perhitungan dipilih untuk ekspor.`;
            } else {
                modeNote.textContent = 'Belum ada data dipilih. Centang baris atau klik Pilih Semua.';
            }
        }

        if (clearBtn) {
            clearBtn.disabled = count === 0;
        }

        if (count > 0) {
            hideClientAlert();
        }
    };

    rowCheckboxes.forEach((cb) => {
        cb.addEventListener('change', () => {
            const id = Number(cb.value);
            if (!id) return;

            if (state.mode === 'all') {
                if (cb.checked) {
                    state.excluded = state.excluded.filter((item) => item !== id);
                } else if (!state.excluded.includes(id)) {
                    state.excluded.push(id);
                }
            } else {
                if (cb.checked) {
                    if (!state.selected.includes(id)) state.selected.push(id);
                } else {
                    state.selected = state.selected.filter((item) => item !== id);
                }
            }

            // Sync duplicate checkboxes (desktop + mobile render) for the same row ID
            rowCheckboxes.forEach((other) => {
                if (Number(other.value) === id) {
                    other.checked = cb.checked;
                }
            });

            saveState();
            syncUI();
        });
    });

    const selectAllMatching = () => {
        if (totalMatching <= 0) return;
        state = { mode: 'all', selected: [], excluded: [] };
        saveState();
        syncUI();
    };

    const clearSelection = () => {
        state = { mode: 'selected', selected: [], excluded: [] };
        saveState();
        syncUI();
    };

    selectAllCheckboxes.forEach((cb) => {
        cb.addEventListener('change', () => {
            if (cb.checked) {
                selectAllMatching();
            } else {
                clearSelection();
            }
        });
    });

    if (selectAllBtn) {
        selectAllBtn.addEventListener('click', selectAllMatching);
    }

    if (clearBtn) {
        clearBtn.addEventListener('click', clearSelection);
    }

    exportForms.forEach((form) => {
        form.addEventListener('submit', (event) => {
            const count = getSelectedCount();
            if (count === 0) {
                event.preventDefault();
                showClientAlert('Pilih minimal satu data perhitungan terlebih dahulu sebelum mengekspor laporan.');
                return;
            }

            const dynamicContainer = form.querySelector('[data-report-dynamic-inputs]');
            if (!dynamicContainer) return;
            dynamicContainer.innerHTML = '';

            const modeInput = document.createElement('input');
            modeInput.type = 'hidden';
            modeInput.name = 'selection_mode';
            modeInput.value = state.mode;
            dynamicContainer.appendChild(modeInput);

            if (state.mode === 'all') {
                state.excluded.forEach((id) => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'excluded_ids[]';
                    input.value = String(id);
                    dynamicContainer.appendChild(input);
                });
            } else {
                state.selected.forEach((id) => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'selected_ids[]';
                    input.value = String(id);
                    dynamicContainer.appendChild(input);
                });
            }
        });
    });

    syncUI();
}
