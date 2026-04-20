<?php

namespace Modules\Order\Repositories;

use Modules\Order\Contracts\OrderRepositoryInterface;
use Modules\Order\Models\Order;
use Illuminate\Support\Facades\DB;

class OrderRepository implements OrderRepositoryInterface
{
    public function create(array $data): Order
    {
        return DB::transaction(function () use ($data) {
            $data['order_number'] = $this->generateOrderNumber();
            $data['tenant_id'] = tenant_id();

            return Order::create($data);
        });
    }

    public function update(int $id, array $data): Order
    {
        $order = Order::findOrFail($id);
        $order->update($data);
        return $order;
    }

    public function find(int $id): ?Order
    {
        return Order::with(['items', 'payments'])->find($id);
    }

    public function getByTenant(int $tenantId, int $perPage = 15)
    {
        return Order::where('tenant_id', $tenantId)
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    public function updateStatus(int $id, string $status): bool
    {
        return Order::where('id', $id)->update(['status' => $status]);
    }

    private function generateOrderNumber(): string
    {
        return 'ORD-' . now()->format('Ymd') . '-' . strtoupper(uniqid());
    }
}
