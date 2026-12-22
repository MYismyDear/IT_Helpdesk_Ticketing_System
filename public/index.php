<?php

declare(strict_types=1);

use App\Helpers\Config;
use App\Helpers\ErrorHandler;
use App\Helpers\Request;
use App\Helpers\Router;
use App\Helpers\Session;
use App\Middleware\CsrfMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use Dotenv\Dotenv;

require_once dirname(__DIR__) . '/vendor/autoload.php';

$rootPath = dirname(__DIR__);
if (is_file($rootPath . '/.env')) {
    Dotenv::createImmutable($rootPath)->safeLoad();
}

date_default_timezone_set((string) Config::get('app.timezone', 'UTC'));
ErrorHandler::register();

$request = new Request();
Session::start($request->isHttps());

$router = new Router();

$registerWeb = require $rootPath . '/routes/web.php';
$registerWeb($router);

$registerApi = require $rootPath . '/routes/api.php';
$registerApi($router);

$router->dispatch($request, [
    SecurityHeadersMiddleware::class,
    CsrfMiddleware::class,
]);
