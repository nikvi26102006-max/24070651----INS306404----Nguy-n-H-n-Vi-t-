<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 12 - Product Management System | Date: 2026-12-13
 *
 * Shared responsive Bootstrap 5 layout with navbar, one-time session flash alerts, and footer.
 */

$flashAlertClass = 'alert-success';
if (!empty($flash) && is_array($flash)) {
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
            <a class="navbar-brand" href="<?= $e($baseUrl . '/') ?>">
                Product Manager
                <span class="brand-pill">MVC</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNavbar">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link <?= ($activeNav ?? '') === 'products' ? 'active fw-semibold' : '' ?>" href="<?= $e($baseUrl . '/') ?>">
                            Products
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= ($activeNav ?? '') === 'categories' ? 'active fw-semibold' : '' ?>" href="<?= $e($baseUrl . '/categories') ?>">
                            Categories
                        </a>
                    </li>
                </ul>
                <div class="d-flex gap-2">
                    <a href="<?= $e($baseUrl . '/products/create') ?>" class="btn btn-primary btn-sm">+ Add Product</a>
                </div>
            </div>
        </div>
    </nav>

    <main class="container py-4 app-main">
        <?php if (!empty($flash) && is_array($flash)): ?>
            <div class="alert <?= $e($flashAlertClass) ?> alert-dismissible fade show shadow-sm" role="alert">
                <?= $e($flash['message'] ?? '') ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?= $content ?>
    </main>

    <footer class="app-footer py-3 mt-auto">
        <div class="container text-center">
            <span>Product Management System &mdash; INS3064 Homework 12 (PHP OOP &amp; MVC) &copy; <?= date('Y') ?></span>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>
