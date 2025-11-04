<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Http\Resources\Json\JsonResource;
use Carbon\Carbon;

class CompanyResource extends JsonResource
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

    public function forExcel()
    {
        App::setLocale('fr');
        return [
            'label' => $this->label,
            'is_active' => __($this->is_active),
            'users' => isset($this->users) ? $this->users->pluck('name')->join(' - ') : '',
        ];
    }

    public function forApi()
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'abv' => $this->abv,
            'is_active' => $this->is_active,
            'users' => userCompanyResource::collection($this->users),
            'company_group_id' => $this->company_group_id,
            'ice' => $this->ice,
            'rc' => $this->rc,
            'city_rc' => $this->city_rc,
            'patente' => $this->patente,
            'cnss' => $this->cnss,
            'idf' => $this->idf,
            'capital' => $this->capital,
            'adresse' => $this->adresse,
            'city' => $this->city
        ];
    }
}
