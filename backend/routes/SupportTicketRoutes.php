<?php
declare(strict_types=1);

Flight::route('GET /support-tickets', static function (): void {
    Flight::json(Flight::resources()->getAll('support-tickets'));
})->addMiddleware(new RoleMiddleware(ResourceService::roles('support-tickets', 'read')));
Flight::route('GET /support-tickets/@id:[0-9]+', static function ($id): void {
    Flight::json(Flight::resources()->getById('support-tickets', $id));
})->addMiddleware(new RoleMiddleware(ResourceService::roles('support-tickets', 'read')));
Flight::route('POST /support-tickets', static function (): void {
    Flight::json(Flight::resources()->create('support-tickets', HttpInput::json()), 201);
})->addMiddleware(new RoleMiddleware(ResourceService::roles('support-tickets', 'create')));
Flight::route('PUT /support-tickets/@id:[0-9]+', static function ($id): void {
    Flight::json(Flight::resources()->update('support-tickets', $id, HttpInput::json()));
})->addMiddleware(new RoleMiddleware(ResourceService::roles('support-tickets', 'update')));
Flight::route('DELETE /support-tickets/@id:[0-9]+', static function ($id): void {
    Flight::resources()->delete('support-tickets', $id);
    Flight::json(['message' => 'Record deleted.']);
})->addMiddleware(new RoleMiddleware(ResourceService::roles('support-tickets', 'delete')));
