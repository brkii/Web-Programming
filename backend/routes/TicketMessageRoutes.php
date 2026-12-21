<?php
declare(strict_types=1);

Flight::route('GET /ticket-messages', static function (): void {
    Flight::json(Flight::resources()->getAll('ticket-messages'));
})->addMiddleware(new RoleMiddleware(ResourceService::roles('ticket-messages', 'read')));
Flight::route('GET /ticket-messages/@id:[0-9]+', static function ($id): void {
    Flight::json(Flight::resources()->getById('ticket-messages', $id));
})->addMiddleware(new RoleMiddleware(ResourceService::roles('ticket-messages', 'read')));
Flight::route('POST /ticket-messages', static function (): void {
    Flight::json(Flight::resources()->create('ticket-messages', HttpInput::json()), 201);
})->addMiddleware(new RoleMiddleware(ResourceService::roles('ticket-messages', 'create')));
Flight::route('PUT /ticket-messages/@id:[0-9]+', static function ($id): void {
    Flight::json(Flight::resources()->update('ticket-messages', $id, HttpInput::json()));
})->addMiddleware(new RoleMiddleware(ResourceService::roles('ticket-messages', 'update')));
Flight::route('DELETE /ticket-messages/@id:[0-9]+', static function ($id): void {
    Flight::resources()->delete('ticket-messages', $id);
    Flight::json(['message' => 'Record deleted.']);
})->addMiddleware(new RoleMiddleware(ResourceService::roles('ticket-messages', 'delete')));
