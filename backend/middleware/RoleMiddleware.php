<?php
declare(strict_types=1);

class RoleMiddleware
{
    public function __construct(private array $roles) {}
    public function before(array $params): void { self::authorizeRoles($this->roles); }
    public static function authorizeRoles(array $roles): void
    {
        $user = Flight::get('user');
        if (!$user) { throw new UnauthorizedException('Please log in to continue.'); }
        if (!in_array($user['role'], $roles, true)) { throw new ForbiddenException('Your role does not allow this action.'); }
    }
}
