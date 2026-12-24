<?php

namespace App\Http\Requests;

use App\Enums\ReminderLanguage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReminderDraftRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return ['language' => ['required', Rule::enum(ReminderLanguage::class)]];
    }
}
