<?php

namespace App\Http\Requests;

use App\Models\TradingJournal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TradingJournalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'symbol' => strtoupper(trim((string) $this->input('symbol', 'XAU/USD'))),
            'strategy' => $this->trimOrNull($this->input('strategy')),
            'session' => $this->trimOrNull($this->input('session')),
            'commission' => $this->input('commission') === null || $this->input('commission') === ''
                ? 0
                : $this->input('commission'),
            'confluences' => $this->normalizeTagArray($this->input('confluences')),
            'mistake_tags' => $this->normalizeTagArray($this->input('mistake_tags')),
        ]);
    }

    public function rules(): array
    {
        return [
            'symbol' => ['required', 'string', 'max:30'],
            'side' => ['required', Rule::in(array_keys(TradingJournal::SIDES))],
            'status' => ['required', Rule::in(array_keys(TradingJournal::STATUSES))],
            'timeframe' => ['required', 'string', 'max:10'],
            'session' => ['nullable', 'string', 'max:40'],
            'strategy' => ['nullable', 'string', 'max:80'],
            'confluences' => ['nullable', 'array', 'max:20'],
            'confluences.*' => ['string', 'max:50'],
            'expected_move_snapshot_id' => ['nullable', 'integer', 'exists:expected_move_snapshots,id'],

            'entry_price' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'stop_loss' => ['nullable', 'numeric', 'gt:0', 'max:999999999'],
            'take_profit' => ['nullable', 'numeric', 'gt:0', 'max:999999999'],
            'exit_price' => ['nullable', 'required_if:status,closed', 'numeric', 'gt:0', 'max:999999999'],
            'lot' => ['required', 'numeric', 'between:0.01,100'],
            'commission' => ['nullable', 'numeric', 'min:0', 'max:100000'],

            'opened_at' => ['nullable', 'date'],
            'closed_at' => ['nullable', 'date'],

            'emotion' => ['nullable', Rule::in(array_keys(TradingJournal::EMOTIONS))],
            'mistake_tags' => ['nullable', 'array', 'max:15'],
            'mistake_tags.*' => ['string', 'max:50'],
            'entry_reason' => ['nullable', 'string', 'max:2000'],
            'evaluation_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'symbol.required' => 'Simbol instrumen wajib diisi.',
            'side.required' => 'Arah posisi (BUY / SELL) wajib dipilih.',
            'side.in' => 'Arah posisi tidak valid.',
            'status.required' => 'Status trade wajib dipilih.',
            'status.in' => 'Status trade tidak valid.',
            'timeframe.required' => 'Timeframe wajib dipilih.',
            'entry_price.required' => 'Harga entry wajib diisi.',
            'entry_price.gt' => 'Harga entry harus lebih besar dari 0.',
            'stop_loss.gt' => 'Stop loss harus lebih besar dari 0.',
            'take_profit.gt' => 'Take profit harus lebih besar dari 0.',
            'exit_price.required_if' => 'Harga exit wajib diisi jika status trade Selesai (Closed).',
            'exit_price.gt' => 'Harga exit harus lebih besar dari 0.',
            'lot.required' => 'Ukuran lot wajib diisi.',
            'lot.between' => 'Lot harus antara 0.01 sampai 100.',
            'commission.min' => 'Komisi tidak boleh negatif.',
            'expected_move_snapshot_id.exists' => 'Referensi Expected Move tidak ditemukan.',
            'emotion.in' => 'Kondisi emosi yang dipilih tidak valid.',
        ];
    }

    private function trimOrNull(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function normalizeTagArray(mixed $value): array
    {
        if (is_string($value)) {
            $value = explode(',', $value);
        }

        if (! is_array($value)) {
            return [];
        }

        $unique = [];
        foreach ($value as $item) {
            $clean = trim((string) $item);
            if ($clean !== '' && ! in_array($clean, $unique, true)) {
                $unique[] = $clean;
            }
        }

        return $unique;
    }
}
