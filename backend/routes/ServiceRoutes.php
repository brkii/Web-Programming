<?php
declare(strict_types=1);

Flight::route('GET /services', static function (): void {
    Flight::json(Flight::resources()->getAll('services'));
})->addMiddleware(new RoleMiddleware(ResourceService::roles('services', 'read')));
Flight::route('GET /services/@id:[0-9]+', static function ($id): void {
    Flight::json(Flight::resources()->getById('services', $id));
})->addMiddleware(new RoleMiddleware(ResourceService::roles('services', 'read')));
Flight::route('POST /services', static function (): void {
    Flight::json(Flight::resources()->create('services', HttpInput::json()), 201);
})->addMiddleware(new RoleMiddleware(ResourceService::roles('services', 'create')));
Flight::route('PUT /services/@id:[0-9]+', static function ($id): void {
    Flight::json(Flight::resources()->update('services', $id, HttpInput::json()));
})->addMiddleware(new RoleMiddleware(ResourceService::roles('services', 'update')));
Flight::route('DELETE /services/@id:[0-9]+', static function ($id): void {
    Flight::resources()->delete('services', $id);
    Flight::json(['message' => 'Record deleted.']);
})->addMiddleware(new RoleMiddleware(ResourceService::roles('services', 'delete')));
