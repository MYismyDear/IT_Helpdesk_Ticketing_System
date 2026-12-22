<?php

declare(strict_types=1);

use App\Helpers\Auth;
use App\Helpers\Response;
use App\Helpers\Router;
use App\Middleware\AuthMiddleware;
use App\Repositories\NotificationRepository;

return static function (Router $router): void {
    $router->add('GET', '/api/notifications/unread-count', static function (): void {
        $count = (new NotificationRepository())->countUnreadForUser(Auth::id());
        Response::json(['unread_count' => $count]);
    }, [AuthMiddleware::class]);
};
