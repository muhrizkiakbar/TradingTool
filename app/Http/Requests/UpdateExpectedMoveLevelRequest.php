<?php

namespace App\Http\Requests;

use App\Models\ExpectedMoveLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateExpectedMoveLevelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'behavior_status' => ['required', Rule::in(array_keys(ExpectedMoveLevel::BEHAVIOR_STATUSES))],
            'touched_session' => ['nullable', 'string', 'max:40'],
            'behavior_note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'behavior_status.required' => 'Status perilaku level wajib dipilih.',
            'behavior_status.in' => 'Status perilaku level tidak valid.',
            'touched_session.max' => 'Sesi atau waktu maksimal 40 karakter.',
            'behavior_note.max' => 'Catatan perilaku level maksimal 1000 karakter.',
        ];
    }
}
