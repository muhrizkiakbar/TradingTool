<?php

namespace App\Http\Requests;

use App\Models\ExpectedMovePotentialArea;
use Illuminate\Validation\Validator;

class UpdatePotentialAreaRequest extends PotentialAreaRequest
{
    public function rules(): array
    {
        return $this->baseRules(true);
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                /** @var ExpectedMovePotentialArea|null $area */
                $area = $this->route('potentialArea');
                $low = $this->has('price_low') ? $this->input('price_low') : $area?->price_low;
                $high = $this->has('price_high') ? $this->input('price_high') : $area?->price_high;

                if (is_numeric($low) && is_numeric($high) && (float) $high < (float) $low) {
                    $validator->errors()->add('price_high', 'Batas harga atas harus sama atau lebih besar dari batas harga bawah.');
                }
            },
        ];
    }
}
