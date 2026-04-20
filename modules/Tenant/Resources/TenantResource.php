<?php

namespace Modules\Tenant\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class TenantResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'logo' => $this->logo ? url('storage/' . $this->logo) : null,
            'domain' => $this->domain,
            'dashboard_url' => $this->getDashboardUrlAttribute(),
            'plan' => $this->plan,
            'plan_details' => config("tenant.plans.{$this->plan}", []),
            'is_active' => (bool) $this->is_active,
            'is_subscribed' => $this->isSubscribed(),
            'is_on_trial' => $this->isOnTrial(),
            'trial_ends_at' => $this->trial_ends_at,
            'trial_days_left' => $this->trial_ends_at ? max(0, now()->diffInDays($this->trial_ends_at, false)) : 0,
            'subscription_ends_at' => $this->subscription_ends_at,
            'subscription_days_left' => $this->subscription_ends_at ? max(0, now()->diffInDays($this->subscription_ends_at, false)) : 0,
            'settings' => $this->settings,
            'statistics' => $this->when($request->include_stats, [
                'total_stores' => $this->stores_count ?? 0,
                'total_products' => $this->products_count ?? 0,
                'total_orders' => $this->orders_count ?? 0,
                'total_users' => $this->users_count ?? 0,
            ]),
            'created_at' => $this->created_at,
            'created_at_formatted' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at,
        ];
    }
}
