<?php
declare(strict_types=1);

class ErrorMiddleware
{
    public function handle(Throwable $e): void
    {
        $status = $e instanceof HttpException ? $e->getStatus() : 500;
        $message = $e instanceof HttpException ? $e->getMessage() : 'Something went wrong on the server. Please try again later.';
        $user = Flight::get('user');
        $cause = $e;
        while ($cause->getPrevious()) { $cause = $cause->getPrevious(); }
        Logger::error('REQUEST_ERROR', [
            'status' => $status, 'user' => $user['id'] ?? null, 'role' => $user['role'] ?? null,
            'method' => $_SERVER['REQUEST_METHOD'] ?? 'CLI',
            'route' => substr(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', 0, 500),
            'exception' => get_class($e), 'message' => $message,
            'file' => basename($e->getFile()), 'line' => $e->getLine(),
            'cause' => get_class($cause),
            'database_code' => $cause instanceof PDOException ? ($cause->errorInfo[1] ?? null) : null,
        ]);
        Flight::response()->clearBody()->status($status)->header('Content-Type', 'application/json; charset=utf-8')
            ->write(json_encode(['error' => $message], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE))->send();
    }
    public function notFound(): void { $this->handle(new NotFoundException('Endpoint not found.')); }
}
