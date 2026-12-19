<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 14 - Security Audit & Hardening | Date: 2026-12-14
 *
 * Shared responsive Bootstrap 5 layout with auth-aware navbar, CSRF-protected logout form,
 * one-time $_SESSION['flash'] alerts, and CSP-compliant external JS.
 */

use App\Core\Auth;
use App\Core\Csrf;

$isLoggedIn = Auth::check();
$currentUsername = $isLoggedIn ? (string) ($_SESSION['username'] ?? 'Account') : '';

$flash = null;
if (isset($_SESSION['flash']) && is_array($_SESSION['flash'])) {
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

$flashAlertClass = 'alert-success';
if ($flash !== null) {
    $flashType = (string) ($flash['type'] ?? 'success');
    $flashAlertClass = match ($flashType) {
        'error'   => 'alert-danger',
        'warning' => 'alert-warning',
        default   => 'alert-success',
    };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $e($pageTitle ?? 'Product Management System') ?> | Product Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="<?= $e($assetUrl) ?>/css/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="<?= $e($isLoggedIn ? $baseUrl . '/products' : $baseUrl . '/login') ?>">
                Product Manager
                <span class="brand-pill">Auth MVC</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNavbar">
                <?php if ($isLoggedIn): ?>
                    <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                        <li class="nav-item">
                            <a class="nav-link <?= ($activeNav ?? '') === 'products' ? 'active fw-semibold' : '' ?>" href="<?= $e($baseUrl . '/products') ?>">
                                Products
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= ($activeNav ?? '') === 'categories' ? 'active fw-semibold' : '' ?>" href="<?= $e($baseUrl . '/categories') ?>">
                                Categories
                            </a>
                        </li>
                    </ul>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <a href="<?= $e($baseUrl . '/products/create') ?>" class="btn btn-primary btn-sm">+ Add Product</a>
                        <div class="dropdown">
                            <button
                                class="btn btn-outline-light btn-sm dropdown-toggle"
                                type="button"
                                id="userMenuDropdown"
                                data-bs-toggle="dropdown"
                                aria-expanded="false"
                            >
                                <?= $e($currentUsername) ?>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="userMenuDropdown">
                                <li>
                                    <span class="dropdown-item-text small text-muted">
                                        Signed in as <strong><?= $e($currentUsername) ?></strong>
                                    </span>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item <?= ($activeNav ?? '') === 'profile' ? 'active' : '' ?>" href="<?= $e($baseUrl . '/profile') ?>">
                                        Profile
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="<?= $e($baseUrl . '/change-password') ?>">
                                        Change Password
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="post" action="<?= $e($baseUrl . '/logout') ?>" class="m-0">
                                        <?= Csrf::inputField() ?>
                                        <button type="submit" class="dropdown-item text-danger fw-semibold">Logout</button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    </div>
                <?php else: ?>
                    <ul class="navbar-nav ms-auto mb-2 mb-lg-0 gap-lg-2">
                        <li class="nav-item">
                            <a class="nav-link <?= ($activeNav ?? '') === 'login' ? 'active fw-semibold' : '' ?>" href="<?= $e($baseUrl . '/login') ?>">
                                Login
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="btn btn-primary btn-sm ms-lg-1 mt-1 mt-lg-0" href="<?= $e($baseUrl . '/register') ?>">
                                Register
                            </a>
                        </li>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <main class="container py-4 app-main">
        <?php if ($flash !== null): ?>
            <div class="alert <?= $e($flashAlertClass) ?> alert-dismissible fade show shadow-sm" role="alert">
                <?= $e((string) ($flash['message'] ?? '')) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?= $content ?>
    </main>

    <footer class="app-footer py-3 mt-auto">
        <div class="container text-center">
            <span>Product Management System &mdash; INS3064 Homework 14 (Security Audit &amp; Hardening) &copy; <?= $e(date('Y')) ?></span>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="<?= $e($assetUrl) ?>/js/app.js" defer></script>
</body>
</html>
