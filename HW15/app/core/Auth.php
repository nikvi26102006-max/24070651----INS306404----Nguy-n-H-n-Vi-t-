<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 15 - AJAX Product Management System | Date: 2026-12-14
 *
 * Hardened static authentication helper with session regeneration, 30-minute inactivity timeout,
 * constant-time hash_equals() remember-me validation, CSRF rotation, HTML & JSON API auth guards.
 */

namespace App\Core;

use App\Models\UserModel;

class Auth
{
    private const REMEMBER_COOKIE_NAME = 'remember_me';
    private const REMEMBER_LIFETIME_SECONDS = 86400 * 30; // 30 days
    public const SESSION_TIMEOUT_SECONDS = 1800;          // 30 minutes inactivity timeout

    /**
     * Authenticate a user into the session, rotate session & CSRF tokens, and optionally issue remember_me cookie.
     *
     * @param array<string, mixed> $user
     */
    public static function login(array $user, bool $remember = false): void
    {
        session_regenerate_id(true);
        Csrf::generateToken();

        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['username'] = (string) $user['username'];
        $_SESSION['last_activity'] = time();

        if ($remember) {
            self::rememberMe((int) $user['id']);
        }
    }

    /**
     * Generate a cryptographically secure random token, store its SHA-256 hash in DB,
     * and issue an HttpOnly SameSite=Lax cookie.
     */
    public static function rememberMe(int $userId): void
    {
        $token = bin2hex(random_bytes(32));
        $hashedToken = hash('sha256', $token);

        $userModel = new UserModel();
        $userModel->updateRememberToken($userId, $hashedToken);

        setcookie(
            self::REMEMBER_COOKIE_NAME,
            $token,
            self::rememberCookieOptions(time() + self::REMEMBER_LIFETIME_SECONDS)
        );
        $_COOKIE[self::REMEMBER_COOKIE_NAME] = $token;
    }

    /**
     * Restore a session from a valid remember_me cookie using constant-time hash_equals() verification.
     */
    public static function validateRememberMe(): bool
    {
        if (!empty($_SESSION['user_id'])) {
            return true;
        }

        if (empty($_COOKIE[self::REMEMBER_COOKIE_NAME]) || !is_string($_COOKIE[self::REMEMBER_COOKIE_NAME])) {
            return false;
        }

        $cookieToken = $_COOKIE[self::REMEMBER_COOKIE_NAME];
        $hashedToken = hash('sha256', $cookieToken);

        $userModel = new UserModel();
        $user = $userModel->findByRememberToken($hashedToken);

        if (
            $user === null
            || empty($user['remember_token'])
            || !hash_equals((string) $user['remember_token'], $hashedToken)
        ) {
            self::expireRememberCookie();
            return false;
        }

        session_regenerate_id(true);
        Csrf::generateToken();

        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['username'] = (string) $user['username'];
        $_SESSION['last_activity'] = time();

        return true;
    }

    /**
     * Check whether the current visitor is authenticated, enforcing a 30-minute inactivity timeout.
     */
    public static function check(): bool
    {
        if (!empty($_SESSION['user_id'])) {
            $now = time();
            if (
                isset($_SESSION['last_activity'])
                && ($now - (int) $_SESSION['last_activity']) > self::SESSION_TIMEOUT_SECONDS
            ) {
                self::expireInactiveSession();
                return false;
            }

            $_SESSION['last_activity'] = $now;
            return true;
        }

        return self::validateRememberMe();
    }

    /**
     * Return the currently authenticated user record from the database, or null if guest.
     *
     * @return array<string, mixed>|null
     */
    public static function user(): ?array
    {
        if (!self::check()) {
            return null;
        }

        $userModel = new UserModel();
        return $userModel->findById((int) $_SESSION['user_id']);
    }

