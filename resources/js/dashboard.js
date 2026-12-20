import { resolveInstrumentSpec } from './expected-move.js';

function getCsrfToken() {
    if (typeof document === 'undefined') return '';
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

function readBootstrapData() {
    if (typeof document === 'undefined') return null;
    const node = document.getElementById('dashboard-bootstrap');
    if (!node) return null;

    try {
        return JSON.parse(node.textContent || '{}');
    } catch {
        return null;
    }
}

export default function dashboardWorkspace() {
    return {
        comparison: {
            slots: [],
            symbols: [],
            primary_symbol: 'XAU/USD',
            is_mixed_symbol: false,
            decimals: 2,
            default_tolerance: 2.5,
            effective_tolerance: 2.5,
            rows: [],
            confluences: [],
            non_confluences: [],
        },
        pickerSnapshots: [],
        availableSymbols: [],
        potentialAreas: [],
        zoneTypes: {},
        areaStatuses: {},
        maxSlots: 5,
        routes: {
            dashboard: '/dashboard',
            searchSnapshots: '/dashboard/snapshots',
            compare: '/dashboard/compare',
            storeArea: '/dashboard/potential-areas',
        },

        pickerOpen: true,
        searchQuery: '',
        symbolFilter: 'all',
        searchingSnapshots: false,
        pickerError: '',
        searchDebounceTimer: null,

        loadingComparison: false,
        comparisonError: '',
        gridFilter: 'all',
        toleranceInput: '',
        confluenceTab: 'confluence',
        confluenceSort: 'price_desc',
        nonConfluenceKeyOnly: true,

        areaStatusFilter: 'all',
        areaFormMode: 'create',
        editingAreaId: null,
        savingArea: false,
        areaError: '',
        areaFieldErrors: {},
        areaForm: {
            symbol: 'XAU/USD',
            title: '',
            zone_type: 'confluence',
            status: 'active',
            price_low: '',
            price_high: '',
            decimals: 2,
            source_summary: '',
            notes: '',
        },
        updatingAreaIds: {},
        areaPendingDelete: null,
        deletingAreaId: null,

        notice: '',
        noticeError: false,
        noticeTimer: null,

        init() {
            const bootstrap = readBootstrapData();
            if (!bootstrap) return;

            if (bootstrap.comparison) {
                this.comparison = bootstrap.comparison;
                this.toleranceInput = String(bootstrap.comparison.effective_tolerance ?? '');
                if (Array.isArray(bootstrap.comparison.slots) && bootstrap.comparison.slots.length > 0) {
                    this.pickerOpen = false;
                }
            }
            if (Array.isArray(bootstrap.pickerSnapshots)) {
                this.pickerSnapshots = bootstrap.pickerSnapshots;
            }
            if (Array.isArray(bootstrap.availableSymbols)) {
                this.availableSymbols = bootstrap.availableSymbols;
            }
            if (Array.isArray(bootstrap.potentialAreas)) {
                this.potentialAreas = bootstrap.potentialAreas;
            }
            if (bootstrap.zoneTypes) {
                this.zoneTypes = bootstrap.zoneTypes;
            }
            if (bootstrap.areaStatuses) {
                this.areaStatuses = bootstrap.areaStatuses;
            }
            if (typeof bootstrap.maxSlots === 'number') {
                this.maxSlots = bootstrap.maxSlots;
            }
            if (bootstrap.routes) {
                this.routes = bootstrap.routes;
            }
        },

        notify(message, error = false) {
            clearTimeout(this.noticeTimer);
            this.notice = message;
            this.noticeError = error;
            this.noticeTimer = setTimeout(() => { this.notice = ''; }, 3500);
        },

        async copyText(text, label) {
            let copied = false;
            try {
                await navigator.clipboard.writeText(text);
                copied = true;
            } catch {
                const activeElement = document.activeElement;
                try {
                    const helper = this.$refs.clipboard;
                    helper.value = text;
                    helper.focus({ preventScroll: true });
                    helper.select();
                    copied = document.execCommand('copy');
                } catch {
                    copied = false;
                } finally {
                    activeElement?.focus({ preventScroll: true });
                }
            }
            this.notify(copied ? `Tersalin: ${label}` : 'Gagal menyalin. Salin nilai secara manual.', !copied);
            return copied;
        },

        get selectedSnapshotIds() {
            return (this.comparison.slots || []).map((slot) => slot.id);
        },

        isSnapshotSelected(snapshotId) {
            return this.selectedSnapshotIds.includes(snapshotId);
        },

        selectedSlotLabel(snapshotId) {
            const idx = this.selectedSnapshotIds.indexOf(snapshotId);
            return idx >= 0 ? `H${idx + 1}` : '';
        },

        get filteredComparisonRows() {
            const rows = this.comparison.rows || [];
            if (this.gridFilter === 'core') {
                return rows.filter((row) => Math.abs(row.pct) <= 100);
            }
            if (this.gridFilter === 'key') {
                return rows.filter((row) => ['anchor', 'major', 'reaction'].includes(row.tier));
            }
            return rows;
        },

        sortByConfluenceMode(items, getHigh, getLow) {
            const list = [...items];
            if (this.confluenceSort === 'price_desc') {
                return list.sort((a, b) => (Number(getHigh(b)) - Number(getHigh(a))) || (Number(getLow(b)) - Number(getLow(a))));
            }
            if (this.confluenceSort === 'price_asc') {
                return list.sort((a, b) => (Number(getLow(a)) - Number(getLow(b))) || (Number(getHigh(a)) - Number(getHigh(b))));
            }
            return list;
        },

        get sortedConfluences() {
            return this.sortByConfluenceMode(
                this.comparison.confluences || [],
                (cluster) => cluster.price_high,
                (cluster) => cluster.price_low,
            );
        },

        get filteredNonConfluences() {
            const items = this.comparison.non_confluences || [];
            const filtered = this.nonConfluenceKeyOnly
                ? items.filter((item) => Boolean(item.is_key_level))
                : items;
            return this.sortByConfluenceMode(
                filtered,
                (item) => item.price,
                (item) => item.price,
            );
        },

        get filteredAreas() {
            if (this.areaStatusFilter === 'all') {
                return this.potentialAreas;
            }
            return this.potentialAreas.filter((area) => area.status === this.areaStatusFilter);
        },

        get areaCounts() {
            const counts = { all: this.potentialAreas.length, active: 0, triggered: 0, invalidated: 0 };
            for (const area of this.potentialAreas) {
                if (Object.prototype.hasOwnProperty.call(counts, area.status)) {
                    counts[area.status] += 1;
                }
            }
            return counts;
        },

        matchingActiveAreas(symbol, price) {
            if (!symbol || !Number.isFinite(Number(price))) return [];
            const numericPrice = Number(price);
            const cleanSymbol = String(symbol).trim().toUpperCase();
            const epsilon = 1e-9;

            return this.potentialAreas.filter((area) => (
                area.status === 'active'
                && String(area.symbol).trim().toUpperCase() === cleanSymbol
                && numericPrice >= Number(area.price_low) - epsilon
                && numericPrice <= Number(area.price_high) + epsilon
            ));
        },

        cellHasPotentialArea(slotIndex, cell) {
            if (!cell) return false;
            const slot = this.comparison.slots?.[slotIndex];
            if (!slot) return false;
            return this.matchingActiveAreas(slot.symbol, cell.price).length > 0;
        },

        queueSnapshotSearch() {
            clearTimeout(this.searchDebounceTimer);
            this.searchDebounceTimer = setTimeout(() => {
                this.fetchPickerSnapshots();
            }, 250);
        },

        async fetchPickerSnapshots() {
            if (!this.routes.searchSnapshots) return;

            this.searchingSnapshots = true;
            this.pickerError = '';

            try {
                const params = new URLSearchParams();
                if (this.searchQuery.trim() !== '') {
                    params.set('q', this.searchQuery.trim());
                }
                if (this.symbolFilter !== 'all') {
                    params.set('symbol', this.symbolFilter);
                }

                const url = `${this.routes.searchSnapshots}?${params.toString()}`;
                const response = await fetch(url, { headers: { Accept: 'application/json' } });

                if (!response.ok) {
                    throw new Error('Failed to search snapshots');
                }

                const data = await response.json();
                this.pickerSnapshots = Array.isArray(data.snapshots) ? data.snapshots : [];
            } catch {
                this.pickerError = 'Gagal mencari snapshot tersimpan. Coba beberapa saat lagi.';
            } finally {
                this.searchingSnapshots = false;
            }
        },

        toggleSnapshotSelection(snapshot) {
            const currentIds = [...this.selectedSnapshotIds];
            const existingIndex = currentIds.indexOf(snapshot.id);

            if (existingIndex >= 0) {
                currentIds.splice(existingIndex, 1);
                this.fetchComparison(currentIds, false);
                return;
            }

            if (currentIds.length >= this.maxSlots) {
                this.notify(`Maksimal ${this.maxSlots} snapshot untuk perbandingan.`, true);
                return;
            }

            currentIds.push(snapshot.id);
            this.fetchComparison(currentIds, false);
        },

        removeSlot(snapshotId) {
            const nextIds = this.selectedSnapshotIds.filter((id) => id !== snapshotId);
            this.fetchComparison(nextIds, false);
        },

        moveSlot(index, direction) {
            const ids = [...this.selectedSnapshotIds];
            const target = index + direction;
            if (target < 0 || target >= ids.length) return;
            [ids[index], ids[target]] = [ids[target], ids[index]];
            this.fetchComparison(ids, true);
        },

        clearAllSlots() {
            this.fetchComparison([], false);
            this.pickerOpen = true;
        },

        applyTolerance() {
            this.fetchComparison(this.selectedSnapshotIds, true);
        },

        syncUrlParams(ids, tolerance = null) {
            if (typeof window === 'undefined') return;
            const url = new URL(window.location.href);
            if (ids.length > 0) {
                url.searchParams.set('snapshots', ids.join(','));
            } else {
                url.searchParams.delete('snapshots');
            }
            if (tolerance && Number(tolerance) > 0) {
                url.searchParams.set('tolerance', String(tolerance));
            } else {
                url.searchParams.delete('tolerance');
            }
            window.history.replaceState({}, '', url.toString());
        },

        async fetchComparison(ids, keepCustomTolerance = false) {
            if (!this.routes.compare) return;

            this.loadingComparison = true;
            this.comparisonError = '';

            const toleranceToSend = keepCustomTolerance && Number(this.toleranceInput) > 0
                ? Number(this.toleranceInput)
                : null;

            try {
                const params = new URLSearchParams();
                if (ids.length > 0) {
                    params.set('snapshots', ids.join(','));
                }
                if (toleranceToSend !== null) {
                    params.set('tolerance', String(toleranceToSend));
                }

                const response = await fetch(`${this.routes.compare}?${params.toString()}`, {
                    headers: { Accept: 'application/json' },
                });

                if (!response.ok) {
                    throw new Error('Failed to load comparison');
                }

                const data = await response.json();
                if (data.comparison) {
                    this.comparison = data.comparison;
                    if (!keepCustomTolerance) {
                        this.toleranceInput = String(data.comparison.effective_tolerance ?? '');
                    }
                    this.syncUrlParams(
                        (data.comparison.slots || []).map((slot) => slot.id),
                        keepCustomTolerance ? toleranceToSend : null
                    );
                }
            } catch {
                this.comparisonError = 'Gagal memuat perbandingan snapshot. Coba lagi.';
            } finally {
                this.loadingComparison = false;
            }
        },

        openCreateAreaModal(prefill = {}) {
            const symbol = String(prefill.symbol || this.comparison.primary_symbol || 'XAU/USD').trim().toUpperCase();
            const inferredDecimals = Number(prefill.decimals) || this.comparison.decimals || resolveInstrumentSpec(symbol).defaultDecimals;

            this.areaFormMode = 'create';
            this.editingAreaId = null;
            this.areaError = '';
            this.areaFieldErrors = {};
            this.areaForm = {
                symbol,
                title: prefill.title || '',
                zone_type: prefill.zone_type || 'confluence',
                status: prefill.status || 'active',
                price_low: prefill.price_low ?? '',
                price_high: prefill.price_high ?? '',
                decimals: [2, 3, 4, 5].includes(inferredDecimals) ? inferredDecimals : 2,
                source_summary: prefill.source_summary || '',
                notes: prefill.notes || '',
            };

            if (typeof window !== 'undefined') {
                window.dispatchEvent(new CustomEvent('open-modal', { detail: 'dashboard-potential-area' }));
            }
        },

        markAreaFromConfluence(cluster) {
            this.openCreateAreaModal({
                symbol: cluster.symbol,
                title: cluster.suggested_title,
                zone_type: 'confluence',
                status: 'active',
                price_low: cluster.price_low_raw,
                price_high: cluster.price_high_raw,
                decimals: cluster.decimals,
                source_summary: cluster.summary,
            });
        },

        markAreaFromNonConfluence(item) {
            this.openCreateAreaModal({
                symbol: item.symbol,
                title: item.suggested_title,
                zone_type: 'watchlist',
                status: 'active',
                price_low: item.raw_price,
                price_high: item.raw_price,
                decimals: item.decimals,
                source_summary: item.summary,
            });
        },

        markAreaFromRow(row) {
            const slots = this.comparison.slots || [];
            const entries = [];
            row.cells.forEach((cell, index) => {
                if (cell && slots[index]) {
                    entries.push({ cell, slot: slots[index] });
                }
            });

            if (entries.length === 0) return;

            const primary = entries[0].slot;
            const sameSymbolEntries = entries.filter((item) => item.slot.symbol === primary.symbol);
            const prices = sameSymbolEntries.map((item) => Number(item.cell.price));
            const decimals = Math.max(...sameSymbolEntries.map((item) => Number(item.slot.decimals || 2)));
            const low = Math.min(...prices);
            const high = Math.max(...prices);
            const sourceList = sameSymbolEntries.map((item) => `${item.slot.slot_label} ${row.label}`);

            this.openCreateAreaModal({
                symbol: primary.symbol,
                title: `Area ${row.label} · ${primary.symbol}`,
                zone_type: row.pct >= 0 ? 'supply' : 'demand',
                status: 'active',
                price_low: low.toFixed(decimals),
                price_high: high.toFixed(decimals),
                decimals,
                source_summary: sourceList.join(' · '),
            });
        },

        openEditAreaModal(area) {
            this.areaFormMode = 'edit';
            this.editingAreaId = area.id;
            this.areaError = '';
            this.areaFieldErrors = {};
            this.areaForm = {
                symbol: area.symbol,
                title: area.title,
                zone_type: area.zone_type,
                status: area.status,
                price_low: area.price_low_raw,
                price_high: area.price_high_raw,
                decimals: Number(area.decimals) || 2,
                source_summary: area.source_summary || '',
                notes: area.notes || '',
            };

            if (typeof window !== 'undefined') {
                window.dispatchEvent(new CustomEvent('open-modal', { detail: 'dashboard-potential-area' }));
            }
        },

        async submitAreaForm() {
            if (this.savingArea) return false;

            const targetArea = this.areaFormMode === 'edit'
                ? this.potentialAreas.find((item) => item.id === this.editingAreaId)
                : null;
            const url = this.areaFormMode === 'edit' ? targetArea?.update_url : this.routes.storeArea;

            if (!url) return false;

            this.savingArea = true;
            this.areaError = '';
            this.areaFieldErrors = {};

            const payload = {
                symbol: String(this.areaForm.symbol || 'XAU/USD').trim().toUpperCase(),
                title: this.areaForm.title,
                zone_type: this.areaForm.zone_type,
                status: this.areaForm.status,
                price_low: Number(this.areaForm.price_low),
                price_high: Number(this.areaForm.price_high),
                decimals: Number(this.areaForm.decimals),
                source_summary: this.areaForm.source_summary || null,
                notes: this.areaForm.notes || null,
            };

            try {
                const response = await fetch(url, {
                    method: this.areaFormMode === 'edit' ? 'PATCH' : 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                    body: JSON.stringify(payload),
                });

                const data = await response.json().catch(() => ({}));

                if (!response.ok) {
                    if (response.status === 422 && data.errors) {
                        this.areaFieldErrors = Object.fromEntries(
                            Object.entries(data.errors).map(([key, messages]) => [key, messages[0]])
                        );
                        this.areaError = 'Periksa kembali isian area potensial.';
                    } else {
                        this.areaError = data.message || 'Gagal menyimpan area potensial.';
                    }
                    return false;
                }

                if (data.area) {
                    if (this.areaFormMode === 'edit') {
                        this.potentialAreas = this.potentialAreas.map((item) => (item.id === data.area.id ? data.area : item));
                    } else {
                        this.potentialAreas = [data.area, ...this.potentialAreas];
                    }
                }

                if (typeof window !== 'undefined') {
                    window.dispatchEvent(new CustomEvent('close-modal', { detail: 'dashboard-potential-area' }));
                }
                this.notify(this.areaFormMode === 'edit' ? 'Area potensial diperbarui.' : 'Area potensial ditandai.');
                return true;
            } catch {
                this.areaError = 'Koneksi terputus saat menyimpan area.';
                return false;
            } finally {
                this.savingArea = false;
            }
        },

        async updateAreaStatus(area, status) {
            if (!area?.update_url || area.status === status || this.updatingAreaIds[area.id]) return false;

            this.updatingAreaIds = { ...this.updatingAreaIds, [area.id]: true };
            try {
                const response = await fetch(area.update_url, {
                    method: 'PATCH',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                    body: JSON.stringify({ status }),
                });

                const data = await response.json().catch(() => ({}));

                if (!response.ok) {
                    this.notify(data.message || 'Gagal memperbarui status area.', true);
                    return false;
                }

                if (data.area) {
                    this.potentialAreas = this.potentialAreas.map((item) => (item.id === area.id ? data.area : item));
                    this.notify(`Status "${data.area.title}" diubah menjadi ${data.area.status_label}.`);
                }
                return true;
            } catch {
                this.notify('Koneksi terputus saat memperbarui status area.', true);
                return false;
            } finally {
                const copy = { ...this.updatingAreaIds };
                delete copy[area.id];
                this.updatingAreaIds = copy;
            }
        },

        confirmDeleteArea(area) {
            this.areaPendingDelete = area;
            if (typeof window !== 'undefined') {
                window.dispatchEvent(new CustomEvent('open-modal', { detail: 'delete-potential-area' }));
            }
        },

        async deleteConfirmedArea() {
            const target = this.areaPendingDelete;
            if (!target?.delete_url || this.deletingAreaId) return false;

            this.deletingAreaId = target.id;
            try {
                const response = await fetch(target.delete_url, {
                    method: 'DELETE',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                });

                if (!response.ok) {
                    throw new Error('Delete failed');
                }

                this.potentialAreas = this.potentialAreas.filter((item) => item.id !== target.id);
                this.areaPendingDelete = null;
                if (typeof window !== 'undefined') {
                    window.dispatchEvent(new CustomEvent('close-modal', { detail: 'delete-potential-area' }));
                }
                this.notify(`Area "${target.title}" dihapus.`);
                return true;
            } catch {
                this.notify('Gagal menghapus area potensial.', true);
                return false;
            } finally {
                this.deletingAreaId = null;
            }
        },

        destroy() {
            clearTimeout(this.noticeTimer);
            clearTimeout(this.searchDebounceTimer);
        },
    };
}
