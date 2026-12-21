<?php
declare(strict_types=1);

Flight::route('GET /service-requests', static function (): void {
    Flight::json(Flight::resources()->getAll('service-requests'));
})->addMiddleware(new RoleMiddleware(ResourceService::roles('service-requests', 'read')));
Flight::route('GET /service-requests/@id:[0-9]+', static function ($id): void {
    Flight::json(Flight::resources()->getById('service-requests', $id));
})->addMiddleware(new RoleMiddleware(ResourceService::roles('service-requests', 'read')));
Flight::route('POST /service-requests', static function (): void {
    Flight::json(Flight::resources()->create('service-requests', HttpInput::json()), 201);
})->addMiddleware(new RoleMiddleware(ResourceService::roles('service-requests', 'create')));
Flight::route('PUT /service-requests/@id:[0-9]+', static function ($id): void {
    Flight::json(Flight::resources()->update('service-requests', $id, HttpInput::json()));
})->addMiddleware(new RoleMiddleware(ResourceService::roles('service-requests', 'update')));
Flight::route('DELETE /service-requests/@id:[0-9]+', static function ($id): void {
    Flight::resources()->delete('service-requests', $id);
    Flight::json(['message' => 'Record deleted.']);
})->addMiddleware(new RoleMiddleware(ResourceService::roles('service-requests', 'delete')));
