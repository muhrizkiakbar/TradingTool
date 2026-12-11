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
    '-12.5': 'Batas Awal Ekspansi Turun',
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

export default function expectedMoveCalculator() {
    return {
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

        init() {
            const updateClock = () => { this.utcClock = new Date().toISOString().slice(11, 19) + ' UTC'; };
            updateClock();
            this.clockTimer = setInterval(updateClock, 1000);
        },

        notify(message, error = false) {
            clearTimeout(this.noticeTimer);
            this.notice = message;
            this.noticeError = error;
            this.noticeTimer = setTimeout(() => { this.notice = ''; }, 3000);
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

        get errors() {
            return validateExpectedMove(this);
        },

        get result() {
            return calculateExpectedMove(this);
        },

        get regime() {
            if (this.errors.ivPercent) return { key: 'invalid', label: 'Isi nilai GVZ', hint: 'Masukkan implied volatility tahunan untuk melihat rezim volatilitas.' };
            const iv = Number(this.ivPercent);
            if (iv < 14) return { key: 'low', label: 'Volatilitas rendah', hint: 'GVZ < 14%: estimasi rentang lebih sempit. Tetap tunggu konfirmasi harga; volatilitas rendah bukan jaminan pantulan.' };
            if (iv <= 19) return { key: 'normal', label: 'Volatilitas normal', hint: 'GVZ 14–19%: gunakan level sebagai referensi bersama struktur harga dan volume, bukan sinyal entry otomatis.' };
            return { key: 'high', label: 'Volatilitas tinggi', hint: 'GVZ > 19%: estimasi rentang lebih lebar. Perhatikan risiko lonjakan harga dan sesuaikan ukuran posisi.' };
        },

        get exportCsv() {
            return this.levels.map((level) => level.rawPrice).join(', ');
        },

        get exportText() {
            if (!this.result) return '';
            const header = `XAU/USD Market Maker Level (T=${this.days} hari | Anchor: ${this.spot} | GVZ: ${this.ivPercent}%)`;
            return header + '\nRumus: S × (IV / 100) × √(T / 365)\n'
                + this.levels.map((level) => `${level.label} (${level.sigma}): ${level.rawPrice}`).join('\n');
        },

        formatPrice(value, decimals = this.decimals) {
            if (!Number.isFinite(value)) return '—';
            return value.toLocaleString('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
        },

        resetSample() {
            this.spot = '3785.665';
            this.ivPercent = '30.59';
            this.days = '1';
            this.decimals = 2;
            this.showExtremes = true;
        },

        destroy() {
            clearInterval(this.clockTimer);
            clearTimeout(this.noticeTimer);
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
