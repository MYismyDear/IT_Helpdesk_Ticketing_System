<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Regex-based HTTP router with per-route middleware pipelines.
 */
final class Router
{
    /** @var array<int, array{method: string, pattern: string, handler: callable|string, middlewares: array<int, callable|string>}> */
    private array $routes = [];

    /**
     * @param callable|string $handler
     * @param array<int, callable|string> $middlewares
     */
    public function add(string $method, string $path, callable|string $handler, array $middlewares = []): void
    {
        $normalizedPath = '/' . trim($path, '/');
        if ($normalizedPath !== '/') {
            $normalizedPath = rtrim($normalizedPath, '/');
        }

        $regex = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', '(?P<$1>[^/]+)', $normalizedPath);
        $pattern = '#^' . $regex . '$#';

        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $pattern,
            'handler' => $handler,
            'middlewares' => $middlewares,
        ];
    }

    /**
     * @param array<int, callable|string> $globalMiddlewares
     */
    public function dispatch(Request $request, array $globalMiddlewares = []): void
    {
        $method = $request->method();
        $path = $request->path();

        $matchedRoute = null;
        $params = [];

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            if (preg_match($route['pattern'], $path, $matches) === 1) {
                foreach ($matches as $key => $val) {
                    if (is_string($key)) {
                        $params[$key] = $val;
                    }
                }
                $matchedRoute = $route;
                break;
            }
        }

        if ($matchedRoute === null) {
            // Still run global middlewares (like SecurityHeaders) before rendering 404
            $this->runPipeline($globalMiddlewares, $request, static function (): void {
                Response::abort(404);
            });
            return;
        }

        $request->setRouteParams($params);
        $pipeline = array_merge($globalMiddlewares, $matchedRoute['middlewares']);
        $handler = $matchedRoute['handler'];

        $this->runPipeline($pipeline, $request, function (Request $req) use ($handler): void {
            $this->invokeHandler($handler, $req);
        });
    }

    /**
     * @param array<int, callable|string> $middlewares
     */
    private function runPipeline(array $middlewares, Request $request, callable $core): void
    {
        $runner = array_reduce(
            array_reverse($middlewares),
            function (callable $next, callable|string $middleware): callable {
                return function (Request $req) use ($middleware, $next): void {
                    if (is_string($middleware)) {
                        [$class, $arg] = array_pad(explode(':', $middleware, 2), 2, null);
                        $instance = $arg !== null ? new $class($arg) : new $class();
                        $instance->handle($req, $next);
                        return;
                    }
                    $middleware($req, $next);
                };
            },
            $core
        );

        $runner($request);
    }

    private function invokeHandler(callable|string $handler, Request $request): void
    {
        if (is_callable($handler)) {
            $handler($request);
            return;
        }

        [$controllerClass, $action] = explode('@', $handler, 2);
        if (!str_contains($controllerClass, '\\')) {
            $controllerClass = 'App\\Controllers\\' . $controllerClass;
        }
        $controller = new $controllerClass();
        $controller->{$action}($request);
    }
}
