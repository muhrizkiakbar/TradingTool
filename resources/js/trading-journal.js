function toNumber(value) {
    if (value === null || value === undefined) return null;
    if (typeof value === 'number') return Number.isFinite(value) ? value : null;
    const text = String(value).trim();
    if (text === '') return null;
    const parsed = Number(text);
    return Number.isFinite(parsed) ? parsed : null;
}

export function resolveSymbolSpec(symbol) {
    const normalized = String(symbol || 'XAU/USD')
        .trim()
        .toUpperCase()
        .replace(/[/\-\s]/g, '');

    if (normalized === 'XAUUSD' || normalized === 'GOLD') {
        return {
            pipSize: 0.1,
            contractSize: 100,
            quoteConverted: false,
            specLabel: 'XAU/USD · 1 pip = 0.10 · 1 lot = 100 oz',
        };
    }

    if (normalized === 'XAGUSD' || normalized === 'SILVER') {
        return {
            pipSize: 0.01,
            contractSize: 5000,
            quoteConverted: false,
            specLabel: 'XAG/USD · 1 pip = 0.01 · 1 lot = 5.000 oz',
        };
    }

    if (normalized.length === 6 && normalized.endsWith('JPY')) {
        return {
            pipSize: 0.01,
            contractSize: 100000,
            quoteConverted: normalized.startsWith('USD'),
            specLabel: 'Pair JPY · 1 pip = 0.01 · 1 lot = 100k unit',
        };
    }

    if (normalized.length === 6 && normalized.endsWith('USD')) {
        return {
            pipSize: 0.0001,
            contractSize: 100000,
            quoteConverted: false,
            specLabel: 'Major FX · 1 pip = 0.0001 · 1 lot = 100k unit',
        };
    }

    if (normalized.length === 6 && normalized.startsWith('USD')) {
        return {
            pipSize: 0.0001,
            contractSize: 100000,
            quoteConverted: true,
            specLabel: 'FX USD Base · 1 pip = 0.0001 · 1 lot = 100k unit',
        };
    }

    return {
        pipSize: 1,
        contractSize: 1,
        quoteConverted: false,
        specLabel: 'Standar poin · 1 poin = $1.00 per 1 lot',
    };
}

export function computeJournalPreview({
    symbol = 'XAU/USD',
    side = 'buy',
    status = 'open',
    entryPrice,
    stopLoss,
    takeProfit,
    exitPrice,
    lot = 0.01,
    commission = 0,
}) {
    const spec = resolveSymbolSpec(symbol);
    const direction = side === 'sell' ? -1 : 1;

    const entry = toNumber(entryPrice);
    const sl = toNumber(stopLoss);
    const tp = toNumber(takeProfit);
    const exit = toNumber(exitPrice);
    const lotNum = toNumber(lot) ?? 0;
    const fee = toNumber(commission) ?? 0;

    const validEntry = entry !== null && entry > 0;
    const validSl = sl !== null && sl > 0;
    const validTp = tp !== null && tp > 0;
    const validExit = exit !== null && exit > 0;

    const signedRisk = validEntry && validSl ? (entry - sl) * direction : null;
    const signedTarget = validEntry && validTp ? (tp - entry) * direction : null;

    const slWarning = signedRisk !== null && signedRisk <= 0
        ? (side === 'buy' ? 'Stop Loss untuk posisi BUY seharusnya di bawah Harga Entry.' : 'Stop Loss untuk posisi SELL seharusnya di atas Harga Entry.')
        : '';

    const tpWarning = signedTarget !== null && signedTarget <= 0
        ? (side === 'buy' ? 'Take Profit untuk posisi BUY seharusnya di atas Harga Entry.' : 'Take Profit untuk posisi SELL seharusnya di bawah Harga Entry.')
        : '';

    const riskPips = signedRisk !== null && signedRisk > 0
        ? Math.round((signedRisk / spec.pipSize) * 100) / 100
        : null;

    let riskUsd = null;
    if (signedRisk !== null && signedRisk > 0 && lotNum > 0) {
        let rawRisk = signedRisk * spec.contractSize * lotNum;
        if (spec.quoteConverted && sl > 0) {
            rawRisk /= sl;
        }
        riskUsd = Math.round(rawRisk * 100) / 100;
    }

    const rewardPips = signedTarget !== null && signedTarget > 0
        ? Math.round((signedTarget / spec.pipSize) * 100) / 100
        : null;

    let rewardUsd = null;
    if (signedTarget !== null && signedTarget > 0 && lotNum > 0) {
        let rawReward = signedTarget * spec.contractSize * lotNum;
        if (spec.quoteConverted && tp > 0) {
            rawReward /= tp;
        }
        rewardUsd = Math.round(rawReward * 100) / 100;
    }

    const plannedRr = signedRisk !== null && signedRisk > 0 && signedTarget !== null && signedTarget > 0
        ? Math.round((signedTarget / signedRisk) * 100) / 100
        : null;

    let outcome = null;
    let outcomeLabel = '';
    let pips = null;
    let realizedR = null;
    let grossPnl = null;
    let netPnl = null;

    if (status === 'closed' && validEntry && validExit) {
        const signedMove = (exit - entry) * direction;
        pips = Math.round((signedMove / spec.pipSize) * 100) / 100;
        realizedR = signedRisk !== null && signedRisk > 0
            ? Math.round((signedMove / signedRisk) * 100) / 100
            : null;

        let rawGross = signedMove * spec.contractSize * lotNum;
        if (spec.quoteConverted && exit > 0) {
            rawGross /= exit;
        }

        grossPnl = Math.round(rawGross * 100) / 100;
        netPnl = Math.round((grossPnl - fee) * 100) / 100;

        if (netPnl > 0) {
            outcome = 'win';
            outcomeLabel = 'Win';
        } else if (netPnl < 0) {
            outcome = 'loss';
            outcomeLabel = 'Loss';
        } else {
            outcome = 'breakeven';
            outcomeLabel = 'Breakeven';
        }
    }

    return {
        specLabel: spec.specLabel,
        slWarning,
        tpWarning,
        riskPips,
        riskUsd,
        rewardPips,
        rewardUsd,
        plannedRr,
        outcome,
        outcomeLabel,
        pips,
        realizedR,
        grossPnl,
        netPnl,
    };
}

