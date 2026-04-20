<?php


namespace Modules\Order\Contracts;

interface OrderRepositoryInterface
{

    public function create(array $data);

    public function update(int $id, array $data);

    public function find(int $id);

    public function getByTenant(int $tenantId, int $perPage = 15);

    public function updateStatus(int $id, string $status): bool;
}
