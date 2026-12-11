<?php

namespace App\Http\Requests\AiIntelligence;

use App\Support\AiIntelligence\SectionCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAiAnalysisRequest extends FormRequest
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
            'stage_id' => ['nullable', 'integer', 'exists:stages,id'],
            'branch_key' => ['required', 'string', Rule::in(['all', 'dubai', 'abu_dhabi'])],
            'date_from' => ['required', 'date'],
            'date_to' => ['required', 'date', 'after_or_equal:date_from'],
            'analysis_type' => ['required', 'string', Rule::in(array_keys(SectionCatalog::TYPES))],
            'sections' => ['required', 'array', 'min:1'],
            'instruction' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
