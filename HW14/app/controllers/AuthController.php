<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 14 - Security Audit & Hardening | Date: 2026-12-14
 *
 * AuthController handles CSRF-protected registration, rate-limited login, and POST-only logout.
 */

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\RateLimiter;
use App\Core\Security;
use App\Models\UserModel;
use PDOException;

class AuthController
{
    private ?UserModel $userModel = null;
    private ?RateLimiter $rateLimiter = null;
    private string $baseUrl;
    private string $assetUrl;

    public function __construct(string $baseUrl = '', string $assetUrl = '')
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->assetUrl = rtrim($assetUrl !== '' ? $assetUrl : $baseUrl, '/');
    }

    /**
     * Display the registration form (guests only).
     */
    public function showRegister(): void
    {
        Auth::requireGuest($this->baseUrl);

        $this->view('auth/register', [
            'pageTitle' => 'Register',
            'activeNav' => 'register',
            'errors'    => [],
            'formData'  => [
                'username' => '',
                'email'    => '',
            ],
        ]);
    }

    /**
     * Validate CSRF & inputs, hash password with password_hash(), and create a new account (PRG).
     */
    public function register(): void
    {
        Csrf::verifyOrAbort($this->baseUrl, $this->assetUrl);
        Auth::requireGuest($this->baseUrl);

        $username = trim((string) ($_POST['username'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        $errors = [];

        if ($username === '') {
            $errors['username'] = 'Username is required.';
        } elseif (strlen($username) < 3 || strlen($username) > 50) {
            $errors['username'] = 'Username must be between 3 and 50 characters.';
        } elseif (!preg_match('/^[A-Za-z0-9_-]+$/', $username)) {
            $errors['username'] = 'Username may only contain letters, numbers, underscores, and hyphens.';
        } elseif ($this->users()->usernameExists($username)) {
            $errors['username'] = 'This username is already taken.';
        }

        if ($email === '') {
            $errors['email'] = 'Email address is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please enter a valid email address.';
        } elseif (strlen($email) > 100) {
            $errors['email'] = 'Email address must be 100 characters or fewer.';
        } elseif ($this->users()->emailExists($email)) {
            $errors['email'] = 'An account with this email address already exists.';
        }

        if ($password === '') {
            $errors['password'] = 'Password is required.';
        } elseif (strlen($password) < 8) {
            $errors['password'] = 'Password must be at least 8 characters long.';
        }

        if ($confirmPassword === '') {
            $errors['confirm_password'] = 'Please confirm your password.';
        } elseif ($confirmPassword !== $password) {
            $errors['confirm_password'] = 'Password confirmation does not match.';
        }

        if (empty($errors)) {
            try {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $this->users()->create($username, $email, $hashedPassword);

                Auth::setFlash('success', 'Registration successful! Please log in.');
                $this->redirect('/login');
            } catch (PDOException $e) {
                error_log('[AuthController::register] ' . $e->getMessage());
                if ($e->getCode() === '23000') {
                    $errors['general'] = 'Username or email address is already registered.';
                } else {
                    $errors['general'] = 'Registration failed. Please try again.';
                }
            }
        }

        $this->view('auth/register', [
            'pageTitle' => 'Register',
            'activeNav' => 'register',
            'errors'    => $errors,
            'formData'  => [
                'username' => $username,
                'email'    => $email,
            ],
        ]);
    }

    /**
     * Display the login form (guests only).
     */
    public function showLogin(): void
    {
        Auth::requireGuest($this->baseUrl);

        $this->view('auth/login', [
            'pageTitle' => 'Login',
            'activeNav' => 'login',
            'errors'    => [],
            'formData'  => [
                'identifier'  => '',
                'remember_me' => false,
            ],
        ]);
    }

    /**
     * Verify CSRF, enforce per-IP rate limiting, authenticate credentials, and start hardened session.
     */
    public function login(): void
    {
        Csrf::verifyOrAbort($this->baseUrl, $this->assetUrl);
        Auth::requireGuest($this->baseUrl);

        $identifier = trim((string) ($_POST['identifier'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $remember = !empty($_POST['remember_me']);

        $clientIp = RateLimiter::getClientIp();
        $limiter = $this->rateLimiter();

        // Check lockout BEFORE attempting credential verification
        if ($limiter->isLockedOut($clientIp)) {
            $remainingMinutes = $limiter->getRemainingLockoutMinutes($clientIp);
            http_response_code(429);

            $this->view('auth/login', [
                'pageTitle' => 'Login',
                'activeNav' => 'login',
                'errors'    => [
                    'general' => "Too many login attempts. Please try again in {$remainingMinutes} minutes.",
                ],
                'formData'  => [
                    'identifier'  => $identifier,
                    'remember_me' => $remember,
                ],
            ]);
            return;
        }

        $errors = [];

        if ($identifier === '') {
            $errors['identifier'] = 'Please enter your username or email address.';
        }
        if ($password === '') {
            $errors['password'] = 'Please enter your password.';
        }

        if (empty($errors)) {
            $user = $this->users()->findByUsernameOrEmail($identifier);

            if ($user !== null && password_verify($password, (string) $user['password'])) {
                $limiter->clear($clientIp);
                Auth::login($user, $remember);
                Auth::setFlash('success', 'Welcome back, ' . (string) $user['username'] . '!');
                $this->redirect('/products');
            }

            $rateStatus = $limiter->recordFailedAttempt($clientIp);
            if ($rateStatus['locked']) {
                http_response_code(429);
                $minutes = $rateStatus['remaining_minutes'];
                $errors['general'] = "Too many login attempts. Please try again in {$minutes} minutes.";
            } else {
                $errors['general'] = 'Invalid username/email or password.';
            }
        }

        $this->view('auth/login', [
            'pageTitle' => 'Login',
            'activeNav' => 'login',
            'errors'    => $errors,
            'formData'  => [
                'identifier'  => $identifier,
                'remember_me' => $remember,
            ],
        ]);
    }

    /**
     * CSRF-verified POST logout: destroy session and token, then redirect to /login with flash.
     */
    public function logout(): void
    {
        Csrf::verifyOrAbort($this->baseUrl, $this->assetUrl);
        Auth::logout();

        if (session_status() === PHP_SESSION_NONE) {
            unset($_COOKIE[session_name()]);
            $newSessionId = session_create_id();
            if ($newSessionId !== false) {
                session_id($newSessionId);
            }
            session_start();
        }
        Csrf::generateToken();
        Auth::setFlash('success', 'You have been logged out successfully.');
        $this->redirect('/login');
    }

    protected function users(): UserModel
    {
        if ($this->userModel === null) {
            $this->userModel = new UserModel();
        }

        return $this->userModel;
    }

    protected function rateLimiter(): RateLimiter
    {
        if ($this->rateLimiter === null) {
            $this->rateLimiter = new RateLimiter();
        }

        return $this->rateLimiter;
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function view(string $viewName, array $data = []): void
    {
        $viewFile = dirname(__DIR__) . '/views/' . $viewName . '.php';
        if (!is_file($viewFile)) {
            throw new \RuntimeException('View template not found: ' . $viewName);
        }

        $baseUrl = $this->baseUrl;
        $assetUrl = $this->assetUrl;
        $e = static fn(mixed $value): string => Security::escape($value);

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();

        $pageTitle = (string) ($data['pageTitle'] ?? 'Authentication');
        $activeNav = (string) ($data['activeNav'] ?? '');

        require dirname(__DIR__) . '/views/layout.php';
    }

    protected function redirect(string $path): never
    {
        $normalized = '/' . ltrim($path, '/');
        header('Location: ' . $this->baseUrl . $normalized);
        exit;
    }
}
