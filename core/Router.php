<?php
/**
 * SmartCampus — Router
 * Gère les routes avec support : GET/POST, paramètres URL, middlewares, groupes
 */

class Router
{
    private array $routes     = [];
    private array $middleware = [];
    private string $prefix    = '';
    private array $groupMiddleware = [];

    // ─── Enregistrement des routes ────────────────────────────────────────────

    public function get(string $uri, array|string $action, array $middleware = []): self
    {
        return $this->addRoute('GET', $uri, $action, $middleware);
    }

    public function post(string $uri, array|string $action, array $middleware = []): self
    {
        return $this->addRoute('POST', $uri, $action, $middleware);
    }

    public function put(string $uri, array|string $action, array $middleware = []): self
    {
        return $this->addRoute('PUT', $uri, $action, $middleware);
    }

    public function delete(string $uri, array|string $action, array $middleware = []): self
    {
        return $this->addRoute('DELETE', $uri, $action, $middleware);
    }

    /**
     * Groupe de routes avec préfixe et/ou middleware partagés
     */
    public function group(array $options, callable $callback): void
    {
        $previousPrefix = $this->prefix;
        $previousGroupMw = $this->groupMiddleware;

        $this->prefix = $previousPrefix . ($options['prefix'] ?? '');
        $this->groupMiddleware = array_merge(
            $previousGroupMw,
            $options['middleware'] ?? []
        );

        $callback($this);

        $this->prefix = $previousPrefix;
        $this->groupMiddleware = $previousGroupMw;
    }

    private function addRoute(string $method, string $uri, array|string $action, array $middleware): self
    {
        $uri = $this->prefix . '/' . ltrim($uri, '/');
        $uri = rtrim($uri, '/') ?: '/';

        $this->routes[] = [
            'method'     => $method,
            'uri'        => $uri,
            'action'     => $action,
            'middleware' => array_merge($this->groupMiddleware, $middleware),
            'pattern'    => $this->uriToPattern($uri),
        ];

        return $this;
    }

    // ─── Résolution ───────────────────────────────────────────────────────────

    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri    = $this->getCurrentUri();

        // Simuler PUT/DELETE via POST + champ _method
        if ($method === 'POST' && isset($_POST['_method'])) {
            $method = strtoupper($_POST['_method']);
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) continue;

            $params = $this->matchUri($route['pattern'], $uri);

            if ($params === false) continue;

            // Exécuter les middlewares
            foreach ($route['middleware'] as $mw) {
                $this->runMiddleware($mw);
            }

            // Exécuter le contrôleur
            $this->callAction($route['action'], $params);
            return;
        }

        // 404
        $this->handle404();
    }

    private function getCurrentUri(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';

        // Retirer la base URL et le query string
        $basePath = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
        $uri = substr($uri, strlen($basePath));
        $uri = strtok($uri, '?');
        $uri = '/' . ltrim($uri, '/');
        $uri = rtrim($uri, '/') ?: '/';

        return $uri;
    }

    private function uriToPattern(string $uri): string
    {
        // /students/{id} → regex avec groupe nommé
        $pattern = preg_replace('/\{([a-z_]+)\}/', '(?P<$1>[^/]+)', $uri);
        return '#^' . $pattern . '$#';
    }

    private function matchUri(string $pattern, string $uri): array|false
    {
        if (preg_match($pattern, $uri, $matches)) {
            // Ne garder que les paramètres nommés
            return array_filter($matches, fn($k) => !is_int($k), ARRAY_FILTER_USE_KEY);
        }
        return false;
    }

    private function runMiddleware(string $name): void
    {
        $middlewareMap = [
            'auth'        => \App\Middleware\AuthMiddleware::class,
            'guest'       => \App\Middleware\GuestMiddleware::class,
            'admin'       => \App\Middleware\AdminMiddleware::class,
            'super_admin' => \App\Middleware\SuperAdminMiddleware::class,
            'professor'   => \App\Middleware\ProfessorMiddleware::class,
            'tenant'      => \App\Middleware\TenantMiddleware::class,
            'throttle'    => \App\Middleware\ThrottleMiddleware::class,
        ];

        if (!isset($middlewareMap[$name])) {
            throw new RuntimeException("Middleware inconnu : $name");
        }

        $mw = new $middlewareMap[$name]();
        $mw->handle();
    }

    private function callAction(array|string $action, array $params): void
    {
        // Format : [ControllerClass::class, 'method']
        if (is_array($action)) {
            [$controllerClass, $method] = $action;
            $controller = new $controllerClass();

            if (!method_exists($controller, $method)) {
                throw new RuntimeException(
                    "Méthode $method introuvable dans $controllerClass"
                );
            }

            $controller->$method(...array_values($params));
            return;
        }

        // Format : 'Controller@method'
        if (is_string($action) && str_contains($action, '@')) {
            [$class, $method] = explode('@', $action);
            $controller = new $class();
            $controller->$method(...array_values($params));
            return;
        }

        // Callable simple
        if (is_callable($action)) {
            $action(...array_values($params));
        }
    }

    private function handle404(): void
    {
        http_response_code(404);
        if (file_exists(ROOT . '/resources/views/errors/404.php')) {
            require ROOT . '/resources/views/errors/404.php';
        } else {
            echo '<h1>404 — Page introuvable</h1>';
        }
    }
}
