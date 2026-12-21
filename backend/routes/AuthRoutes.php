<?php
declare(strict_types=1);

Flight::route('POST /auth/register', static function (): void {
    Flight::json(Flight::authService()->register(HttpInput::json()), 201);
});
Flight::route('POST /auth/login', static function (): void {
    Flight::json(Flight::authService()->login(HttpInput::json()));
});
Flight::route('GET /auth/me', static function (): void {
    Flight::json(Flight::get('user'));
})->addMiddleware(new AuthMiddleware());
