<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 14 - Security Audit & Hardening | Date: 2026-12-14
 *
 * Clean URL & ?route= Router enforcing CSRF verification on every POST request.
 */

namespace App\Core;

use App\Controllers\AuthController;
use App\Controllers\CategoryController;
use App\Controllers\ProductController;
use App\Controllers\UserController;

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
            $this->routes[$normalizedPath][strtoupper($method)] = [$controllerClass, $action];
        }
    }

    /**
     * Register all Authentication, User Profile, Product, and Category routes.
     */
    private function registerDefaultRoutes(): void
    {
        // Authentication routes (POST-only logout prevents GET logout CSRF)
        $this->add('GET', '/login', AuthController::class, 'showLogin');
        $this->add('POST', '/login', AuthController::class, 'login');
        $this->add('GET', '/register', AuthController::class, 'showRegister');
        $this->add('POST', '/register', AuthController::class, 'register');
        $this->add('POST', '/logout', AuthController::class, 'logout');

        // Authenticated user profile & password routes
        $this->add('GET', '/profile', UserController::class, 'profile');
        $this->add('POST', '/profile', UserController::class, 'updateEmail');
        $this->add('GET', '/change-password', UserController::class, 'showChangePassword');
        $this->add('POST', '/change-password', UserController::class, 'changePassword');

        // Products CRUD (protected by Auth::requireAuth)
        $this->add('GET', '/', ProductController::class, 'index');
        $this->add('GET', '/products', ProductController::class, 'index');
        $this->add('GET', '/products/show', ProductController::class, 'show');
        $this->add('GET', '/products/create', ProductController::class, 'create');
        $this->add('POST', '/products/store', ProductController::class, 'store');
        $this->add('GET', '/products/edit', ProductController::class, 'edit');
        $this->add('POST', '/products/update', ProductController::class, 'update');
        $this->add('POST', '/products/delete', ProductController::class, 'delete');

        // Categories CRUD (protected by Auth::requireAuth)
        $this->add('GET', '/categories', CategoryController::class, 'index');
        $this->add('GET', '/categories/create', CategoryController::class, 'create');
        $this->add('POST', '/categories/store', CategoryController::class, 'store');
        $this->add('GET', '/categories/edit', CategoryController::class, 'edit');
        $this->add('POST', '/categories/update', CategoryController::class, 'update');
        $this->add('POST', '/categories/delete', CategoryController::class, 'delete');
    }

    /**
     * Match the incoming request, enforce CSRF on POST requests, and invoke the controller action.
     */
    public function dispatch(): void
    {
        $route = $this->resolveRoute();
        $httpMethod = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

        if (!isset($this->routes[$route])) {
            $controller = new ProductController($this->baseUrl, $this->assetUrl);
            $controller->notFound('The page you requested could not be found.');
            return;
        }

        $allowedHandlers = $this->routes[$route];
        if (!isset($allowedHandlers[$httpMethod])) {
            $controller = new ProductController($this->baseUrl, $this->assetUrl);
            $controller->methodNotAllowed(array_keys($allowedHandlers));
            return;
        }

        // Enforce CSRF verification globally on every POST request
        if ($httpMethod === 'POST') {
            Csrf::verifyOrAbort($this->baseUrl, $this->assetUrl);
        }

        [$controllerClass, $action] = $allowedHandlers[$httpMethod];
        $controller = new $controllerClass($this->baseUrl, $this->assetUrl);
        $controller->$action();
    }

    /**
     * Resolve the normalized route path from $_GET['route'] or $_SERVER['REQUEST_URI'].
     */
    public function resolveRoute(): string
    {
        if (isset($_GET['route']) && trim((string) $_GET['route']) !== '') {
            return $this->normalizeRoute((string) $_GET['route']);
        }

        $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $requestPath = (string) (parse_url($requestUri, PHP_URL_PATH) ?: '/');
        $requestPath = rawurldecode($requestPath);

        if ($this->baseUrl !== '' && stripos($requestPath, $this->baseUrl) === 0) {
            $requestPath = substr($requestPath, strlen($this->baseUrl));
        }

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
     * Detect dynamic base URL and public asset URL for both root and /public/ access.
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
     * Normalize a route path to lowercase with a single leading slash and no trailing slash.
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
