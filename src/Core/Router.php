<?php
namespace App\Core;

class Router {
    private array $routes = [];

    public function add(string $method, string $path, callable|array $handler): void {
        $this->routes[] = [
            'method'  => strtoupper($method),
            'path'    => $path,
            'handler' => $handler
        ];
    }

    public function dispatch(string $method, string $uri): void {
        $path = (string) (parse_url($uri, PHP_URL_PATH) ?: '/');
        $path = $this->stripBasePath($path);
        $method = strtoupper($method);

        foreach ($this->routes as $route) {
            $pattern = preg_replace_callback('/\{([a-zA-Z0-9_]+)\}/', function (array $m): string {
                return $m[1] === 'id' ? '([0-9]+)' : '([a-zA-Z0-9_-]+)';
            }, $route['path']);
            $pattern = '#^' . $pattern . '$#';

            if ($route['method'] === $method && preg_match($pattern, $path, $matches)) {
                array_shift($matches);
                $handler = $route['handler'];
                if (is_array($handler) && count($handler) === 2 && is_string($handler[0])) {
                    $controllerClass = $handler[0];
                    $action = $handler[1];
                    $handler = [new $controllerClass(), $action];
                }
                call_user_func_array($handler, $matches);
                return;
            }
        }

        Response::json(false, "Endpoint {$method} {$path} tidak ditemukan", null, 404);
    }

    private function stripBasePath(string $path): string {
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        if ($scriptName !== '' && str_ends_with($scriptName, '.php')) {
            if (str_starts_with($path, $scriptName)) {
                $path = substr($path, strlen($scriptName)) ?: '/';
            } else {
                $baseDir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
                if ($baseDir !== '' && $baseDir !== '.' && str_starts_with($path, $baseDir)) {
                    $path = substr($path, strlen($baseDir)) ?: '/';
                }
            }
        }

        if ($path !== '/') {
            $path = rtrim($path, '/') ?: '/';
        }

        return $path;
    }
}
