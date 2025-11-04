<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CompanyUpdateRequest extends FormRequest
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
        $companyId = $this->route('company')->id;
        return [
            'label' => [
                'required',
                'string',
                'min:2',
                Rule::unique('companies', 'label')
                ->ignore($this->route('company'))
                ->whereNull('deleted_at')
            ],
            'is_active' => 'required',
            'ice' => [
                'required',
                'max:15',
                Rule::unique('companies', 'ice')
                ->ignore($this->route('company'))
                ->whereNull('deleted_at')
            ],
            'idf' => [
                'required',
                'min:6',
                'max:8',
                Rule::unique('companies', 'idf')
                ->ignore($this->route('company'))
                ->whereNull('deleted_at')
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'label.required' => 'Le champ Libellé est obligatoire.',
            'label.min' => 'Libellé doit comporter au moins :min caractères.',
            'label.unique' => 'Libellé a déjà été pris.',
            'is_active.required' => 'Le champ Status est obligatoire.',
            'ice.required' => 'Le champ ICE est obligatoire.',
            'ice.max' => 'Le champ ICE ne peut pas dépasser :max caractères.',
            'ice.unique' => 'ICE a déjà été pris.',
            'idf.required' => 'Le champ IF est obligatoire.',
            'idf.min' => 'IF doit comporter au moins :min caractères.',
            'idf.max' => 'Le champ IF ne peut pas dépasser :max caractères.',
            'idf.unique' => 'IF a déjà été pris'
        ];
    }
}
