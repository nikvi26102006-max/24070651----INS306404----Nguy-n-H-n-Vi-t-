<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 10 - Contact Manager | Date: 2026-12-06
 *
 * Database configuration, PDO connection, and reusable application helpers.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('DB_HOST', 'localhost');
define('DB_NAME', 'contact_manager');
define('DB_USER', 'root');
define('DB_PASS', '');

define('CONTACT_GROUPS', ['Family', 'Friends', 'Work', 'Other', 'General']);

try {
    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_NAME);
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    exit('Database connection failed. Please ensure MySQL is running and setup.sql has been imported.');
}

/**
 * Safely escape output for HTML rendering.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Store a one-time flash message in the session.
 *
 * @param string $type    One of: success, error, warning
 * @param string $message Message text to display
 */
function set_flash(string $type, string $message): void
{
    $allowedTypes = ['success', 'error', 'warning'];
    if (!in_array($type, $allowedTypes, true)) {
        $type = 'success';
    }

    $_SESSION['flash_message'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Retrieve and clear the current flash message, if any.
 */
function get_flash(): ?array
{
    if (!isset($_SESSION['flash_message']) || !is_array($_SESSION['flash_message'])) {
        return null;
    }

    $flash = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);

    return $flash;
}

/**
 * Render the flash message banner if one is queued in the session.
 */
function render_flash(): void
{
    $flash = get_flash();
    if ($flash === null) {
        return;
    }

    $type = $flash['type'] ?? 'success';
    $allowedTypes = ['success', 'error', 'warning'];
    if (!in_array($type, $allowedTypes, true)) {
        $type = 'success';
    }

    echo '<div class="flash flash-' . e($type) . '" role="alert">';
    echo e($flash['message'] ?? '');
    echo '</div>';
}

/**
 * Render the shared HTML page header and navigation bar.
 */
function render_header(string $pageTitle = 'Contact Manager'): void
{
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | Contact Manager</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a href="index.php" class="brand">Contact Manager</a>
            <nav class="main-nav" aria-label="Primary Navigation">
                <a href="index.php" class="nav-link">All Contacts</a>
                <a href="add.php" class="btn btn-primary btn-sm">+ Add New Contact</a>
            </nav>
        </div>
    </header>
    <main class="container main-content">
    <?php
    render_flash();
}

/**
 * Render the shared HTML page footer.
 */
function render_footer(): void
{
    ?>
    </main>
    <footer class="site-footer">
        <div class="container">
            <p>Contact Manager &mdash; INS3064 Homework 10 &copy; <?= date('Y') ?></p>
        </div>
    </footer>
</body>
</html>
    <?php
}
