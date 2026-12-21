<?php
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/logs/error.log');
require __DIR__ . '/vendor/autoload.php';

Flight::set('flight.log_errors', false);
$errors = new ErrorMiddleware();
Flight::map('error', [$errors, 'handle']);
Flight::map('notFound', [$errors, 'notFound']);
Flight::before('start', [new RequestLogMiddleware(), 'start']);
Flight::register('authService', AuthService::class);
Flight::map('resources', static fn(): ResourceService => new ResourceService(Flight::get('user')));

Flight::register('userService', UserService::class);
Flight::register('vehicleService', VehicleService::class);
Flight::register('serviceService', ServiceService::class);
Flight::register('partService', PartService::class);
Flight::register('serviceRequestService', ServiceRequestService::class);
Flight::register('serviceOrderService', ServiceOrderService::class);
Flight::register('serviceOrderItemService', ServiceOrderItemService::class);
Flight::register('supportTicketService', SupportTicketService::class);
Flight::register('ticketMessageService', TicketMessageService::class);
Flight::register('vinService', VinService::class);

Flight::route('GET /', static function (): void { Flight::json(['app' => 'PitStop OS API', 'milestone' => 4]); });
require __DIR__ . '/routes/AuthRoutes.php';
Flight::group('', static function (): void {
    foreach (glob(__DIR__ . '/routes/*Routes.php') as $file) {
        if (basename($file) !== 'AuthRoutes.php') { require $file; }
    }
}, [new AuthMiddleware()]);
Flight::start();
