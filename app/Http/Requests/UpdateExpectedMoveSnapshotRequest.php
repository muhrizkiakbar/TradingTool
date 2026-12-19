<?php

namespace App\Http\Requests;

use App\Models\ExpectedMoveLevel;
use App\Models\ExpectedMoveSnapshot;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateExpectedMoveSnapshotRequest extends FormRequest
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
            'title' => ['sometimes', 'required', 'string', 'max:120'],
            'symbol' => ['sometimes', 'required', 'string', 'max:30'],
            'session_date' => ['sometimes', 'nullable', 'date'],
            'market_bias' => ['sometimes', 'required', Rule::in(array_keys(ExpectedMoveSnapshot::MARKET_BIASES))],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'levels' => ['sometimes', 'array', 'max:33'],
            'levels.*.id' => ['required_with:levels', 'integer'],
            'levels.*.behavior_status' => ['required_with:levels', Rule::in(array_keys(ExpectedMoveLevel::BEHAVIOR_STATUSES))],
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
            'levels.*.behavior_status.in' => 'Status perilaku level tidak valid.',
            'levels.*.touched_session.max' => 'Sesi atau waktu maksimal 40 karakter.',
            'levels.*.behavior_note.max' => 'Catatan perilaku level maksimal 1000 karakter.',
        ];
    }
}
