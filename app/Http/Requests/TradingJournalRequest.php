<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TradingJournalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $priceRule = ['nullable', 'numeric', 'min:0', 'regex:/^\d+(\.\d{1,2})?$/'];

        return [
            'ma200_price' => ['required', 'numeric', 'min:0', 'regex:/^\d+(\.\d{1,2})?$/'],
            'ma200_position' => ['required', 'in:atas,bawah'],

            'ma20_price' => ['required', 'numeric', 'min:0', 'regex:/^\d+(\.\d{1,2})?$/'],
            'ma20_position' => ['required', 'in:atas,bawah'],

            'rsi_value' => ['required', 'integer', 'between:0,100'],
            'rsi_break' => ['required', 'boolean'],

            'stochastic_value' => ['required', 'integer', 'between:0,100'],
            'stochastic_break' => ['required', 'boolean'],

            'trend' => ['required', 'in:bullish,bearish'],

            'entry_timeframe' => ['required', 'in:1m,5m,15m,1h'],
            'entry_price' => [
                'required',
                'numeric',
                'min:0',
                'regex:/^\d+(\.\d{1,2})?$/',
            ],

            'stoch_join_deviation' => ['required', 'numeric', 'between:0,100', 'regex:/^\d+(\.\d{1,2})?$/'],

            'lot' => ['required', 'numeric', 'between:0.01,5', 'regex:/^\d+(\.\d{1,2})?$/'],

            'tp1' => $priceRule,
            'tp2' => $priceRule,
            'tp3' => $priceRule,
            'tp4' => $priceRule,
            'tp5' => $priceRule,
            'tp6' => $priceRule,

            'take_profit' => $priceRule,
            'stop_loss' => $priceRule,
        ];
    }

    public function messages(): array
    {
        return [
            'ma200_price.required' => 'Harga pada MA 200 wajib diisi.',
            'ma200_position.required' => 'Posisi harga terhadap MA 200 wajib dipilih.',

            'ma20_price.required' => 'Harga pada MA 20 wajib diisi.',
            'ma20_position.required' => 'Posisi harga terhadap MA 20 wajib dipilih.',

            'rsi_value.required' => 'Nilai RSI wajib diisi.',
            'rsi_value.between' => 'Nilai RSI harus antara 0 sampai 100.',

            'rsi_break.required' => 'Status RSI patah wajib dipilih.',

            'stochastic_value.required' => 'Nilai Stochastic wajib diisi.',
            'stochastic_value.between' => 'Nilai Stochastic harus antara 0 sampai 100.',

            'stochastic_break.required' => 'Status Stochastic patah wajib dipilih.',

            'trend.required' => 'Tren wajib dipilih.',
            'trend.in' => 'Tren tidak valid.',

            'entry_timeframe.required' => 'Entry timeframe wajib dipilih.',
            'entry_timeframe.in' => 'Entry timeframe tidak valid.',

            'stoch_join_deviation.required' => 'Deviasi saat stochastic bergabung wajib diisi.',
            'stoch_join_deviation.between' => 'Deviasi harus antara 0 sampai 100.',

            'lot.required' => 'Lot wajib diisi.',
            'lot.between' => 'Lot harus antara 0.01 sampai 5.',

            '*.regex' => 'Format angka maksimal 2 angka desimal dan gunakan titik, bukan koma.',

            'entry_price' => [
                'required',
                'numeric',
                'min:0',
                'regex:/^\d+(\.\d{1,2})?$/',
            ],

        ];
    }
}
