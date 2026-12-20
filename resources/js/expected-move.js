function isNumeric(value) {
    return (typeof value === 'number' || (typeof value === 'string' && value.trim() !== ''))
        && Number.isFinite(Number(value));
}

export function validateExpectedMove({ spot, ivPercent, days }) {
    const errors = {};

    if (!isNumeric(spot) || Number(spot) <= 0) {
        errors.spot = 'Harga anchor harus berupa angka lebih besar dari 0.';
    }
    if (!isNumeric(ivPercent) || Number(ivPercent) < 0) {
        errors.ivPercent = 'Implied volatility harus berupa angka 0 atau lebih.';
    }
    if (!isNumeric(days) || !Number.isInteger(Number(days)) || Number(days) < 1 || Number(days) > 365) {
        errors.days = 'Horizon harus berupa bilangan bulat antara 1 dan 365 hari.';
    }

    return errors;
}

export function calculateExpectedMove(parameters) {
    if (Object.keys(validateExpectedMove(parameters)).length > 0) return null;

    const spot = Number(parameters.spot);
    const timeFactor = Math.sqrt(Number(parameters.days) / 365);
    const expectedMove = spot * (Number(parameters.ivPercent) / 100) * timeFactor;
    const result = {
        expectedMove,
        interval: expectedMove * 0.125,
        timeFactor,
        upper1: spot + expectedMove,
        lower1: spot - expectedMove,
        upper2: spot + 2 * expectedMove,
        lower2: spot - 2 * expectedMove,
    };

    return Object.values(result).every(Number.isFinite) ? result : null;
}

export function isDraftRecorded(draft) {
    if (!draft) return false;

    return (draft.behavior_status && draft.behavior_status !== 'untested')
        || Boolean(draft.touched_session && draft.touched_session.trim() !== '')
        || Boolean(draft.behavior_note && draft.behavior_note.trim() !== '');
}

export function countRecordedDrafts(drafts, levels) {
    if (!drafts || !Array.isArray(levels)) return 0;

    return levels.reduce((count, level) => {
        const draft = drafts[String(level.pct)];
        return count + (isDraftRecorded(draft) ? 1 : 0);
    }, 0);
}

const DEFAULT_SYMBOL_PRESETS = ['XAU/USD', 'XAG/USD', 'EUR/USD', 'GBP/USD', 'USD/JPY', 'EUR/JPY', 'BTC/USD', 'NAS100'];
const FIAT_CURRENCIES = new Set(['USD', 'EUR', 'GBP', 'AUD', 'NZD', 'CAD', 'CHF', 'JPY', 'SGD', 'HKD', 'CNH']);

export function isGoldSymbol(symbol = 'XAU/USD') {
    const normalized = String(symbol || '')
        .trim()
        .toUpperCase()
        .replace(/[/\-\s]/g, '');

    return normalized === 'XAUUSD' || normalized === 'GOLD' || normalized.startsWith('XAU');
}

export function resolveInstrumentSpec(symbol = 'XAU/USD') {
    const normalized = String(symbol || 'XAU/USD')
        .trim()
        .toUpperCase()
        .replace(/[/\-\s]/g, '');

    if (isGoldSymbol(normalized)) {
        return {
            isGold: true,
            ivLabel: 'GVZ',
            pipSize: 0.1,
            unitPlural: 'pips',
            pipNote: '1 pip = 0,10',
            defaultDecimals: 2,
        };
    }

    if (normalized === 'XAGUSD' || normalized === 'SILVER' || normalized.startsWith('XAG')) {
        return {
            isGold: false,
            ivLabel: 'IV',
            pipSize: 0.01,
            unitPlural: 'pips',
            pipNote: '1 pip = 0,01',
            defaultDecimals: 3,
        };
    }

    if (normalized.length === 6) {
        const base = normalized.slice(0, 3);
        const quote = normalized.slice(3, 6);
        if (FIAT_CURRENCIES.has(base) && FIAT_CURRENCIES.has(quote)) {
            if (quote === 'JPY') {
                return {
                    isGold: false,
                    ivLabel: 'IV',
                    pipSize: 0.01,
                    unitPlural: 'pips',
                    pipNote: '1 pip = 0,01',
                    defaultDecimals: 3,
                };
            }

            return {
                isGold: false,
                ivLabel: 'IV',
                pipSize: 0.0001,
                unitPlural: 'pips',
                pipNote: '1 pip = 0,0001',
                defaultDecimals: 5,
            };
        }
    }

    return {
        isGold: false,
        ivLabel: 'IV',
        pipSize: 1,
        unitPlural: 'poin',
        pipNote: '1 poin = 1,00',
        defaultDecimals: 2,
    };
}

