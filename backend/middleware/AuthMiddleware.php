<?php
declare(strict_types=1);

class AuthMiddleware
{
    public function before(array $params): void
    {
        $header = Flight::request()->getHeader('Authorization') ?: ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
        if (!preg_match('/^Bearer\s+(\S+)$/iD', $header, $match) || strlen($match[1]) > 8192) {
            throw new UnauthorizedException('Please log in to continue.');
        }
        Flight::set('user', Flight::authService()->authenticate($match[1]));
    }
}
