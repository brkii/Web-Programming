<?php
declare(strict_types=1);

final class Roles
{
    public const CUSTOMER = 'customer';
    public const ADMIN = 'admin';
    public const MECHANIC = 'mechanic';
    public const ALL = [self::CUSTOMER, self::ADMIN, self::MECHANIC];
}
