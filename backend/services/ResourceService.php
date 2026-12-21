<?php
declare(strict_types=1);

// API-facing service: trusted identity, resource ownership and writable fields.
// Entity services retain the reusable business rules used by CLI tests and other services.
class ResourceService
{
    private const RESOURCES = [
        'users' => [UserService::class, UserDao::class], 'vehicles' => [VehicleService::class, VehicleDao::class],
        'services' => [ServiceService::class, ServiceDao::class], 'parts' => [PartService::class, PartDao::class],
        'service-requests' => [ServiceRequestService::class, ServiceRequestDao::class],
        'service-orders' => [ServiceOrderService::class, ServiceOrderDao::class],
        'service-order-items' => [ServiceOrderItemService::class, ServiceOrderItemDao::class],
        'support-tickets' => [SupportTicketService::class, SupportTicketDao::class],
        'ticket-messages' => [TicketMessageService::class, TicketMessageDao::class],
    ];
    public function __construct(private array $actor) {}

    public static function roles(string $resource, string $action): array
    {
        if ($action === 'read') { return Roles::ALL; }
        return match ($resource) {
            'users' => $action === 'update' ? Roles::ALL : [Roles::ADMIN],
            'services', 'parts' => [Roles::ADMIN],
            'service-orders' => $action === 'update' ? [Roles::ADMIN, Roles::MECHANIC] : [Roles::ADMIN],
            'service-order-items' => [Roles::ADMIN, Roles::MECHANIC],
            'vehicles', 'service-requests' => [Roles::ADMIN, Roles::CUSTOMER],
            'support-tickets' => $action === 'update' ? Roles::ALL : [Roles::ADMIN, Roles::CUSTOMER],
            'ticket-messages' => Roles::ALL,
            default => [],
        };
    }

    private function allow(string $resource, string $action): void
    {
        if (!in_array($this->actor['role'], self::roles($resource, $action), true)) { throw new ForbiddenException('Your role does not allow this action.'); }
    }

    public function getAll(string $resource): array
    {
        $this->allow($resource, 'read');
        $dao = new (self::RESOURCES[$resource][1])();
        return array_values(array_filter($dao->getAll(), fn(array $row): bool => $this->visible($resource, $row)));
    }

    public function getById(string $resource, mixed $id): array
    {
        $this->allow($resource, 'read');
        $dao = new (self::RESOURCES[$resource][1])();
        $row = $dao->getById(Validator::integer($id, 'id'));
        if (!$row || !$this->visible($resource, $row)) { throw new NotFoundException('Record not found.'); }
        return $row;
    }

    private function orderVisible(?array $order, bool $lock = false): bool
    {
        if (!$order) { return false; }
        if ($lock) { $order = (new ServiceOrderDao())->lockById($order['id']); }
        if (!$order) { return false; }
        if ($this->actor['role'] === Roles::MECHANIC) { return $order['mechanic_id'] === $this->actor['id']; }
        $request = (new ServiceRequestDao())->getById($order['service_request_id']);
        return $request && $request['requested_by'] === $this->actor['id'];
    }

    private function visible(string $resource, array $row, bool $lock = false): bool
    {
        if ($this->actor['role'] === Roles::ADMIN) { return true; }
        $id = $this->actor['id'];
        $customer = $this->actor['role'] === Roles::CUSTOMER;
        switch ($resource) {
            case 'users': return $row['id'] === $id;
            case 'services': return true;
            case 'parts':
                if (!$customer) { return true; }
                foreach ((new ServiceOrderItemDao())->findBy('part_id', $row['id']) as $item) {
                    if ($this->visible('service-order-items', $item, $lock)) { return true; }
                }
                return false;
            case 'vehicles':
                if ($customer) { return $row['user_id'] === $id; }
                foreach ((new ServiceRequestDao())->findBy('vehicle_id', $row['id']) as $request) {
                    if ($this->visible('service-requests', $request, $lock)) { return true; }
                }
                return false;
            case 'service-requests':
                return $customer ? $row['requested_by'] === $id : $this->orderVisible((new ServiceOrderDao())->getByRequest($row['id']), $lock);
            case 'service-orders': return $this->orderVisible($row, $lock);
            case 'service-order-items': return $this->orderVisible((new ServiceOrderDao())->getById($row['service_order_id']), $lock);
            case 'support-tickets':
                return $customer ? $row['customer_id'] === $id : ($row['service_request_id'] !== null && $this->orderVisible((new ServiceOrderDao())->getByRequest($row['service_request_id']), $lock));
            case 'ticket-messages':
                $ticket = (new SupportTicketDao())->getById($row['ticket_id']);
                return $ticket && $this->visible('support-tickets', $ticket, $lock);
        }
        return false;
    }

