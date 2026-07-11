<?php

namespace App\Core;

/**
 * A small HTTP router.
 *
 * It stores a list of routes and, given the current request, finds the one that
 * matches and calls the right controller method. A route is a combination of an
 * HTTP method (GET, POST) and a URL path pattern.
 *
 * Patterns may contain a placeholder like {id}. We turn that into a regular
 * expression so "/products/{id}" matches "/products/42" and captures 42, which
 * is then passed as an argument to the controller method.
 */
class Router
{
    /** @var array<int, array{method:string, pattern:string, handler:array}> */
    private array $routes = [];

    private string $basePath;

    public function __construct(string $basePath = '')
    {
        $this->basePath = $basePath;
    }

    /**
     * Register a GET route.
     *
     * @param string $pattern URL pattern, e.g. "/products/{id}"
     * @param array  $handler [ControllerClass::class, 'methodName']
     */
    public function get(string $pattern, array $handler): void
    {
        $this->routes[] = ['method' => 'GET', 'pattern' => $pattern, 'handler' => $handler];
    }

    /** Register a POST route. */
    public function post(string $pattern, array $handler): void
    {
        $this->routes[] = ['method' => 'POST', 'pattern' => $pattern, 'handler' => $handler];
    }

    /**
     * Match the current request against the routes and run the handler.
     *
     * $method comes from $_SERVER['REQUEST_METHOD'], $uri from the request path.
     */
    public function dispatch(string $method, string $uri): void
    {
        // Strip any base path (used when the app is hosted under a subfolder)
        // and the query string, then normalise a bare "" to "/".
        $path = parse_url($uri, PHP_URL_PATH) ?? '/';
        if ($this->basePath !== '' && str_starts_with($path, $this->basePath)) {
            $path = substr($path, strlen($this->basePath));
        }
        $path = '/' . trim($path, '/');

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            // Convert the pattern to a regex. {id} becomes a capture group that
            // matches anything except a slash.
            $regex = '#^' . preg_replace('#\{[a-zA-Z_]+\}#', '([^/]+)', $route['pattern']) . '$#';

            if (preg_match($regex, $path, $matches)) {
                array_shift($matches); // drop the full match, keep captured params

                [$class, $action] = $route['handler'];
                $controller = new $class();

                // Call the controller method with any captured URL parameters.
                $controller->{$action}(...$matches);
                return;
            }
        }

        // No route matched.
        http_response_code(404);
        echo '404 Not Found';
    }
}
