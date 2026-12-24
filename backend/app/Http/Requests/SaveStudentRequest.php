<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Used for both adding and editing, because the rules are the same.
 */
class SaveStudentRequest extends FormRequest
{
    /** Rs 1 crore. Stops typing mistakes such as extra zeros. */
    private const MAX_FEE_PAISE = 1_000_000_000;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9]{10,15}$/'],
            'total_fee_paise' => ['required', 'integer:strict', 'min:1', 'max:'.self::MAX_FEE_PAISE],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['phone.regex' => 'The phone number must have 10 to 15 digits, with no spaces.'];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['total_fee_paise' => 'total fee'];
    }
}
