import { isGoldSymbol } from './expected-move.js';

export function isLevelRecorded(level) {
    if (!level) return false;

    return (level.behavior_status && level.behavior_status !== 'untested')
        || Boolean(level.touched_session && String(level.touched_session).trim() !== '')
        || Boolean(level.behavior_note && String(level.behavior_note).trim() !== '');
}

export function summarizeLevelBehaviors(levels) {
    const counts = {
        total: Array.isArray(levels) ? levels.length : 0,
        recorded: 0,
        untested: 0,
        rejection: 0,
        breakout: 0,
        sweep: 0,
        consolidation: 0,
        retest: 0,
        magnet: 0,
        other: 0,
    };

    if (!Array.isArray(levels)) return counts;

    for (const level of levels) {
        const status = level.behavior_status || 'untested';
        if (Object.prototype.hasOwnProperty.call(counts, status)) {
            counts[status] += 1;
        } else {
            counts.other += 1;
        }
        if (isLevelRecorded(level)) {
            counts.recorded += 1;
        }
    }

    return counts;
}

export function filterSnapshotLevels(levels, { search = '', viewFilter = 'all', statusFilter = 'all' } = {}) {
    if (!Array.isArray(levels)) return [];

    const needle = String(search || '').trim().toLowerCase();

    return levels.filter((level) => {
        if (viewFilter === 'recorded' && !isLevelRecorded(level)) {
            return false;
        }
        if (viewFilter === 'untested' && isLevelRecorded(level)) {
            return false;
        }
        if (viewFilter === 'key' && !['anchor', 'major', 'reaction'].includes(level.tier)) {
            return false;
        }
        if (statusFilter !== 'all' && level.behavior_status !== statusFilter) {
            return false;
        }
        if (needle !== '') {
            const haystack = [
                level.label,
                level.sigma,
                level.price_formatted,
                level.raw_price,
                level.default_description,
                level.touched_session,
                level.behavior_note,
            ]
                .filter(Boolean)
                .join(' ')
                .toLowerCase();

            if (!haystack.includes(needle)) {
                return false;
            }
        }

        return true;
    });
}

export function formatSnapshotReport(snapshot, levels, behaviorStatuses) {
    if (!snapshot || !Array.isArray(levels)) return '';

    const ivLabel = isGoldSymbol(snapshot.symbol) ? 'GVZ' : 'IV';
    const lines = [
        `${snapshot.title} (${snapshot.symbol})`,
        `Anchor: ${snapshot.spot_formatted} | ${ivLabel}: ${snapshot.iv_formatted}% | Horizon: ${snapshot.days} hari | 1σ: ±${snapshot.expected_move_formatted}`,
    ];

    if (snapshot.session_date) {
        lines.push(`Tanggal: ${snapshot.session_date} | Bias: ${snapshot.market_bias_label}`);
    }
    if (snapshot.notes) {
        lines.push(`Catatan umum: ${snapshot.notes}`);
    }

    lines.push('');
    for (const level of levels) {
        const statusLabel = behaviorStatuses?.[level.behavior_status]?.label || level.behavior_status;
        const extras = [];
        if (isLevelRecorded(level)) {
            extras.push(statusLabel);
        }
        if (level.touched_session) {
            extras.push(`Sesi: ${level.touched_session}`);
        }
        if (level.behavior_note) {
            extras.push(level.behavior_note);
        }
        const suffix = extras.length > 0 ? ` — [${extras.join(' | ')}]` : '';
        lines.push(`${level.label} (${level.sigma}): ${level.raw_price}${suffix}`);
    }

    return lines.join('\n');
}

