<?php
declare(strict_types=1);

Flight::route('GET /users', static function (): void {
    Flight::json(Flight::resources()->getAll('users'));
})->addMiddleware(new RoleMiddleware(ResourceService::roles('users', 'read')));
Flight::route('GET /users/@id:[0-9]+', static function ($id): void {
    Flight::json(Flight::resources()->getById('users', $id));
})->addMiddleware(new RoleMiddleware(ResourceService::roles('users', 'read')));
Flight::route('POST /users', static function (): void {
    Flight::json(Flight::resources()->create('users', HttpInput::json()), 201);
})->addMiddleware(new RoleMiddleware(ResourceService::roles('users', 'create')));
Flight::route('PUT /users/@id:[0-9]+', static function ($id): void {
    Flight::json(Flight::resources()->update('users', $id, HttpInput::json()));
})->addMiddleware(new RoleMiddleware(ResourceService::roles('users', 'update')));
Flight::route('DELETE /users/@id:[0-9]+', static function ($id): void {
    Flight::resources()->delete('users', $id);
    Flight::json(['message' => 'Record deleted.']);
})->addMiddleware(new RoleMiddleware(ResourceService::roles('users', 'delete')));
