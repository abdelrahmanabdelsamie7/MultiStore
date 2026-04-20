<?php

namespace Modules\Tenant\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class DomainResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'domain' => $this->domain,
            'is_primary' => $this->is_primary ?? false,
            'verified_at' => $this->verified_at,
            'verified_at_formatted' => $this->verified_at?->format('Y-m-d H:i:s'),
            'created_at' => $this->created_at,
            'created_at_formatted' => $this->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
