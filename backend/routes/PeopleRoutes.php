<?php
declare(strict_types=1);

Flight::route('GET /people', static function (): void {
    Flight::json(Flight::resources()->people());
});
