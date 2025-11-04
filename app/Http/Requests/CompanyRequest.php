<?php

namespace App\Http\Requests;

use App\Enums\IsActiveEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CompanyRequest extends FormRequest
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
                'bail',
                'required',
                'string',
                'min:2',
                Rule::unique('companies', 'label')
                ->ignore($this->route('company'))
                ->whereNull('deleted_at')
            ],
            'is_active' => 'bail|required|in:' . implode(',', IsActiveEnum::values()),
            'ice' => [
                'bail',
                'required',
                'max:15',
                Rule::unique('companies', 'ice')
                ->ignore($this->route('company'))
                ->whereNull('deleted_at')
            ],
            'idf' => [
                'bail',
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
            'usersIds.exists' => 'Vous devez sélectionner le utilisateur dans les options disponibles ou vérifier que le type sélectionné est valide.',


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
