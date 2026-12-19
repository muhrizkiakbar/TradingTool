<?php

namespace App\Http\Requests;

use App\Models\TradingJournal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CloseTradingJournalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $tags = $this->input('mistake_tags');
        if (is_string($tags)) {
            $tags = explode(',', $tags);
        }

        $cleanTags = [];
        if (is_array($tags)) {
            foreach ($tags as $item) {
                $clean = trim((string) $item);
                if ($clean !== '' && ! in_array($clean, $cleanTags, true)) {
                    $cleanTags[] = $clean;
                }
            }
        }

        $this->merge([
            'commission' => $this->input('commission') === null || $this->input('commission') === ''
                ? 0
                : $this->input('commission'),
            'mistake_tags' => $cleanTags,
        ]);
    }

    public function rules(): array
    {
        return [
            'exit_price' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'commission' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'closed_at' => ['nullable', 'date'],
            'emotion' => ['nullable', Rule::in(array_keys(TradingJournal::EMOTIONS))],
            'mistake_tags' => ['nullable', 'array', 'max:15'],
            'mistake_tags.*' => ['string', 'max:50'],
            'evaluation_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'exit_price.required' => 'Harga exit wajib diisi untuk menutup posisi.',
            'exit_price.gt' => 'Harga exit harus lebih besar dari 0.',
            'commission.min' => 'Komisi tidak boleh negatif.',
            'emotion.in' => 'Kondisi emosi yang dipilih tidak valid.',
        ];
    }
}
