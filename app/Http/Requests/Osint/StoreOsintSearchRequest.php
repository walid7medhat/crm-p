<?php

namespace App\Http\Requests\Osint;

use App\Support\Osint\OsintEmail;
use App\Support\Osint\OsintUsername;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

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
            'query_type' => ['required', 'in:username,email'],
            'username' => ['required', 'string', 'max:254'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $value = (string) $this->input('username', '');
            $type = (string) $this->input('query_type', '');

            if ($type === 'username' && ! OsintUsername::isValid($value)) {
                $validator->errors()->add('username', 'Use 1–32 letters, numbers, dots, underscores, or hyphens. Do not start with a symbol.');
            }

            if ($type === 'email' && ! OsintEmail::isValid($value)) {
                $validator->errors()->add('username', 'Enter one email address, such as name@example.com.');
            }
        });
    }
}
