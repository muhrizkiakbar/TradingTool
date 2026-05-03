<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TradingTargetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'mode' => ['required', 'in:scalping,intraday_swing'],
            'position' => ['required', 'in:buy,sell'],

            'price' => [
                'required',
                'numeric',
                'gt:0',
                'regex:/^\d+(\.\d{1,2})?$/',
            ],

            'stddev' => [
                'nullable',
                'required_if:mode,scalping',
                'numeric',
                'gt:0',
                'regex:/^\d+(\.\d{1,2})?$/',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'price.required' => 'Harga sekarang wajib diisi.',
            'price.numeric' => 'Harga sekarang harus berupa angka.',
            'price.gt' => 'Harga sekarang harus lebih dari 0.',
            'price.regex' => 'Harga sekarang maksimal 2 angka desimal dan gunakan titik, bukan koma.',

            'stddev.required_if' => 'Nilai STDDev wajib diisi untuk mode Scalping.',
            'stddev.numeric' => 'Nilai STDDev harus berupa angka.',
            'stddev.gt' => 'Nilai STDDev harus lebih dari 0.',
            'stddev.regex' => 'Nilai STDDev maksimal 2 angka desimal dan gunakan titik, bukan koma.',

            'mode.required' => 'Mode wajib dipilih.',
            'mode.in' => 'Mode tidak valid.',

            'position.required' => 'Posisi wajib dipilih.',
            'position.in' => 'Posisi tidak valid.',
        ];
    }
}
