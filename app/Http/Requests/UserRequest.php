<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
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
        $userId = $this->route('user');
        $exceptId = $userId ? "$userId->id" : '';

        return [
            'name' => 'required',
            'email' => [
                'required',
                'email',
                Rule::unique('users', 'email')
                    ->ignore($this->route('user'))
                    ->whereNull('deleted_at')
            ],
            // "required|unique:users,email,$exceptId",
            'roles' => 'required',
            'auth_status' => 'required',
            'phone' => 'nullable',
            'pin_code' => 'nullable',
            'registration_number' => 'nullable',
            'reinforced_auth' => 'boolean|nullable',
            'companies' => 'required',
        ];
    }
}
