<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 13 - Authentication System | Date: 2026-12-13
 *
 * Static authentication helper managing PHP sessions, session regeneration,
 * SHA-256 hashed remember-me cookies, flash messages, and route guards.
 */

namespace App\Core;

use App\Models\UserModel;

class Auth
{
    private const REMEMBER_COOKIE_NAME = 'remember_me';
    private const REMEMBER_LIFETIME_SECONDS = 86400 * 30; // 30 days

    /**
     * Authenticate a user into the session and optionally issue a remember-me cookie.
     *
     * @param array<string, mixed> $user
     */
    public static function login(array $user, bool $remember = false): void
    {
        session_regenerate_id(true);

        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['username'] = (string) $user['username'];

        if ($remember) {
            self::rememberMe((int) $user['id']);
        }
    }

    /**
     * Generate a secure random token, persist its SHA-256 hash in DB, and set an HttpOnly cookie.
     */
    public static function rememberMe(int $userId): void
    {
        $token = bin2hex(random_bytes(32));
        $hashedToken = hash('sha256', $token);

        $userModel = new UserModel();
        $userModel->updateRememberToken($userId, $hashedToken);

        setcookie(self::REMEMBER_COOKIE_NAME, $token, self::rememberCookieOptions(time() + self::REMEMBER_LIFETIME_SECONDS));
        $_COOKIE[self::REMEMBER_COOKIE_NAME] = $token;
    }

    /**
     * Restore a session from a valid remember_me cookie when no active session exists.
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

        if ($user === null) {
            self::expireRememberCookie();
            return false;
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['username'] = (string) $user['username'];

        return true;
    }

    /**
     * Determine whether the current visitor is authenticated (via session or valid remember_me cookie).
     */
    public static function check(): bool
    {
        if (!empty($_SESSION['user_id'])) {
            return true;
        }

        return self::validateRememberMe();
    }

    /**
     * Fetch the currently authenticated user record from the database, or null if guest.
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
            $matchedUser = $userModel->findByRememberToken(hash('sha256', $_COOKIE[self::REMEMBER_COOKIE_NAME]));
            if ($matchedUser !== null) {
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
     * Route guard: require an authenticated user, otherwise redirect to /login with a flash message.
     */
    public static function requireAuth(string $baseUrl): void
    {
        if (!self::check()) {
            self::setFlash('error', 'Please log in to access this page.');
            header('Location: ' . rtrim($baseUrl, '/') . '/login');
            exit;
        }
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
