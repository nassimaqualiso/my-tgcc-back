<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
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
            'phone' => $this->phone ?? "",
            'avatar' => $this->image->path ?? null,
            'auth_status' => $this->auth_status,
            'reinforced_auth' => $this->reinforced_auth,
            'roles' => $this->roles,
            'direct_permissions' => $this->getDirectPermissions(),
            'companies' => $this->companies,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
