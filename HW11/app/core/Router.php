<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 11 - OOP & MVC Contact Manager | Date: 2026-12-12
 *
 * Front-controller Router supporting both clean URLs and ?route= query parameters.
 */

namespace App\Core;

use App\Controllers\ContactController;

class Router
{
    /** @var array<string, array<string, array{0: class-string, 1: string}>> */
    private array $routes = [];
    private string $baseUrl = '';
    private string $assetUrl = '';

    public function __construct()
    {
        $this->detectPaths();
        $this->registerDefaultRoutes();
    }

    /**
     * Register a route for one or more HTTP methods.
     *
     * @param string|string[] $methods
     * @param string          $path
     * @param class-string    $controllerClass
     * @param string          $action
     */
    public function add(string|array $methods, string $path, string $controllerClass, string $action): void
    {
        $normalizedPath = $this->normalizeRoute($path);
        $methodList = is_array($methods) ? $methods : [$methods];

        foreach ($methodList as $method) {
            $upperMethod = strtoupper($method);
            $this->routes[$normalizedPath][$upperMethod] = [$controllerClass, $action];
        }
    }

    /**
     * Register all Contact Manager routes and short/long aliases.
     */
    private function registerDefaultRoutes(): void
    {
        // List contacts
        $this->add('GET', '/', ContactController::class, 'index');
        $this->add('GET', '/contacts', ContactController::class, 'index');

        // Show create contact form
        $this->add('GET', '/create', ContactController::class, 'create');
        $this->add('GET', '/contacts/create', ContactController::class, 'create');

        // Store new contact (POST)
        $this->add('POST', '/store', ContactController::class, 'store');
        $this->add('POST', '/contacts/store', ContactController::class, 'store');

        // Show edit contact form
        $this->add('GET', '/edit', ContactController::class, 'edit');
        $this->add('GET', '/contacts/edit', ContactController::class, 'edit');

        // Update existing contact (POST)
        $this->add('POST', '/update', ContactController::class, 'update');
        $this->add('POST', '/contacts/update', ContactController::class, 'update');

        // Delete contact (GET shows confirmation page, POST performs deletion)
        $this->add(['GET', 'POST'], '/delete', ContactController::class, 'delete');
        $this->add(['GET', 'POST'], '/contacts/delete', ContactController::class, 'delete');
    }

    /**
     * Resolve the current HTTP request and invoke the matched controller action.
     */
    public function dispatch(): void
    {
        $route = $this->resolveRoute();
        $httpMethod = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

        if (!isset($this->routes[$route])) {
            $controller = new ContactController($this->baseUrl, $this->assetUrl);
            $controller->notFound('The page you requested could not be found.');
            return;
        }

        $allowedHandlers = $this->routes[$route];

        if (!isset($allowedHandlers[$httpMethod])) {
            $controller = new ContactController($this->baseUrl, $this->assetUrl);
            $controller->methodNotAllowed(array_keys($allowedHandlers));
            return;
        }

        [$controllerClass, $action] = $allowedHandlers[$httpMethod];
        $controller = new $controllerClass($this->baseUrl, $this->assetUrl);
        $controller->$action();
    }

    /**
     * Determine the active route from $_GET['route'] or $_SERVER['REQUEST_URI'].
     */
    public function resolveRoute(): string
    {
        if (isset($_GET['route']) && trim((string) $_GET['route']) !== '') {
            return $this->normalizeRoute((string) $_GET['route']);
        }

        $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $requestPath = (string) (parse_url($requestUri, PHP_URL_PATH) ?: '/');
        $requestPath = rawurldecode($requestPath);

        // Strip base URL prefix (case-insensitive for Windows/XAMPP compatibility)
        if ($this->baseUrl !== '' && stripos($requestPath, $this->baseUrl) === 0) {
            $requestPath = substr($requestPath, strlen($this->baseUrl));
        }

        // Strip optional /index.php front-controller segment
        if (preg_match('#^/index\.php(?:/|$)#i', $requestPath)) {
            $requestPath = (string) preg_replace('#^/index\.php#i', '', $requestPath);
        }

        return $this->normalizeRoute($requestPath);
    }

    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    public function getAssetUrl(): string
    {
        return $this->assetUrl;
    }

    /**
     * Detect dynamic base URL and static asset URL for both root and /public/ entry access.
     */
    private function detectPaths(): void
    {
        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        $publicBase = rtrim(dirname($scriptName), '/');
        if ($publicBase === '.' || $publicBase === '/') {
            $publicBase = '';
        }

        $projectBase = $publicBase;
        if (preg_match('#/public$#i', $publicBase)) {
            $projectBase = (string) preg_replace('#/public$#i', '', $publicBase);
        }

        $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $requestPath = (string) (parse_url($requestUri, PHP_URL_PATH) ?: '/');

        if ($publicBase !== '' && stripos($requestPath, $publicBase) === 0) {
            $this->baseUrl = $publicBase;
        } else {
            $this->baseUrl = $projectBase;
        }

        $this->assetUrl = $publicBase;
    }

    /**
     * Normalize a route path to start with '/' and omit trailing slashes (except '/').
     */
    private function normalizeRoute(string $route): string
    {
        $route = trim($route);
        $route = (string) preg_replace('#/+#', '/', $route);
        $route = '/' . ltrim($route, '/');

        if ($route !== '/') {
            $route = rtrim($route, '/');
        }

        return strtolower($route);
    }
}
