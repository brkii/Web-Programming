<?php
declare(strict_types=1);

Flight::route('GET /parts', static function (): void {
    Flight::json(Flight::resources()->getAll('parts'));
})->addMiddleware(new RoleMiddleware(ResourceService::roles('parts', 'read')));
Flight::route('GET /parts/@id:[0-9]+', static function ($id): void {
    Flight::json(Flight::resources()->getById('parts', $id));
})->addMiddleware(new RoleMiddleware(ResourceService::roles('parts', 'read')));
Flight::route('POST /parts', static function (): void {
    Flight::json(Flight::resources()->create('parts', HttpInput::json()), 201);
})->addMiddleware(new RoleMiddleware(ResourceService::roles('parts', 'create')));
Flight::route('PUT /parts/@id:[0-9]+', static function ($id): void {
    Flight::json(Flight::resources()->update('parts', $id, HttpInput::json()));
})->addMiddleware(new RoleMiddleware(ResourceService::roles('parts', 'update')));
Flight::route('DELETE /parts/@id:[0-9]+', static function ($id): void {
    Flight::resources()->delete('parts', $id);
    Flight::json(['message' => 'Record deleted.']);
})->addMiddleware(new RoleMiddleware(ResourceService::roles('parts', 'delete')));
