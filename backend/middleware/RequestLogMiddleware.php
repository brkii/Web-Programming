<?php
declare(strict_types=1);

class RequestLogMiddleware
{
    public function start(): void
    {
        $started = microtime(true);
        Flight::response()->header('Cache-Control', 'no-store')->header('X-Content-Type-Options', 'nosniff');
        register_shutdown_function(static function () use ($started): void {
            $user = Flight::get('user');
            Logger::info('REQUEST', [
                'method' => $_SERVER['REQUEST_METHOD'] ?? 'CLI',
                'route' => substr(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', 0, 500),
                'status' => http_response_code() ?: 200,
                'user' => $user['id'] ?? null, 'role' => $user['role'] ?? null,
                'duration_ms' => (int) round((microtime(true) - $started) * 1000),
            ]);
        });
    }
}
