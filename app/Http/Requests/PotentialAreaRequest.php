<?php

namespace App\Http\Requests;

use App\Models\ExpectedMovePotentialArea;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class PotentialAreaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $updates = [];

        if ($this->has('symbol') && is_string($this->symbol)) {
            $updates['symbol'] = strtoupper(trim($this->symbol));
        }

        foreach (['title', 'source_summary', 'notes'] as $field) {
            if ($this->has($field) && is_string($this->{$field})) {
                $updates[$field] = trim($this->{$field});
            }
        }

        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    protected function baseRules(bool $partial = false): array
    {
        $req = $partial ? ['sometimes', 'required'] : ['required'];

        return [
            'symbol' => [...$req, 'string', 'max:30'],
            'title' => [...$req, 'string', 'max:120'],
            'zone_type' => [...$req, Rule::in(array_keys(ExpectedMovePotentialArea::ZONE_TYPES))],
            'status' => [...$req, Rule::in(array_keys(ExpectedMovePotentialArea::STATUSES))],
            'price_low' => [...$req, 'numeric', 'gt:0', 'max:999999999'],
            'price_high' => [...$req, 'numeric', 'gt:0', 'max:999999999'],
            'decimals' => [...$req, 'integer', Rule::in([2, 3, 4, 5])],
            'source_summary' => ['sometimes', 'nullable', 'string', 'max:160'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'symbol.required' => 'Simbol instrumen wajib diisi.',
            'title.required' => 'Nama area potensial wajib diisi.',
            'title.max' => 'Nama area maksimal 120 karakter.',
            'zone_type.in' => 'Jenis area tidak valid.',
            'status.in' => 'Status area hanya mendukung Aktif, Tersentuh, atau Batal.',
            'price_low.required' => 'Batas harga bawah wajib diisi.',
            'price_low.gt' => 'Batas harga bawah harus lebih besar dari 0.',
            'price_high.required' => 'Batas harga atas wajib diisi.',
            'price_high.gt' => 'Batas harga atas harus lebih besar dari 0.',
            'decimals.in' => 'Presisi desimal hanya mendukung 2 sampai 5 angka.',
            'source_summary.max' => 'Ringkasan sumber maksimal 160 karakter.',
            'notes.max' => 'Catatan area maksimal 2000 karakter.',
        ];
    }
}
