<?php
declare(strict_types=1);

Flight::route('GET /service-order-items', static function (): void {
    Flight::json(Flight::resources()->getAll('service-order-items'));
})->addMiddleware(new RoleMiddleware(ResourceService::roles('service-order-items', 'read')));
Flight::route('GET /service-order-items/@id:[0-9]+', static function ($id): void {
    Flight::json(Flight::resources()->getById('service-order-items', $id));
})->addMiddleware(new RoleMiddleware(ResourceService::roles('service-order-items', 'read')));
Flight::route('POST /service-order-items', static function (): void {
    Flight::json(Flight::resources()->create('service-order-items', HttpInput::json()), 201);
})->addMiddleware(new RoleMiddleware(ResourceService::roles('service-order-items', 'create')));
Flight::route('PUT /service-order-items/@id:[0-9]+', static function ($id): void {
    Flight::json(Flight::resources()->update('service-order-items', $id, HttpInput::json()));
})->addMiddleware(new RoleMiddleware(ResourceService::roles('service-order-items', 'update')));
Flight::route('DELETE /service-order-items/@id:[0-9]+', static function ($id): void {
    Flight::resources()->delete('service-order-items', $id);
    Flight::json(['message' => 'Record deleted.']);
})->addMiddleware(new RoleMiddleware(ResourceService::roles('service-order-items', 'delete')));