export function suggestSnapshotTitle({ symbol = 'XAU/USD', days = '1', spot = '', sessionDate = '' }) {
    const cleanSymbol = (symbol || 'XAU/USD').trim().toUpperCase();
    const numericDays = Number(days);
    const horizon = numericDays === 1 ? 'Harian' : numericDays === 5 ? 'Mingguan' : `${days} Hari`;
    const datePart = sessionDate ? ` · ${sessionDate}` : '';
    const spotPart = spot ? ` · ${spot}` : '';

    return `${cleanSymbol} ${horizon}${datePart}${spotPart}`;
}

const defaultBehaviorStatuses = {
    untested: { label: 'Belum Tersentuh', description: 'Harga belum menguji level ini', badge_class: 'border-slate-200 bg-slate-100 text-slate-700' },
    rejection: { label: 'Mantul / Rejection', description: 'Harga menyentuh level lalu berbalik arah', badge_class: 'border-emerald-200 bg-emerald-50 text-emerald-800' },
    breakout: { label: 'Tembus / Breakout', description: 'Harga menembus level dan melanjutkan arah', badge_class: 'border-teal-200 bg-teal-50 text-teal-800' },
    sweep: { label: 'Liquidity Sweep / Fakeout', description: 'Harga menembus singkat lalu kembali masuk area', badge_class: 'border-amber-200 bg-amber-50 text-amber-900' },
    consolidation: { label: 'Konsolidasi / Sideways', description: 'Harga tertahan dan bergerak sempit di sekitar level', badge_class: 'border-sky-200 bg-sky-50 text-sky-800' },
    retest: { label: 'Retest / Konfirmasi', description: 'Harga menguji ulang level setelah breakout', badge_class: 'border-indigo-200 bg-indigo-50 text-indigo-800' },
    magnet: { label: 'Magnet / Equilibrium', description: 'Harga kembali tertarik mendekati level ini', badge_class: 'border-violet-200 bg-violet-50 text-violet-800' },
    other: { label: 'Lainnya', description: 'Perilaku khusus sesuai catatan', badge_class: 'border-rose-200 bg-rose-50 text-rose-800' },
};

const defaultMarketBiases = {
    neutral: { label: 'Belum Ditentukan', badge_class: 'border-slate-200 bg-slate-100 text-slate-700' },
    bullish: { label: 'Bullish', badge_class: 'border-emerald-200 bg-emerald-50 text-emerald-800' },
    bearish: { label: 'Bearish', badge_class: 'border-rose-200 bg-rose-50 text-rose-800' },
    sideways: { label: 'Sideways / Range', badge_class: 'border-amber-200 bg-amber-50 text-amber-900' },
};

// Deskripsi dipetakan per persentase agar fungsi level atas dan bawah tetap berbeda.
const levelDescriptions = {
    '200': 'Upper Extreme (+2σ) — Batas Ekspansi Maksimal',
    '187.5': 'Zona Exhaustion Ekstrem Atas / Sweep −2σ',
    '175': 'Kuartal Akhir Ekstensi Atas (+1.75σ)',
    '162.5': 'Sub-Grid Ekstensi Volatilitas Tinggi',
    '150': 'Mid-Extension Atas (+1.5σ) — Target Berita Besar',
    '137.5': 'Sub-Grid Ekstensi Lanjutan Atas',
    '125': 'Kuartal Awal Ekstensi Atas (+1.25σ)',
    '112.5': 'Batas Awal Ekstensi di Luar +1σ',
    '100': 'Key Resistance Utama (+1σ) — Batas Atas Wajar',
    '87.5': 'Zona Reversal Ekstrem Atas / Sweep Area',
    '75': 'Kuartal Atas — Zona Reaksi & Konfluensi VAH',
    '62.5': 'Zona Reaksi Atas / Batas Konsolidasi',
    '50': 'Mid-Upper (+0.5σ) — Titik Tengah Area Premium',
    '37.5': 'Area Transisi Sesi Asia–London',
    '25': 'Kuartal Awal Atas / Target TP1 Scalping',
    '12.5': 'Batas Awal Ekspansi Naik',
    '0': 'Equilibrium (Anchor / Daily Open) — Magnet Harga',
    '-12.5': 'Batas Awal Ekstansi Turun',
    '-25': 'Kuartal Awal Bawah / Target TP1 Scalping',
    '-37.5': 'Area Transisi Bawah',
    '-50': 'Mid-Lower (−0.5σ) — Titik Tengah Area Discount',
    '-62.5': 'Zona Reaksi Bawah / Area Liquidity Sweep',
    '-75': 'Kuartal Bawah — Zona Reaksi & Konfluensi VAL',
    '-87.5': 'Zona Reversal Ekstrem Bawah',
    '-100': 'Key Support Utama (−1σ) — Batas Bawah Wajar',
    '-112.5': 'Batas Awal Ekstensi di Bawah −1σ',
    '-125': 'Kuartal Awal Ekstensi Bawah (−1.25σ)',
    '-137.5': 'Sub-Grid Ekstensi Lanjutan Bawah',
    '-150': 'Mid-Extension Bawah (−1.5σ) — Target Berita Besar',
    '-162.5': 'Sub-Grid Ekstensi Volatilitas Tinggi',
    '-175': 'Kuartal Akhir Ekstensi Bawah (−1.75σ)',
    '-187.5': 'Zona Exhaustion Ekstrem Bawah',
    '-200': 'Lower Extreme (−2σ) — Batas Ekspansi Bawah',
};

