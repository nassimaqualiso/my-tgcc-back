<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserInfoResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'password_changed_at' => $this->password_changed_at,
            'max_auth_duration' => $this->max_auth_duration,
            'avatar' => $this->image?->path,
            'lang' => $this->lang ?? 'fr',
            'roles' => $this->roles()->pluck('name'),
            'permissions' => $this->getAllPermissions()->pluck('name'),
            'company' => !empty($this->selected_company_id) ? $this->company  : [],
            'companies' => $this->companies,
            'reinforced_auth' => $this->reinforced_auth,
            'phone' => $this->phone,
        ];
    }
}