    public function create(string $resource, array $data): array { return $this->mutate($resource, 'create', null, $data); }
    public function update(string $resource, mixed $id, array $data): array { return $this->mutate($resource, 'update', Validator::integer($id, 'id'), $data); }
    public function delete(string $resource, mixed $id): void { $this->mutate($resource, 'delete', Validator::integer($id, 'id'), []); }

    private function mutate(string $resource, string $action, ?int $id, array $data): array
    {
        $this->allow($resource, $action);
        $dao = new (self::RESOURCES[$resource][1])();
        $service = new (self::RESOURCES[$resource][0])();
        $dao->beginTransaction();
        try {
            $row = $id === null ? null : $dao->lockById($id);
            if ($id !== null && (!$row || !$this->visible($resource, $row, true))) { throw new NotFoundException('Record not found.'); }
            $data = $this->prepare($resource, $action, $data, $row);
            if ($action === 'create') { $result = $service->create($data); }
            elseif ($action === 'update') { $result = $service->update($id, $data); }
            else { $service->delete($id); $result = []; }
            $dao->commit();
            return $result;
        } catch (Throwable $e) { $dao->rollback(); throw $e; }
    }

    private function identity(array &$data, string $field): void
    {
        if (isset($data[$field]) && Validator::integer($data[$field], $field) !== $this->actor['id']) { throw new ForbiddenException('You cannot act on behalf of another user.'); }
        $data[$field] = $this->actor['id'];
    }

    private function prepare(string $resource, string $action, array $data, ?array $row): array
    {
        $admin = $this->actor['role'] === Roles::ADMIN;
        $customer = $this->actor['role'] === Roles::CUSTOMER;
        if (!$admin && $resource === 'users') { Validator::fields($data, ['full_name', 'email', 'city']); }
        if (!$admin && $resource === 'vehicles' && $action !== 'delete') { $this->identity($data, 'user_id'); }
        if ($customer && $resource === 'service-requests' && $action !== 'delete') {
            if ($action === 'create') {
                $this->identity($data, 'requested_by');
                $this->getById('vehicles', $data['vehicle_id'] ?? null);
            } else {
                Validator::fields($data, ['description', 'preferred_date', 'priority', 'notes', 'status']);
                if (isset($data['status']) && $data['status'] !== 'Cancelled') { throw new ForbiddenException('Only the workshop can advance service progress.'); }
                if ($row['status'] !== 'Requested' || (new ServiceOrderDao())->getByRequest($row['id'])) { throw new ForbiddenException('Contact the workshop to change an approved request.'); }
            }
        }
        if (!$admin && $resource === 'service-orders' && $action === 'update') { Validator::fields($data, ['diagnosis', 'status']); }
        if ($this->actor['role'] === Roles::MECHANIC && $resource === 'support-tickets' && $action === 'update') {
            Validator::fields($data, ['subject', 'category', 'priority', 'status']);
        }
        if ($resource === 'service-order-items' && $action === 'create') {
            $order = (new ServiceOrderDao())->lockById(Validator::integer($data['service_order_id'] ?? null, 'service_order_id'));
            if (!$order || !$this->visible('service-orders', $order, true)) { throw new NotFoundException('Work order not found.'); }
        }
        if ($customer && $resource === 'support-tickets' && $action !== 'delete') {
            if ($action === 'create') { $this->identity($data, 'customer_id'); }
            else {
                Validator::fields($data, ['subject', 'category', 'priority', 'service_request_id', 'status']);
                if (isset($data['status']) && $data['status'] !== 'Closed') { throw new ForbiddenException('Only the workshop can change support progress.'); }
            }
        }
        if ($resource === 'ticket-messages') {
            if ($action === 'create') {
                $this->getById('support-tickets', $data['ticket_id'] ?? null);
                $this->identity($data, 'sender_id');
            } elseif (!$admin && $row['sender_id'] !== $this->actor['id']) { throw new ForbiddenException('You can only edit or delete your own replies.'); }
            if ($action === 'update') { Validator::fields($data, ['message']); }
        }
        return $data;
    }

    // Names for visible relationships, without exposing another person's email/city.
    public function people(): array
    {
        $ids = [$this->actor['id']];
        foreach (['vehicles' => 'user_id', 'service-orders' => 'mechanic_id', 'support-tickets' => 'customer_id', 'ticket-messages' => 'sender_id'] as $resource => $field) {
            foreach ($this->getAll($resource) as $row) { if ($row[$field] !== null) { $ids[] = $row[$field]; } }
        }
        $users = new UserDao();
        $result = [];
        foreach (array_unique($ids) as $id) {
            $user = $users->getById($id);
            if ($user) { $result[] = array_intersect_key($user, array_flip(['id', 'full_name', 'role'])); }
        }
        return $result;
    }
}