function getCsrfToken() {
    if (typeof document === 'undefined') return '';
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

function readBootstrapData() {
    if (typeof document === 'undefined') return null;
    const node = document.getElementById('em-bootstrap');
    if (!node) return null;

    try {
        return JSON.parse(node.textContent || '{}');
    } catch {
        return null;
    }
}

export default function expectedMoveCalculator() {
    return {
        symbol: 'XAU/USD',
        lastSyncedSymbol: 'XAU/USD',
        symbolPresets: DEFAULT_SYMBOL_PRESETS,
        spot: '3785.665',
        ivPercent: '30.59',
        days: '1',
        decimals: 2,
        showExtremes: true,
        utcClock: '--:--:-- UTC',
        clockTimer: null,
        notice: '',
        noticeError: false,
        noticeTimer: null,

        recordBeforeSave: false,
        levelDrafts: {},
        behaviorStatuses: defaultBehaviorStatuses,
        marketBiases: defaultMarketBiases,
        savedSnapshots: [],
        totalSavedCount: 0,
        routes: { snapshotsIndex: '', snapshotsStore: '', goldHistory: '', gvzImport: '' },
        todayDate: '',

        goldHistory: {
            timezone: 'Asia/Makassar',
            selected_date: '',
            filters: { date: '', from: '', to: '', only_open: false },
            gvz_stale: false,
            open_stale: false,
            open_history_stale: false,
            gvz_imported_count: 0,
            selected: null,
            nearest_gvz: null,
            latest: null,
            records: [],
            total_records: 0,
            date_bounds: { min: null, max: null },
        },
        goldDate: '',
        goldFrom: '',
        goldTo: '',
        goldOnlyOpen: false,
        goldHistoryOpen: false,
        loadingGoldHistory: false,
        goldHistoryError: '',
        importingGvz: false,
        gvzImportError: '',
        gvzImportSuccess: '',

        searchQuery: '',
        filterBias: 'all',
        filterOnlyRecorded: false,
        loadingSnapshots: false,
        snapshotsError: '',
        searchDebounceTimer: null,

        savingSnapshot: false,
        saveError: '',
        saveFieldErrors: {},
        saveForm: {
            title: '',
            symbol: 'XAU/USD',
            session_date: '',
            market_bias: 'neutral',
            notes: '',
        },

        snapshotPendingDelete: null,
        deletingSnapshotId: null,

        init() {
            const updateClock = () => { this.utcClock = new Date().toISOString().slice(11, 19) + ' UTC'; };
            updateClock();
            this.clockTimer = setInterval(updateClock, 1000);

            const bootstrap = readBootstrapData();
            if (!bootstrap) return;

            if (Array.isArray(bootstrap.snapshots)) {
                this.savedSnapshots = bootstrap.snapshots;
            }
            if (typeof bootstrap.totalSavedCount === 'number') {
                this.totalSavedCount = bootstrap.totalSavedCount;
            }
            if (bootstrap.behaviorStatuses) {
                this.behaviorStatuses = bootstrap.behaviorStatuses;
            }
            if (bootstrap.marketBiases) {
                this.marketBiases = bootstrap.marketBiases;
            }
            if (Array.isArray(bootstrap.symbolPresets) && bootstrap.symbolPresets.length > 0) {
                this.symbolPresets = bootstrap.symbolPresets;
            }
            if (bootstrap.routes) {
                this.routes = bootstrap.routes;
            }
            if (bootstrap.todayDate) {
                this.todayDate = bootstrap.todayDate;
                this.saveForm.session_date = bootstrap.todayDate;
            }
            if (bootstrap.goldHistory) {
                this.applyGoldHistoryPayload(bootstrap.goldHistory);
            }
            if (bootstrap.preloaded) {
                this.applyParameters(bootstrap.preloaded);
                this.notify(`Parameter dimuat: ${bootstrap.preloaded.title}`);
            }
        },

        notify(message, error = false) {
            clearTimeout(this.noticeTimer);
            this.notice = message;
            this.noticeError = error;
            this.noticeTimer = setTimeout(() => { this.notice = ''; }, 3500);
        },

        async copyAll(format = 'text') {
            if (!this.result) return false;
            return this.copyText(format === 'csv' ? this.exportCsv : this.exportText,
                format === 'csv' ? 'Daftar angka harga' : 'Semua level yang ditampilkan');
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
            this.notify(copied ? `Tersalin: ${label}` : 'Gagal menyalin. Izinkan akses clipboard atau salin harga secara manual.', !copied);
            return copied;
        },

        get activeSymbol() {
            return (this.symbol || 'XAU/USD').trim().toUpperCase();
        },

        get instrumentSpec() {
            return resolveInstrumentSpec(this.activeSymbol);
        },

        get errors() {
            return validateExpectedMove(this);
        },

        get result() {
            return calculateExpectedMove(this);
        },

        get regime() {
            const ivLabel = this.instrumentSpec.ivLabel;
            if (this.errors.ivPercent) {
                return {
                    key: 'invalid',
                    label: `Isi nilai ${ivLabel}`,
                    hint: 'Masukkan implied volatility tahunan untuk melihat rezim volatilitas.',
                };
            }

            const iv = Number(this.ivPercent);
            if (this.instrumentSpec.isGold) {
                if (iv < 14) return { key: 'low', label: 'Volatilitas rendah', hint: 'GVZ < 14%: estimasi rentang lebih sempit. Tetap tunggu konfirmasi harga; volatilitas rendah bukan jaminan pantulan.' };
                if (iv <= 19) return { key: 'normal', label: 'Volatilitas normal', hint: 'GVZ 14–19%: gunakan level sebagai referensi bersama struktur harga dan volume, bukan sinyal entry otomatis.' };
                return { key: 'high', label: 'Volatilitas tinggi', hint: 'GVZ > 19%: estimasi rentang lebih lebar. Perhatikan risiko lonjakan harga dan sesuaikan ukuran posisi.' };
            }

            if (iv < 14) return { key: 'low', label: 'Volatilitas rendah', hint: 'IV < 14%: rentang harga relatif sempit (umum pada mayor FX). Tetap tunggu konfirmasi struktur harga.' };
            if (iv <= 19) return { key: 'normal', label: 'Volatilitas normal', hint: 'IV 14–19%: volatilitas menengah. Gunakan level sebagai area referensi bersama struktur harga dan volume.' };
            return { key: 'high', label: 'Volatilitas tinggi', hint: 'IV > 19%: estimasi rentang lebih lebar (umum pada komoditas, indeks, atau kripto). Sesuaikan ukuran posisi.' };
        },

        get exportCsv() {
            return this.levels.map((level) => level.rawPrice).join(', ');
        },

        get exportText() {
            if (!this.result) return '';
            const sym = this.activeSymbol;
            const ivLabel = this.instrumentSpec.ivLabel;
            const header = `${sym} Market Maker Level (T=${this.days} hari | Anchor: ${this.spot} | ${ivLabel}: ${this.ivPercent}%)`;
            return header + '\nRumus: S × (IV / 100) × √(T / 365)\n'
                + this.levels.map((level) => `${level.label} (${level.sigma}): ${level.rawPrice}`).join('\n');
        },

        formatPrice(value, decimals = this.decimals) {
            if (!Number.isFinite(value)) return '—';
            return value.toLocaleString('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
        },

        updateSymbol(value) {
            const prevDefault = resolveInstrumentSpec(this.lastSyncedSymbol || this.symbol).defaultDecimals;
            this.symbol = value;
            const clean = this.activeSymbol;
            this.saveForm.symbol = clean;
            this.lastSyncedSymbol = clean;
            const nextDefault = resolveInstrumentSpec(clean).defaultDecimals;
            if (this.decimals === prevDefault && nextDefault !== prevDefault) {
                this.decimals = nextDefault;
            }
        },

        selectSymbolPreset(preset) {
            const clean = String(preset || 'XAU/USD').trim().toUpperCase();
            this.symbol = clean;
            this.saveForm.symbol = clean;
            this.lastSyncedSymbol = clean;
            this.decimals = resolveInstrumentSpec(clean).defaultDecimals;
        },

        applyParameters(params) {
            if (params.symbol) {
                const clean = String(params.symbol).trim().toUpperCase();
                if (clean) {
                    this.symbol = clean;
                    this.saveForm.symbol = clean;
                    this.lastSyncedSymbol = clean;
                }
            }
            this.spot = String(params.spot);
            this.ivPercent = String(params.ivPercent);
            this.days = String(params.days);
            const parsedDecimals = Number(params.decimals);
            this.decimals = [2, 3, 4, 5].includes(parsedDecimals) ? parsedDecimals : 2;
            this.showExtremes = Boolean(params.showExtremes);
        },

        resetSample() {
            this.symbol = 'XAU/USD';
            this.saveForm.symbol = 'XAU/USD';
            this.lastSyncedSymbol = 'XAU/USD';
            this.spot = '3785.665';
            this.ivPercent = '30.59';
            this.days = '1';
            this.decimals = 2;
            this.showExtremes = true;
        },

        draftStatus(pct) {
            return this.levelDrafts[String(pct)]?.behavior_status ?? 'untested';
        },

        draftSession(pct) {
            return this.levelDrafts[String(pct)]?.touched_session ?? '';
        },

        draftNote(pct) {
            return this.levelDrafts[String(pct)]?.behavior_note ?? '';
        },

        isDraftLevelRecorded(pct) {
            return isDraftRecorded(this.levelDrafts[String(pct)]);
        },

        setDraftField(pct, field, value) {
            const key = String(pct);
            const current = this.levelDrafts[key] ?? {
                behavior_status: 'untested',
                touched_session: '',
                behavior_note: '',
            };
            this.levelDrafts = {
                ...this.levelDrafts,
                [key]: { ...current, [field]: value },
            };
        },

        clearDraftBehaviors() {
            this.levelDrafts = {};
        },

        get recordedDraftCount() {
            return countRecordedDrafts(this.levelDrafts, this.levels);
        },

        openSaveModal() {
            if (!this.result) return;
            this.saveError = '';
            this.saveFieldErrors = {};

            if (this.saveForm.symbol === this.lastSyncedSymbol && this.activeSymbol !== this.lastSyncedSymbol) {
                this.saveForm.symbol = this.activeSymbol;
                this.lastSyncedSymbol = this.activeSymbol;
            } else if (!this.saveForm.symbol?.trim()) {
                this.saveForm.symbol = this.activeSymbol;
                this.lastSyncedSymbol = this.activeSymbol;
            }

            if (!this.saveForm.session_date && this.todayDate) {
                this.saveForm.session_date = this.todayDate;
            }
            if (!this.saveForm.title.trim()) {
                this.saveForm.title = suggestSnapshotTitle({
                    symbol: this.saveForm.symbol || this.activeSymbol,
                    days: this.days,
                    spot: this.spot,
                    sessionDate: this.saveForm.session_date,
                });
            }

            if (typeof window !== 'undefined') {
                window.dispatchEvent(new CustomEvent('open-modal', { detail: 'save-expected-move' }));
            }
        },

        async submitSnapshot() {
            if (!this.result || !this.routes.snapshotsStore || this.savingSnapshot) return false;

            this.savingSnapshot = true;
            this.saveError = '';
            this.saveFieldErrors = {};

            const submittedSymbol = (this.saveForm.symbol || this.activeSymbol).trim().toUpperCase();

            const payload = {
                title: this.saveForm.title,
                symbol: submittedSymbol,
                session_date: this.saveForm.session_date || null,
                market_bias: this.saveForm.market_bias || 'neutral',
                notes: this.saveForm.notes || null,
                spot_price: Number(this.spot),
                iv_percent: Number(this.ivPercent),
                days: Number(this.days),
                decimals: Number(this.decimals),
                show_extremes: Boolean(this.showExtremes),
                levels: this.levels.map((level) => ({
                    pct: level.pct,
                    behavior_status: this.draftStatus(level.pct),
                    touched_session: this.draftSession(level.pct),
                    behavior_note: this.draftNote(level.pct),
                })),
            };

            try {
                const response = await fetch(this.routes.snapshotsStore, {
                    method: 'POST',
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
                        this.saveFieldErrors = Object.fromEntries(
                            Object.entries(data.errors).map(([key, messages]) => [key, messages[0]])
                        );
                        this.saveError = 'Periksa kembali isian formulir simpan level.';
                    } else {
                        this.saveError = data.message || 'Gagal menyimpan level. Silakan coba lagi.';
                    }
                    return false;
                }

                if (data.snapshot) {
                    this.savedSnapshots = [data.snapshot, ...this.savedSnapshots].slice(0, 12);
                    this.totalSavedCount += 1;
                }

                this.symbol = submittedSymbol;
                this.saveForm.symbol = submittedSymbol;
                this.lastSyncedSymbol = submittedSymbol;
                this.saveForm.title = '';
                this.saveForm.notes = '';
                this.saveForm.market_bias = 'neutral';
                this.clearDraftBehaviors();
                this.recordBeforeSave = false;

                if (typeof window !== 'undefined') {
                    window.dispatchEvent(new CustomEvent('close-modal', { detail: 'save-expected-move' }));
                }
                this.notify('Level dan catatan perilaku tersimpan.');
                return true;
            } catch {
                this.saveError = 'Koneksi terputus saat menyimpan. Coba beberapa saat lagi.';
                return false;
            } finally {
                this.savingSnapshot = false;
            }
        },

        queueSnapshotSearch() {
            clearTimeout(this.searchDebounceTimer);
            this.searchDebounceTimer = setTimeout(() => {
                this.fetchSavedSnapshots();
            }, 250);
        },

        async fetchSavedSnapshots() {
            if (!this.routes.snapshotsIndex) return;

            this.loadingSnapshots = true;
            this.snapshotsError = '';

            try {
                const params = new URLSearchParams();
                if (this.searchQuery.trim() !== '') {
                    params.set('q', this.searchQuery.trim());
                }
                if (this.filterBias !== 'all') {
                    params.set('bias', this.filterBias);
                }
                if (this.filterOnlyRecorded) {
                    params.set('only_recorded', '1');
                }

                const url = `${this.routes.snapshotsIndex}?${params.toString()}`;
                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                });

                if (!response.ok) {
                    throw new Error('Failed to load snapshots');
                }

                const data = await response.json();
                this.savedSnapshots = Array.isArray(data.snapshots) ? data.snapshots : [];
                if (data.meta && typeof data.meta.total === 'number'
                    && this.searchQuery.trim() === '' && this.filterBias === 'all' && !this.filterOnlyRecorded) {
                    this.totalSavedCount = data.meta.total;
                }
            } catch {
                this.snapshotsError = 'Gagal memuat daftar level tersimpan. Muat ulang halaman jika berlanjut.';
            } finally {
                this.loadingSnapshots = false;
            }
        },

        loadSnapshotIntoCalculator(snapshot) {
            this.applyParameters({
                symbol: snapshot.symbol,
                spot: snapshot.spot_raw || snapshot.spot_price,
                ivPercent: snapshot.iv_formatted || snapshot.iv_percent,
                days: snapshot.days,
                decimals: snapshot.decimals,
                showExtremes: snapshot.show_extremes,
            });
            this.saveForm.title = '';
            this.notify(`Parameter dimuat: ${snapshot.title}`);

            if (typeof document !== 'undefined') {
                const target = document.getElementById('parameters-heading');
                const reduced = typeof window !== 'undefined'
                    && window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches;
                target?.scrollIntoView({ behavior: reduced ? 'auto' : 'smooth', block: 'start' });
            }
        },

        get activeGoldGvz() {
            const selected = this.goldHistory.selected;
            if (selected?.gvz_raw) {
                return { ...selected, isNearestFallback: false };
            }
            const nearest = this.goldHistory.nearest_gvz;
            if (nearest?.gvz_raw) {
                return { ...nearest, isNearestFallback: true };
            }
            if (!this.goldHistory.filters?.date && this.goldHistory.latest?.gvz_raw) {
                return {
                    gvz_formatted: this.goldHistory.latest.gvz_formatted,
                    gvz_raw: this.goldHistory.latest.gvz_raw,
                    date_display: this.goldHistory.latest.gvz_as_of_display,
                    isNearestFallback: false,
                };
            }
            return null;
        },

        get activeGoldOpen() {
            const selected = this.goldHistory.selected;
            if (selected?.daily_open_raw) {
                return selected;
            }
            if (!this.goldHistory.filters?.date && this.goldHistory.latest?.daily_open_raw) {
                return {
                    daily_open_formatted: this.goldHistory.latest.daily_open_formatted,
                    daily_open_raw: this.goldHistory.latest.daily_open_raw,
                    open_at_display: this.goldHistory.latest.open_at_display,
                    date_display: this.goldHistory.selected_date,
                };
            }
            return null;
        },

        applyGoldHistoryPayload(payload) {
            this.goldHistory = payload;
            this.goldDate = payload.filters?.date || payload.selected_date || '';
            this.goldFrom = payload.filters?.from || '';
            this.goldTo = payload.filters?.to || '';
            this.goldOnlyOpen = Boolean(payload.filters?.only_open);
        },

        async fetchGoldHistory(overrides = {}) {
            if (!this.routes.goldHistory) return false;

            const date = overrides.date !== undefined ? overrides.date : this.goldDate;
            const from = overrides.from !== undefined ? overrides.from : this.goldFrom;
            const to = overrides.to !== undefined ? overrides.to : this.goldTo;
            const onlyOpen = overrides.onlyOpen !== undefined ? overrides.onlyOpen : this.goldOnlyOpen;

            this.loadingGoldHistory = true;
            this.goldHistoryError = '';

            try {
                const params = new URLSearchParams();
                if (date) params.set('date', date);
                if (from) params.set('from', from);
                if (to) params.set('to', to);
                if (onlyOpen) params.set('only_open', '1');

                const query = params.toString();
                const url = query ? `${this.routes.goldHistory}?${query}` : this.routes.goldHistory;
                const response = await fetch(url, { headers: { Accept: 'application/json' } });

                if (!response.ok) {
                    throw new Error('Failed to load gold history');
                }

                const data = await response.json();
                this.applyGoldHistoryPayload(data);
                return true;
            } catch {
                this.goldHistoryError = 'Gagal memuat riwayat GVZ dan Daily Open. Coba beberapa saat lagi.';
                return false;
            } finally {
                this.loadingGoldHistory = false;
            }
        },

        selectGoldDate(dateStr) {
            this.goldDate = dateStr || '';
            return this.fetchGoldHistory({ date: this.goldDate });
        },

        stepGoldDate(deltaDays) {
            const current = this.goldDate || this.goldHistory.selected_date || this.todayDate;
            if (!current) return false;

            const records = Array.isArray(this.goldHistory.records) ? this.goldHistory.records : [];
            const idx = records.findIndex((row) => row.date === current);
            if (idx >= 0) {
                const targetIdx = idx - deltaDays;
                if (targetIdx >= 0 && targetIdx < records.length) {
                    return this.selectGoldDate(records[targetIdx].date);
                }
            }

            const [y, m, d] = current.split('-').map(Number);
            if (!y || !m || !d) return false;
            const shifted = new Date(Date.UTC(y, m - 1, d + deltaDays));
            const nextIso = shifted.toISOString().slice(0, 10);
            if (this.todayDate && nextIso > this.todayDate) return false;

            return this.selectGoldDate(nextIso);
        },

        resetGoldDateFilters() {
            this.goldDate = '';
            this.goldFrom = '';
            this.goldTo = '';
            this.goldOnlyOpen = false;
            return this.fetchGoldHistory({ date: '', from: '', to: '', onlyOpen: false });
        },

        applyGoldToCalculator({ spot = null, ivPercent = null, label = '' } = {}) {
            this.symbol = 'XAU/USD';
            this.saveForm.symbol = 'XAU/USD';
            this.lastSyncedSymbol = 'XAU/USD';
            this.decimals = 2;
            if (spot !== null && spot !== undefined && spot !== '') {
                this.spot = String(spot);
            }
            if (ivPercent !== null && ivPercent !== undefined && ivPercent !== '') {
                this.ivPercent = String(ivPercent);
            }
            this.notify(label ? `Diterapkan ke kalkulator: ${label}` : 'Data XAU/USD diterapkan ke kalkulator.');
        },

        openImportGvzModal() {
            this.gvzImportError = '';
            if (this.$refs.gvzCsvInput) {
                this.$refs.gvzCsvInput.value = '';
            }
            if (typeof window !== 'undefined') {
                window.dispatchEvent(new CustomEvent('open-modal', { detail: 'import-gvz-csv' }));
            }
        },

        async submitGvzCsv() {
            const input = this.$refs.gvzCsvInput;
            const file = input?.files?.[0];

            if (!file) {
                this.gvzImportError = 'Pilih file CSV GVZ terlebih dahulu.';
                return false;
            }
            if (!this.routes.gvzImport || this.importingGvz) {
                return false;
            }

            this.importingGvz = true;
            this.gvzImportError = '';

            const formData = new FormData();
            formData.append('file', file);
            if (this.goldDate) formData.append('date', this.goldDate);
            if (this.goldFrom) formData.append('from', this.goldFrom);
            if (this.goldTo) formData.append('to', this.goldTo);
            if (this.goldOnlyOpen) formData.append('only_open', '1');

            try {
                const response = await fetch(this.routes.gvzImport, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                    body: formData,
                });

                const data = await response.json().catch(() => ({}));

                if (!response.ok) {
                    this.gvzImportError = data.errors?.file?.[0] || data.message || 'Gagal mengimpor file CSV GVZ.';
                    return false;
                }

                if (data.goldHistory) {
                    this.applyGoldHistoryPayload(data.goldHistory);
                }

                this.gvzImportSuccess = data.message || 'Import CSV GVZ selesai.';
                this.goldHistoryOpen = true;
                if (input) input.value = '';

                if (typeof window !== 'undefined') {
                    window.dispatchEvent(new CustomEvent('close-modal', { detail: 'import-gvz-csv' }));
                }
                this.notify(this.gvzImportSuccess);
                return true;
            } catch {
                this.gvzImportError = 'Koneksi terputus saat mengunggah CSV.';
                return false;
            } finally {
                this.importingGvz = false;
            }
        },

        confirmDeleteSnapshot(snapshot) {
            this.snapshotPendingDelete = snapshot;
            if (typeof window !== 'undefined') {
                window.dispatchEvent(new CustomEvent('open-modal', { detail: 'delete-expected-move-snapshot' }));
            }
        },

        async deleteConfirmedSnapshot() {
            const target = this.snapshotPendingDelete;
            if (!target || this.deletingSnapshotId) return false;

            this.deletingSnapshotId = target.id;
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

                this.savedSnapshots = this.savedSnapshots.filter((item) => item.id !== target.id);
                this.totalSavedCount = Math.max(0, this.totalSavedCount - 1);
                this.snapshotPendingDelete = null;
                if (typeof window !== 'undefined') {
                    window.dispatchEvent(new CustomEvent('close-modal', { detail: 'delete-expected-move-snapshot' }));
                }
                this.notify(`Catatan "${target.title}" dihapus.`);
                return true;
            } catch {
                this.notify('Gagal menghapus catatan level.', true);
                return false;
            } finally {
                this.deletingSnapshotId = null;
            }
        },

        destroy() {
            clearInterval(this.clockTimer);
            clearTimeout(this.noticeTimer);
            clearTimeout(this.searchDebounceTimer);
        },

        get levels() {
            const result = this.result;
            if (!result) return [];

            const limit = this.showExtremes ? 16 : 8;
            return Array.from({ length: limit * 2 + 1 }, (_, index) => {
                const step = limit - index;
                const absoluteStep = Math.abs(step);
                const multiplier = step / 8;
                const pct = step * 12.5;
                const sign = step > 0 ? '+' : '';
                const price = Number(this.spot) + multiplier * result.expectedMove;
                const tier = step === 0 ? 'anchor' : absoluteStep > 8 ? 'extreme'
                    : [4, 8].includes(absoluteStep) ? 'major'
                    : [5, 6].includes(absoluteStep) ? 'reaction' : 'minor';

                return {
                    pct,
                    price,
                    tier,
                    label: `${sign}${pct.toFixed(1)}%`,
                    sigma: `${sign}${multiplier.toFixed(3)}σ`,
                    description: levelDescriptions[pct],
                    rawPrice: price.toFixed(this.decimals),
                };
            });
        },
    };
}
