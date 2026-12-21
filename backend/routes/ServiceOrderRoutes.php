<?php
declare(strict_types=1);

Flight::route('GET /service-orders', static function (): void {
    Flight::json(Flight::resources()->getAll('service-orders'));
})->addMiddleware(new RoleMiddleware(ResourceService::roles('service-orders', 'read')));
Flight::route('GET /service-orders/@id:[0-9]+', static function ($id): void {
    Flight::json(Flight::resources()->getById('service-orders', $id));
})->addMiddleware(new RoleMiddleware(ResourceService::roles('service-orders', 'read')));
Flight::route('POST /service-orders', static function (): void {
    Flight::json(Flight::resources()->create('service-orders', HttpInput::json()), 201);
})->addMiddleware(new RoleMiddleware(ResourceService::roles('service-orders', 'create')));
Flight::route('PUT /service-orders/@id:[0-9]+', static function ($id): void {
    Flight::json(Flight::resources()->update('service-orders', $id, HttpInput::json()));
})->addMiddleware(new RoleMiddleware(ResourceService::roles('service-orders', 'update')));
Flight::route('DELETE /service-orders/@id:[0-9]+', static function ($id): void {
    Flight::resources()->delete('service-orders', $id);
    Flight::json(['message' => 'Record deleted.']);
})->addMiddleware(new RoleMiddleware(ResourceService::roles('service-orders', 'delete')));