    /**
     * Log out the current user: clear DB remember token, delete cookies, clear and destroy session.
     */
    public static function logout(): void
    {
        $userId = null;
        if (!empty($_SESSION['user_id'])) {
            $userId = (int) $_SESSION['user_id'];
        } elseif (!empty($_COOKIE[self::REMEMBER_COOKIE_NAME]) && is_string($_COOKIE[self::REMEMBER_COOKIE_NAME])) {
            $userModel = new UserModel();
            $hashed = hash('sha256', $_COOKIE[self::REMEMBER_COOKIE_NAME]);
            $matchedUser = $userModel->findByRememberToken($hashed);
            if ($matchedUser !== null && hash_equals((string) ($matchedUser['remember_token'] ?? ''), $hashed)) {
                $userId = (int) $matchedUser['id'];
            }
        }

        if ($userId !== null) {
            $userModel = new UserModel();
            $userModel->clearRememberToken($userId);
        }

        self::expireRememberCookie();

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 42000,
                'path'     => $params['path'] ?? '/',
                'domain'   => $params['domain'] ?? '',
                'secure'   => (bool) ($params['secure'] ?? false),
                'httponly' => (bool) ($params['httponly'] ?? true),
                'samesite' => $params['samesite'] ?: 'Lax',
            ]);
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    /**
     * Store a one-time flash message in $_SESSION['flash'].
     */
    public static function setFlash(string $type, string $message): void
    {
        $allowed = ['success', 'error', 'warning'];
        if (!in_array($type, $allowed, true)) {
            $type = 'success';
        }

        $_SESSION['flash'] = [
            'type'    => $type,
            'message' => $message,
        ];
    }

    /**
     * Route guard: require an authenticated user, returning 401 JSON for API/AJAX requests
     * or redirecting to /login with a flash message for regular HTML requests.
     */
    public static function requireAuth(string $baseUrl): void
    {
        if (!self::check()) {
            if (Security::isApiOrAjaxRequest()) {
                self::sendUnauthorizedJson();
            }

            if (empty($_SESSION['flash'])) {
                self::setFlash('error', 'Please log in to access this page.');
            }
            header('Location: ' . rtrim($baseUrl, '/') . '/login');
            exit;
        }
    }

    /**
     * API route guard: require an authenticated user, returning HTTP 401 JSON if unauthenticated.
     */
    public static function requireApiAuth(): void
    {
        if (!self::check()) {
            self::sendUnauthorizedJson();
        }
    }

    /**
     * Send a consistent HTTP 401 JSON response and terminate execution.
     */
    private static function sendUnauthorizedJson(): never
    {
        http_response_code(401);
        Security::sendHeaders();
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => 'Unauthorized. Please log in.',
        ]);
        exit;
    }

    /**
     * Route guard: redirect authenticated users away from guest-only pages (/login, /register).
     */
    public static function requireGuest(string $baseUrl): void
    {
        if (self::check()) {
            header('Location: ' . rtrim($baseUrl, '/') . '/products');
            exit;
        }
    }

    /**
     * Expire an idle authenticated session cleanly and queue a timeout flash notice.
     */
    private static function expireInactiveSession(): void
    {
        $userId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
        if ($userId !== null) {
            $userModel = new UserModel();
            $userModel->clearRememberToken($userId);
        }

        self::expireRememberCookie();

        unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['last_activity']);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        Csrf::generateToken();
        self::setFlash('warning', 'Your session has expired due to inactivity. Please log in again.');
    }

    /**
     * Build consistent secure cookie options for remember_me.
     *
     * @return array<string, mixed>
     */
    private static function rememberCookieOptions(int $expires): array
    {
        return [
            'expires'  => $expires,
            'path'     => '/',
            'domain'   => '',
            'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
            'httponly' => true,
            'samesite' => 'Lax',
        ];
    }

    /**
     * Expire and remove the remember_me cookie from the client browser.
     */
    private static function expireRememberCookie(): void
    {
        setcookie(self::REMEMBER_COOKIE_NAME, '', self::rememberCookieOptions(time() - 3600));
        unset($_COOKIE[self::REMEMBER_COOKIE_NAME]);
    }
}