function readJsonNode(id) {
    if (typeof document === 'undefined') return null;
    const node = document.getElementById(id);
    if (!node) return null;

    try {
        return JSON.parse(node.textContent || '{}');
    } catch {
        return null;
    }
}

export function formatSignedMetric(value, decimals = 2, prefix = '', suffix = '') {
    if (value === null || value === undefined || !Number.isFinite(value)) return '—';
    const sign = value > 0 ? '+' : (value < 0 ? '−' : '');
    const formatted = Math.abs(value).toLocaleString('en-US', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    });
    return `${sign}${prefix}${formatted}${suffix}`;
}

export function tradingJournalForm() {
    return {
        symbol: 'XAU/USD',
        side: 'buy',
        status: 'open',
        timeframe: '15m',
        session: '',
        strategy: '',
        confluences: [],
        customConfluence: '',
        mistakeTags: [],
        customMistake: '',
        entryPrice: '',
        stopLoss: '',
        takeProfit: '',
        exitPrice: '',
        lot: '0.01',
        commission: '0',

        init() {
            const initial = readJsonNode('tj-form-bootstrap');
            if (!initial) return;

            this.symbol = initial.symbol || 'XAU/USD';
            this.side = initial.side || 'buy';
            this.status = initial.status || 'open';
            this.timeframe = initial.timeframe || '15m';
            this.session = initial.session || '';
            this.strategy = initial.strategy || '';
            this.confluences = Array.isArray(initial.confluences) ? [...initial.confluences] : [];
            this.mistakeTags = Array.isArray(initial.mistakeTags) ? [...initial.mistakeTags] : [];
            this.entryPrice = initial.entryPrice ?? '';
            this.stopLoss = initial.stopLoss ?? '';
            this.takeProfit = initial.takeProfit ?? '';
            this.exitPrice = initial.exitPrice ?? '';
            this.lot = initial.lot ?? '0.01';
            this.commission = initial.commission ?? '0';
        },

        toggleTag(listName, tag) {
            const clean = String(tag || '').trim();
            if (!clean) return;
            const list = this[listName];
            if (list.includes(clean)) {
                this[listName] = list.filter((item) => item !== clean);
            } else {
                this[listName] = [...list, clean];
            }
        },

        addCustomTag(listName, inputName) {
            const clean = String(this[inputName] || '').trim();
            if (!clean) return;
            if (!this[listName].includes(clean)) {
                this[listName] = [...this[listName], clean];
            }
            this[inputName] = '';
        },

        hasTag(listName, tag) {
            return this[listName].includes(tag);
        },

        get preview() {
            return computeJournalPreview({
                symbol: this.symbol,
                side: this.side,
                status: this.status,
                entryPrice: this.entryPrice,
                stopLoss: this.stopLoss,
                takeProfit: this.takeProfit,
                exitPrice: this.exitPrice,
                lot: this.lot,
                commission: this.commission,
            });
        },

        formatMetric(value, decimals = 2, prefix = '', suffix = '') {
            return formatSignedMetric(value, decimals, prefix, suffix);
        },
    };
}

export function tradingJournalQuickClose() {
    return {
        trade: null,
        exitPrice: '',
        commission: '0',
        emotion: '',
        mistakeTags: [],
        customMistake: '',
        evaluationNotes: '',

        openCloseModal(payload) {
            this.trade = payload;
            this.exitPrice = '';
            this.commission = payload.commission ?? '0';
            this.emotion = payload.emotion ?? '';
            this.mistakeTags = Array.isArray(payload.mistake_tags) ? [...payload.mistake_tags] : [];
            this.customMistake = '';
            this.evaluationNotes = payload.evaluation_notes ?? '';

            if (typeof window !== 'undefined') {
                window.dispatchEvent(new CustomEvent('open-modal', { detail: 'quick-close-trade' }));
            }
        },

        toggleMistake(tag) {
            const clean = String(tag || '').trim();
            if (!clean) return;
            if (this.mistakeTags.includes(clean)) {
                this.mistakeTags = this.mistakeTags.filter((item) => item !== clean);
            } else {
                this.mistakeTags = [...this.mistakeTags, clean];
            }
        },

        addCustomMistake() {
            const clean = String(this.customMistake || '').trim();
            if (!clean) return;
            if (!this.mistakeTags.includes(clean)) {
                this.mistakeTags = [...this.mistakeTags, clean];
            }
            this.customMistake = '';
        },

        get preview() {
            if (!this.trade) {
                return computeJournalPreview({});
            }

            return computeJournalPreview({
                symbol: this.trade.symbol,
                side: this.trade.side,
                status: 'closed',
                entryPrice: this.trade.entry_price,
                stopLoss: this.trade.stop_loss,
                takeProfit: this.trade.take_profit,
                exitPrice: this.exitPrice,
                lot: this.trade.lot,
                commission: this.commission,
            });
        },

        formatMetric(value, decimals = 2, prefix = '', suffix = '') {
            return formatSignedMetric(value, decimals, prefix, suffix);
        },
    };
}