function getCsrfToken() {
    if (typeof document === 'undefined') return '';
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

function readSnapshotBootstrap() {
    if (typeof document === 'undefined') return null;
    const node = document.getElementById('em-snapshot-bootstrap');
    if (!node) return null;

    try {
        return JSON.parse(node.textContent || '{}');
    } catch {
        return null;
    }
}

export default function expectedMoveSnapshotDetail() {
    return {
        snapshot: null,
        levels: [],
        baselineById: {},
        behaviorStatuses: {},
        marketBiases: {},
        updateUrl: '',

        metadataForm: {
            title: '',
            symbol: 'XAU/USD',
            session_date: '',
            market_bias: 'neutral',
            notes: '',
        },
        savingMetadata: false,
        metadataError: '',
        metadataFieldErrors: {},

        searchQuery: '',
        viewFilter: 'all',
        statusFilter: 'all',

        savingLevelIds: {},
        savedLevelIds: {},
        savingAllLevels: false,
        levelsError: '',

        notice: '',
        noticeError: false,
        noticeTimer: null,

        init() {
            const bootstrap = readSnapshotBootstrap();
            if (!bootstrap) return;

            this.snapshot = bootstrap.snapshot || null;
            this.behaviorStatuses = bootstrap.behaviorStatuses || {};
            this.marketBiases = bootstrap.marketBiases || {};
            this.updateUrl = bootstrap.updateUrl || '';

            if (this.snapshot) {
                this.metadataForm = {
                    title: this.snapshot.title || '',
                    symbol: this.snapshot.symbol || 'XAU/USD',
                    session_date: this.snapshot.session_date || '',
                    market_bias: this.snapshot.market_bias || 'neutral',
                    notes: this.snapshot.notes || '',
                };
            }

            if (Array.isArray(bootstrap.levels)) {
                this.levels = bootstrap.levels.map((level) => ({
                    ...level,
                    touched_session: level.touched_session || '',
                    behavior_note: level.behavior_note || '',
                }));
                this.syncBaseline(this.levels);
            }
        },

        syncBaseline(levels) {
            const next = {};
            for (const level of levels) {
                next[level.id] = {
                    behavior_status: level.behavior_status,
                    touched_session: level.touched_session || '',
                    behavior_note: level.behavior_note || '',
                };
            }
            this.baselineById = next;
        },

        isLevelDirty(level) {
            const baseline = this.baselineById[level.id];
            if (!baseline) return false;

            return baseline.behavior_status !== level.behavior_status
                || baseline.touched_session !== (level.touched_session || '')
                || baseline.behavior_note !== (level.behavior_note || '');
        },

        get dirtyLevels() {
            return this.levels.filter((level) => this.isLevelDirty(level));
        },

        get hasUnsavedLevels() {
            return this.dirtyLevels.length > 0;
        },

        get filteredLevels() {
            return filterSnapshotLevels(this.levels, {
                search: this.searchQuery,
                viewFilter: this.viewFilter,
                statusFilter: this.statusFilter,
            });
        },

        get behaviorSummary() {
            return summarizeLevelBehaviors(this.levels);
        },

        levelRecorded(level) {
            return isLevelRecorded(level);
        },

        behaviorLabel(statusKey) {
            return this.behaviorStatuses[statusKey]?.label || statusKey;
        },

        behaviorBadgeClass(statusKey) {
            return this.behaviorStatuses[statusKey]?.badge_class || 'border-slate-200 bg-slate-100 text-slate-700';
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
            this.notify(copied ? `Tersalin: ${label}` : 'Gagal menyalin. Salin secara manual.', !copied);
            return copied;
        },

        async copyReport() {
            const text = formatSnapshotReport(this.snapshot, this.levels, this.behaviorStatuses);
            return this.copyText(text, 'Semua level & perilaku');
        },

        async saveMetadata() {
            if (!this.updateUrl || this.savingMetadata) return false;

            this.savingMetadata = true;
            this.metadataError = '';
            this.metadataFieldErrors = {};

            try {
                const response = await fetch(this.updateUrl, {
                    method: 'PATCH',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                    body: JSON.stringify({
                        title: this.metadataForm.title,
                        symbol: this.metadataForm.symbol,
                        session_date: this.metadataForm.session_date || null,
                        market_bias: this.metadataForm.market_bias,
                        notes: this.metadataForm.notes || null,
                    }),
                });

                const data = await response.json().catch(() => ({}));

                if (!response.ok) {
                    if (response.status === 422 && data.errors) {
                        this.metadataFieldErrors = Object.fromEntries(
                            Object.entries(data.errors).map(([key, messages]) => [key, messages[0]])
                        );
                        this.metadataError = 'Periksa kembali info setup.';
                    } else {
                        this.metadataError = data.message || 'Gagal memperbarui info setup.';
                    }
                    return false;
                }

                if (data.snapshot) {
                    this.snapshot = data.snapshot;
                }
                this.notify('Info setup berhasil diperbarui.');
                return true;
            } catch {
                this.metadataError = 'Koneksi terputus saat menyimpan info setup.';
                return false;
            } finally {
                this.savingMetadata = false;
            }
        },

        async saveSingleLevel(level) {
            if (!level?.update_url || this.savingLevelIds[level.id]) return false;

            this.savingLevelIds = { ...this.savingLevelIds, [level.id]: true };
            this.levelsError = '';

            try {
                const response = await fetch(level.update_url, {
                    method: 'PATCH',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                    body: JSON.stringify({
                        behavior_status: level.behavior_status,
                        touched_session: level.touched_session || null,
                        behavior_note: level.behavior_note || null,
                    }),
                });

                const data = await response.json().catch(() => ({}));

                if (!response.ok) {
                    this.levelsError = data.message || `Gagal menyimpan perilaku level ${level.label}.`;
                    this.notify(this.levelsError, true);
                    return false;
                }

                if (data.level) {
                    const updated = {
                        ...data.level,
                        touched_session: data.level.touched_session || '',
                        behavior_note: data.level.behavior_note || '',
                    };
                    this.levels = this.levels.map((item) => (item.id === level.id ? updated : item));
                    this.baselineById = {
                        ...this.baselineById,
                        [level.id]: {
                            behavior_status: updated.behavior_status,
                            touched_session: updated.touched_session,
                            behavior_note: updated.behavior_note,
                        },
                    };
                }

                if (data.snapshot) {
                    this.snapshot = data.snapshot;
                }

                this.savedLevelIds = { ...this.savedLevelIds, [level.id]: true };
                setTimeout(() => {
                    const copy = { ...this.savedLevelIds };
                    delete copy[level.id];
                    this.savedLevelIds = copy;
                }, 2200);

                this.notify(`Perilaku level ${level.label} tersimpan.`);
                return true;
            } catch {
                this.notify(`Gagal menyimpan level ${level.label}. Periksa koneksi Anda.`, true);
                return false;
            } finally {
                const copy = { ...this.savingLevelIds };
                delete copy[level.id];
                this.savingLevelIds = copy;
            }
        },

        async saveAllLevels() {
            if (!this.updateUrl || this.savingAllLevels || !this.hasUnsavedLevels) return false;

            this.savingAllLevels = true;
            this.levelsError = '';

            try {
                const response = await fetch(this.updateUrl, {
                    method: 'PATCH',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                    body: JSON.stringify({
                        levels: this.dirtyLevels.map((level) => ({
                            id: level.id,
                            behavior_status: level.behavior_status,
                            touched_session: level.touched_session || null,
                            behavior_note: level.behavior_note || null,
                        })),
                    }),
                });

                const data = await response.json().catch(() => ({}));

                if (!response.ok) {
                    this.levelsError = data.message || 'Gagal menyimpan perubahan perilaku level.';
                    this.notify(this.levelsError, true);
                    return false;
                }

                if (Array.isArray(data.levels)) {
                    this.levels = data.levels.map((level) => ({
                        ...level,
                        touched_session: level.touched_session || '',
                        behavior_note: level.behavior_note || '',
                    }));
                    this.syncBaseline(this.levels);
                }
                if (data.snapshot) {
                    this.snapshot = data.snapshot;
                }

                this.notify('Semua perubahan perilaku level tersimpan.');
                return true;
            } catch {
                this.levelsError = 'Koneksi terputus saat menyimpan perubahan.';
                this.notify(this.levelsError, true);
                return false;
            } finally {
                this.savingAllLevels = false;
            }
        },

        destroy() {
            clearTimeout(this.noticeTimer);
        },
    };
}
