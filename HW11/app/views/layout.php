<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 11 - OOP & MVC Contact Manager | Date: 2026-12-12
 *
 * Shared application layout template: HTML shell, navigation bar, dynamic stylesheet link,
 * one-time session flash messages, and footer.
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $e($pageTitle ?? 'Contact Manager') ?> | Contact Manager</title>
    <link rel="stylesheet" href="<?= $e($assetUrl) ?>/css/style.css">
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a href="<?= $e($baseUrl . '/') ?>" class="brand">
                Contact Manager
                <span class="brand-tag">OOP MVC</span>
            </a>
            <nav class="main-nav" aria-label="Primary Navigation">
                <a href="<?= $e($baseUrl . '/') ?>" class="nav-link">All Contacts</a>
                <a href="<?= $e($baseUrl . '/contacts/create') ?>" class="btn btn-primary btn-sm">+ Add New Contact</a>
            </nav>
        </div>
    </header>

    <main class="container main-content">
        <?php if (!empty($flash) && is_array($flash)): ?>
            <div class="flash flash-<?= $e($flash['type'] ?? 'success') ?>" role="alert">
                <?= $e($flash['message'] ?? '') ?>
            </div>
        <?php endif; ?>

        <?= $content ?>
    </main>

    <footer class="site-footer">
        <div class="container">
            <p>Contact Manager &mdash; INS3064 Homework 11 (PHP OOP &amp; MVC) &copy; <?= date('Y') ?></p>
        </div>
    </footer>
</body>
</html>
