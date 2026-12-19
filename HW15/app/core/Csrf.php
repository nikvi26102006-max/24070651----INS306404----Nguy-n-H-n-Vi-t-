<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 15 - AJAX Product Management System | Date: 2026-12-14
 *
 * Per-session Synchronizer Token Pattern CSRF helper supporting both HTML forms
 * ($_POST['csrf_token']) and AJAX requests (X-CSRF-Token header + JSON 403 responses).
 */

namespace App\Core;

class Csrf
{
    private const SESSION_KEY = 'csrf_token';

    /**
     * Generate a cryptographically secure per-session CSRF token and store it in $_SESSION.
     */
    public static function generateToken(): string
    {
        $token = bin2hex(random_bytes(32));
        $_SESSION[self::SESSION_KEY] = $token;

        return $token;
    }

    /**
     * Return the active session CSRF token, generating one if not yet initialized.
     */
    public static function getToken(): string
    {
        if (empty($_SESSION[self::SESSION_KEY]) || !is_string($_SESSION[self::SESSION_KEY])) {
            return self::generateToken();
        }

        return $_SESSION[self::SESSION_KEY];
    }

    /**
     * Return a hidden HTML input element containing the escaped CSRF token.
     */
    public static function inputField(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . Security::escape(self::getToken()) . '">';
    }

    /**
     * Validate a submitted CSRF token against the session token using constant-time hash_equals().
     */
    public static function validate(?string $token): bool
    {
        if ($token === null || $token === '') {
            return false;
        }

        if (empty($_SESSION[self::SESSION_KEY]) || !is_string($_SESSION[self::SESSION_KEY])) {
            return false;
        }

        return hash_equals($_SESSION[self::SESSION_KEY], $token);
    }

    /**
     * Verify CSRF token from $_POST['csrf_token'] or HTTP_X_CSRF_TOKEN on state-changing requests.
     * Returns HTTP 403 JSON for AJAX/API requests or an HTML 403 page for regular form requests.
     */
    public static function verifyOrAbort(string $baseUrl = '', string $assetUrl = ''): void
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if (!in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return;
        }

        $submittedToken = null;
        if (isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) && $_POST['csrf_token'] !== '') {
            $submittedToken = $_POST['csrf_token'];
        } elseif (isset($_SERVER['HTTP_X_CSRF_TOKEN']) && is_string($_SERVER['HTTP_X_CSRF_TOKEN']) && $_SERVER['HTTP_X_CSRF_TOKEN'] !== '') {
            $submittedToken = $_SERVER['HTTP_X_CSRF_TOKEN'];
        }

        if (self::validate($submittedToken)) {
            return;
        }

        http_response_code(403);
        Security::sendHeaders();

        if (Security::isApiOrAjaxRequest()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'message' => 'Invalid or missing CSRF token',
            ]);
            exit;
        }

        $safeBase = rtrim($baseUrl, '/');
        $safeAsset = rtrim($assetUrl !== '' ? $assetUrl : $safeBase, '/');
        $backHref = $safeBase !== '' ? $safeBase . '/' : '/';
        $cssHref = $safeAsset !== '' ? $safeAsset . '/css/style.css' : '/css/style.css';

        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
            . '<title>403 Forbidden | Product Management</title>'
            . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">'
            . '<link rel="stylesheet" href="' . Security::escape($cssHref) . '">'
            . '</head><body class="bg-light d-flex align-items-center justify-content-center min-vh-100 p-3">'
            . '<div class="card card-clean p-5 text-center" style="max-width: 560px;">'
            . '<div class="error-code mb-2 text-danger">403</div>'
            . '<h1 class="h3 fw-bold mb-2">403 Forbidden &mdash; Invalid or missing CSRF token</h1>'
            . '<p class="text-muted mb-4">Your form submission could not be verified. Please refresh the page and try again.</p>'
            . '<div><a href="' . Security::escape($backHref) . '" class="btn btn-primary">&larr; Return to Application</a></div>'
            . '</div></body></html>';
        exit;
    }
}
