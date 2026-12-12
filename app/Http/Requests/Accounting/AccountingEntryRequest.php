<?php

namespace App\Http\Requests\Accounting;

use App\Models\AccountingEntry;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class AccountingEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return AccountingEntry::canAccess($this->user());
    }

    public function rules(): array
    {
        return [
            'entry_date' => ['required', 'date'],
            'type' => ['required', Rule::in([AccountingEntry::TYPE_DEBIT, AccountingEntry::TYPE_CREDIT])],
            'category' => ['required', Rule::in(array_keys(AccountingEntry::CATEGORIES))],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999999'],
            'deal_id' => ['nullable', 'integer', 'exists:deals,id'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'reference' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'status' => false,
            'message' => $validator->errors()->first(),
            'errors' => $validator->errors(),
        ], 422));
    }
}
