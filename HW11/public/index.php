<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 11 - OOP & MVC Contact Manager | Date: 2026-12-12
 *
 * Single entry point (Front Controller): initializes session, registers PSR-4-style autoloader,
 * and dispatches incoming requests through the Router.
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Register autoloader mapping App\* namespaces to lowercase app/ subdirectories
spl_autoload_register(static function (string $class): void {
    $namespaceMap = [
        'App\\Core\\'        => dirname(__DIR__) . '/app/core/',
        'App\\Models\\'      => dirname(__DIR__) . '/app/models/',
        'App\\Controllers\\' => dirname(__DIR__) . '/app/controllers/',
    ];

    foreach ($namespaceMap as $prefix => $baseDir) {
        if (strncmp($class, $prefix, strlen($prefix)) === 0) {
            $relativeClass = substr($class, strlen($prefix));
            $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
            if (is_file($file)) {
                require $file;
            }
            return;
        }
    }
});

use App\Core\Router;

try {
    $router = new Router();
    $router->dispatch();
} catch (\Throwable $e) {
    http_response_code(500);
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Application Error</title></head><body>';
    echo '<h1>Application Error</h1>';
    echo '<p>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>';
    echo '</body></html>';
}
