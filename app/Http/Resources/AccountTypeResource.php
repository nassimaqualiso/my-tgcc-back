<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\App;

class AccountTypeResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return $request->is_for_excel ? $this->forExcel() : $this->forApi();
    }

    public function forApi(): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'is_active' => $this->is_active,
            'is_required' => $this->is_required,
        ];
    }

    public function forExcel(): array
    {
        App::setLocale('fr');

        return [
            'label' => $this->label,
            'is_active' => __($this->is_active),
            'is_required' => $this->is_required,
        ];
    }
}
