<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 14 - Security Audit & Hardening | Date: 2026-12-14
 *
 * UserController manages auth-protected & CSRF-protected profile viewing, email updates, and password changes.
 */

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Security;
use App\Models\UserModel;
use PDOException;

class UserController
{
    private ?UserModel $userModel = null;
    private string $baseUrl;
    private string $assetUrl;

    public function __construct(string $baseUrl = '', string $assetUrl = '')
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->assetUrl = rtrim($assetUrl !== '' ? $assetUrl : $baseUrl, '/');
    }

    /**
     * Display the logged-in user's profile details and email update form.
     */
    public function profile(): void
    {
        Auth::requireAuth($this->baseUrl);

        $user = $this->requireAuthenticatedUserRecord();

        $this->view('user/profile', [
            'pageTitle' => 'My Profile',
            'activeNav' => 'profile',
            'user'      => $user,
            'email'     => (string) $user['email'],
            'errors'    => [],
        ]);
    }

    /**
     * Validate CSRF & email, then update the logged-in user's email address (PRG).
     */
    public function updateEmail(): void
    {
        Csrf::verifyOrAbort($this->baseUrl, $this->assetUrl);
        Auth::requireAuth($this->baseUrl);

        $user = $this->requireAuthenticatedUserRecord();
        $userId = (int) $user['id'];
        $email = trim((string) ($_POST['email'] ?? ''));

        $errors = [];

        if ($email === '') {
            $errors['email'] = 'Email address is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please enter a valid email address.';
        } elseif (strlen($email) > 100) {
            $errors['email'] = 'Email address must be 100 characters or fewer.';
        } elseif ($this->users()->emailExists($email, $userId)) {
            $errors['email'] = 'Another account already uses this email address.';
        }

        if (empty($errors)) {
            try {
                $this->users()->updateEmail($userId, $email);
                Auth::setFlash('success', 'Your email address has been updated successfully.');
                $this->redirect('/profile');
            } catch (PDOException $e) {
                error_log('[UserController::updateEmail] ' . $e->getMessage());
                $errors['email'] = 'Unable to update email address. Please try again.';
            }
        }

        $this->view('user/profile', [
            'pageTitle' => 'My Profile',
            'activeNav' => 'profile',
            'user'      => $user,
            'email'     => $email,
            'errors'    => $errors,
        ]);
    }

    /**
     * Display the Change Password form for the logged-in user.
     */
    public function showChangePassword(): void
    {
        Auth::requireAuth($this->baseUrl);

        $user = $this->requireAuthenticatedUserRecord();

        $this->view('user/change-password', [
            'pageTitle' => 'Change Password',
            'activeNav' => 'profile',
            'user'      => $user,
            'errors'    => [],
        ]);
    }

    /**
     * Verify CSRF & current password, hash new password, regenerate session, and redirect (PRG).
     */
    public function changePassword(): void
    {
        Csrf::verifyOrAbort($this->baseUrl, $this->assetUrl);
        Auth::requireAuth($this->baseUrl);

        $user = $this->requireAuthenticatedUserRecord();
        $userId = (int) $user['id'];

        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        $errors = [];

        if ($currentPassword === '') {
            $errors['current_password'] = 'Current password is required.';
        } elseif (!password_verify($currentPassword, (string) $user['password'])) {
            $errors['current_password'] = 'Current password is incorrect.';
        }

        if ($newPassword === '') {
            $errors['new_password'] = 'New password is required.';
        } elseif (strlen($newPassword) < 8) {
            $errors['new_password'] = 'New password must be at least 8 characters long.';
        }

        if ($confirmPassword === '') {
            $errors['confirm_password'] = 'Please confirm your new password.';
        } elseif ($confirmPassword !== $newPassword) {
            $errors['confirm_password'] = 'New password confirmation does not match.';
        }

        if (empty($errors)) {
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $this->users()->updatePassword($userId, $hashedPassword);
            session_regenerate_id(true);
            Csrf::generateToken();

            Auth::setFlash('success', 'Your password has been changed successfully.');
            $this->redirect('/profile');
        }

        $this->view('user/change-password', [
            'pageTitle' => 'Change Password',
            'activeNav' => 'profile',
            'user'      => $user,
            'errors'    => $errors,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function requireAuthenticatedUserRecord(): array
    {
        $user = Auth::user();
        if ($user === null) {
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
            Auth::setFlash('error', 'Your session has expired. Please log in again.');
            $this->redirect('/login');
        }

        return $user;
    }

    protected function users(): UserModel
    {
        if ($this->userModel === null) {
            $this->userModel = new UserModel();
        }

        return $this->userModel;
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

        $pageTitle = (string) ($data['pageTitle'] ?? 'My Profile');
        $activeNav = (string) ($data['activeNav'] ?? 'profile');

        require dirname(__DIR__) . '/views/layout.php';
    }

    protected function redirect(string $path): never
    {
        $normalized = '/' . ltrim($path, '/');
        header('Location: ' . $this->baseUrl . $normalized);
        exit;
    }
}
