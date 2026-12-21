<?php
declare(strict_types=1);

Flight::route('GET /vehicles', static function (): void {
    Flight::json(Flight::resources()->getAll('vehicles'));
})->addMiddleware(new RoleMiddleware(ResourceService::roles('vehicles', 'read')));
Flight::route('GET /vehicles/@id:[0-9]+', static function ($id): void {
    Flight::json(Flight::resources()->getById('vehicles', $id));
})->addMiddleware(new RoleMiddleware(ResourceService::roles('vehicles', 'read')));
Flight::route('POST /vehicles', static function (): void {
    Flight::json(Flight::resources()->create('vehicles', HttpInput::json()), 201);
})->addMiddleware(new RoleMiddleware(ResourceService::roles('vehicles', 'create')));
Flight::route('PUT /vehicles/@id:[0-9]+', static function ($id): void {
    Flight::json(Flight::resources()->update('vehicles', $id, HttpInput::json()));
})->addMiddleware(new RoleMiddleware(ResourceService::roles('vehicles', 'update')));
Flight::route('DELETE /vehicles/@id:[0-9]+', static function ($id): void {
    Flight::resources()->delete('vehicles', $id);
    Flight::json(['message' => 'Record deleted.']);
})->addMiddleware(new RoleMiddleware(ResourceService::roles('vehicles', 'delete')));
