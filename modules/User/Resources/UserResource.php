<?php

namespace Modules\User\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Tenant\Resources\TenantResource;

class UserResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'email_verified_at' => $this->email_verified_at,
            'is_super_admin' => $this->is_super_admin ?? false,
            'tenants' => $this->when($this->relationLoaded('tenants'), function () {
                return TenantResource::collection($this->tenants);
            }),
            'created_at' => $this->created_at,
        ];
    }
}
