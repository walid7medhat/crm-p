<?php

namespace App\Http\Requests\Osint;

use App\Support\Osint\OsintUsername;
use Illuminate\Foundation\Http\FormRequest;

class StoreOsintSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('super_admin') === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'regex:'.OsintUsername::PATTERN],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.regex' => 'Use 1–32 letters, numbers, dots, underscores, or hyphens. Do not start with a symbol.',
        ];
    }
}
