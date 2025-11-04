<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class CompanyGroupRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'label' => [
                'required',
                'min:3',
                Rule::unique('company_groups', 'label')
                ->ignore($this->route('company_group'))
                ->whereNull('deleted_at')
            ],
            'is_active' => 'required',
        ];
    }

    public function messages(): array
    {
        return [
            'label.required' => 'Le champ Libellé est obligatoire.',
            'label.min' => 'Libellé doit comporter au moins :min caractères.',
            'label.unique' => 'Libellé a déjà été pris.',
            'is_active.required' => 'Le champ Status est obligatoire.',
        ];
    }
}
