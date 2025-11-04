<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Carbon\Carbon;

class AttachmentResource extends JsonResource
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
            'file_name' => $this->file_name,
            'file_path' => asset($this->file_path),
            'attachment_type_id' => $this->attachment_type_id,
            'attachment_type_name' => $this->attachment_type_name,
            'created_at' => Carbon::parse($this->created_at)->format('Y-m-d'),
        ];
    }
}
