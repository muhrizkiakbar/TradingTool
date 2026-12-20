<?php

namespace App\Http\Requests;

use Illuminate\Validation\Validator;

class StorePotentialAreaRequest extends PotentialAreaRequest
{
    public function rules(): array
    {
        return $this->baseRules(false);
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $low = $this->input('price_low');
                $high = $this->input('price_high');

                if (is_numeric($low) && is_numeric($high) && (float) $high < (float) $low) {
                    $validator->errors()->add('price_high', 'Batas harga atas harus sama atau lebih besar dari batas harga bawah.');
                }
            },
        ];
    }
}
