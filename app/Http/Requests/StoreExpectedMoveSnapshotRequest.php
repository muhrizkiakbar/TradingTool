<?php

namespace App\Http\Requests;

use App\Models\ExpectedMoveLevel;
use App\Models\ExpectedMoveSnapshot;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExpectedMoveSnapshotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('symbol') && is_string($this->symbol)) {
            $this->merge([
                'symbol' => strtoupper(trim($this->symbol)),
            ]);
        }

        if ($this->has('title') && is_string($this->title)) {
            $this->merge([
                'title' => trim($this->title),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'symbol' => ['required', 'string', 'max:30'],
            'session_date' => ['nullable', 'date'],
            'market_bias' => ['required', Rule::in(array_keys(ExpectedMoveSnapshot::MARKET_BIASES))],
            'notes' => ['nullable', 'string', 'max:2000'],
            'spot_price' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'iv_percent' => ['required', 'numeric', 'min:0', 'max:10000'],
            'days' => ['required', 'integer', 'between:1,365'],
            'decimals' => ['required', 'integer', Rule::in([2, 3, 4, 5])],
            'show_extremes' => ['required', 'boolean'],
            'levels' => ['nullable', 'array', 'max:33'],
            'levels.*.pct' => ['required_with:levels', 'numeric', 'between:-200,200'],
            'levels.*.behavior_status' => ['nullable', Rule::in(array_keys(ExpectedMoveLevel::BEHAVIOR_STATUSES))],
            'levels.*.touched_session' => ['nullable', 'string', 'max:40'],
            'levels.*.behavior_note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul catatan level wajib diisi.',
            'title.max' => 'Judul catatan maksimal 120 karakter.',
            'symbol.required' => 'Simbol instrumen wajib diisi.',
            'market_bias.in' => 'Bias pasar yang dipilih tidak valid.',
            'spot_price.required' => 'Harga anchor wajib diisi.',
            'spot_price.gt' => 'Harga anchor harus lebih besar dari 0.',
            'iv_percent.required' => 'Implied volatility wajib diisi.',
            'iv_percent.min' => 'Implied volatility minimal 0.',
            'days.required' => 'Horizon hari wajib diisi.',
            'days.between' => 'Horizon hari harus antara 1 sampai 365 hari.',
            'decimals.in' => 'Presisi desimal hanya mendukung 2 sampai 5 angka.',
            'levels.*.behavior_status.in' => 'Status perilaku level tidak valid.',
            'levels.*.touched_session.max' => 'Sesi atau waktu maksimal 40 karakter.',
            'levels.*.behavior_note.max' => 'Catatan perilaku level maksimal 1000 karakter.',
        ];
    }
}
