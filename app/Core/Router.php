<?php
declare(strict_types=1);

namespace Tracelabs\Core;

class Router
{
    private array $routes = [];

    public function get(string $path, array|callable $handler): void
    {
        $this->addRoute('GET', $path, $handler);
    }

    public function post(string $path, array|callable $handler): void
    {
        $this->addRoute('POST', $path, $handler);
    }

    private function addRoute(string $method, string $path, array|callable $handler): void
    {
        $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', trim($path, '/'));
        $regex = '#^/' . ($pattern ? $pattern : '') . '$#';

        $this->routes[] = [
            'method' => $method,
            'path' => '/' . trim($path, '/'),
            'regex' => $regex,
            'handler' => $handler
        ];
    }

    public function dispatch(Request $request): void
    {
        $method = $request->getMethod();
        $uri = $request->getUri();

        $allowed = [];
        foreach ($this->routes as $route) {
            if (preg_match($route['regex'], $uri, $matches)) {
                $params = array_filter($matches, fn($k) => !is_numeric($k), ARRAY_FILTER_USE_KEY);

                foreach (['id', 'eventId'] as $id) {
                    if (isset($params[$id]) && !filter_var($params[$id], FILTER_VALIDATE_INT,
                        ['options' => ['min_range' => 1, 'max_range' => 2147483647]])) {
                        continue 2;
                    }
                }
                if ($route['method'] !== $method) {
                    $allowed[] = $route['method'];
                    continue;
                }
                if (is_callable($route['handler'])) {
                    call_user_func($route['handler'], $request, $params);
                    return;
                }

                if (is_array($route['handler'])) {
                    [$class, $action] = $route['handler'];
                    if (class_exists($class)) {
                        $controller = new $class();
                        if (method_exists($controller, $action)) {
                            $controller->$action($request, $params);
                            return;
                        }
                    }
                }
            }
        }

        if ($allowed) {
            header('Allow: ' . implode(', ', $allowed));
            Response::json(['error' => 'Method not allowed'], 405);
        }
        // 404 Handler
        http_response_code(404);
        View::render('errors/404', ['uri' => $uri], 'main');
    }
}
