<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 11 - OOP & MVC Contact Manager | Date: 2026-12-12
 *
 * ContactController coordinates HTTP requests, server-side validation, flash messages,
 * ContactModel operations, and view rendering.
 */

namespace App\Controllers;

use App\Models\ContactModel;
use PDOException;

class ContactController
{
    private ?ContactModel $contactModel = null;
    private string $baseUrl;
    private string $assetUrl;

    public function __construct(string $baseUrl = '', string $assetUrl = '')
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->assetUrl = rtrim($assetUrl !== '' ? $assetUrl : $baseUrl, '/');
    }

    /**
     * Display the contact directory with search and safe column sorting.
     */
    public function index(): void
    {
        $search = trim((string) ($_GET['search'] ?? ''));

        $allowedSorts = ContactModel::getAllowedSortColumns();
        $sortParam = (string) ($_GET['sort'] ?? 'name');
        $sort = in_array($sortParam, $allowedSorts, true) ? $sortParam : 'name';

        $dirParam = strtoupper((string) ($_GET['dir'] ?? 'ASC'));
        $dir = $dirParam === 'DESC' ? 'DESC' : 'ASC';

        $model = $this->model();
        $totalContacts = $model->countAll();
        $contacts = $model->getAll($search, $sort, $dir);

        $this->view('contacts/index', [
            'pageTitle'     => 'All Contacts',
            'contacts'      => $contacts,
            'totalContacts' => $totalContacts,
            'matchingCount' => count($contacts),
            'search'        => $search,
            'sort'          => $sort,
            'dir'           => $dir,
        ]);
    }

    /**
     * Show the form to create a new contact.
     */
    public function create(): void
    {
        $this->view('contacts/create', [
            'pageTitle' => 'Add New Contact',
            'groups'    => ContactModel::GROUPS,
            'errors'    => [],
            'formData'  => [
                'name'       => '',
                'email'      => '',
                'phone'      => '',
                'group_name' => 'General',
                'notes'      => '',
            ],
        ]);
    }

    /**
     * Validate and store a newly submitted contact (POST).
     */
    public function store(): void
    {
        $formData = $this->extractContactInput($_POST);
        $errors = $this->validateContactInput($formData);

        if (empty($errors)) {
            try {
                $this->model()->create($formData);
                $this->setFlash('success', 'Contact "' . $formData['name'] . '" was added successfully.');
                $this->redirect('/');
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $errors['email'] = 'A contact with this email address already exists.';
                } else {
                    $errors['general'] = 'Unable to save contact. Please try again.';
                }
            }
        }

        $this->view('contacts/create', [
            'pageTitle' => 'Add New Contact',
            'groups'    => ContactModel::GROUPS,
            'errors'    => $errors,
            'formData'  => $formData,
        ]);
    }

    /**
     * Load an existing contact and display the edit form (GET).
     */
    public function edit(): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        $contact = ($id !== false && $id !== null && $id > 0)
            ? $this->model()->findById($id)
            : null;

        if ($contact === null) {
            $this->notFound(
                'The contact you are looking for does not exist or may have been deleted.',
                'Contact Not Found'
            );
            return;
        }

        $this->view('contacts/edit', [
            'pageTitle'    => 'Edit Contact',
            'contactId'    => (int) $contact['id'],
            'originalName' => (string) $contact['name'],
            'groups'       => ContactModel::GROUPS,
            'errors'       => [],
            'formData'     => [
                'name'       => (string) ($contact['name'] ?? ''),
                'email'      => (string) ($contact['email'] ?? ''),
                'phone'      => (string) ($contact['phone'] ?? ''),
                'group_name' => (string) ($contact['group_name'] ?: 'General'),
                'notes'      => (string) ($contact['notes'] ?? ''),
            ],
        ]);
    }

    /**
     * Validate and update an existing contact (POST).
     */
    public function update(): void
    {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id === false || $id === null || $id <= 0) {
            $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        }

        $contact = ($id !== false && $id !== null && $id > 0)
            ? $this->model()->findById($id)
            : null;

        if ($contact === null) {
            $this->notFound(
                'The contact you are trying to update does not exist or may have been deleted.',
                'Contact Not Found'
            );
            return;
        }

        $contactId = (int) $contact['id'];
        $formData = $this->extractContactInput($_POST);
        $errors = $this->validateContactInput($formData, $contactId);

        if (empty($errors)) {
            try {
                $this->model()->update($contactId, $formData);
                $this->setFlash('success', 'Contact "' . $formData['name'] . '" was updated successfully.');
                $this->redirect('/');
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $errors['email'] = 'Another contact already uses this email address.';
                } else {
                    $errors['general'] = 'Unable to update contact. Please try again.';
                }
            }
        }

        $this->view('contacts/edit', [
            'pageTitle'    => 'Edit Contact',
            'contactId'    => $contactId,
            'originalName' => (string) $contact['name'],
            'groups'       => ContactModel::GROUPS,
            'errors'       => $errors,
            'formData'     => $formData,
        ]);
    }

    /**
     * Show delete confirmation page on GET, or permanently delete the contact on POST.
     */
    public function delete(): void
    {
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
            $postId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

            if ($postId === false || $postId === null || $postId <= 0) {
                $this->setFlash('error', 'Invalid contact ID specified.');
                $this->redirect('/');
            }

            $existing = $this->model()->findById($postId);
            if ($existing === null) {
                $this->setFlash('warning', 'Contact not found or already deleted.');
                $this->redirect('/');
            }

            $this->model()->delete($postId);
            $this->setFlash('success', 'Contact "' . $existing['name'] . '" was deleted successfully.');
            $this->redirect('/');
        }

        // GET request: display confirmation card
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        $contact = ($id !== false && $id !== null && $id > 0)
            ? $this->model()->findById($id)
            : null;

        if ($contact === null) {
            $this->notFound(
                'The contact you are trying to delete does not exist or has already been removed.',
                'Contact Not Found'
            );
            return;
        }

        $this->view('contacts/delete', [
            'pageTitle' => 'Delete Contact',
            'contact'   => $contact,
        ]);
    }

    /**
     * Render a clean 404 Not Found error page inside the shared layout.
     */
    public function notFound(string $message = 'The page you requested could not be found.', string $title = '404 - Page Not Found'): void
    {
        $this->renderError(404, $title, $message);
    }

    /**
     * Render a clean 405 Method Not Allowed page inside the shared layout.
     *
     * @param string[] $allowedMethods
     */
    public function methodNotAllowed(array $allowedMethods): void
    {
        header('Allow: ' . implode(', ', $allowedMethods));
        $this->renderError(
            405,
            '405 - Method Not Allowed',
            'This route does not accept the requested HTTP method. Allowed: ' . implode(', ', $allowedMethods) . '.'
        );
    }

    /**
     * Lazily initialize and return the ContactModel instance.
     */
    protected function model(): ContactModel
    {
        if ($this->contactModel === null) {
            $this->contactModel = new ContactModel();
        }

        return $this->contactModel;
    }

    /**
     * Render a view template wrapped inside the shared layout.
     *
     * @param string               $viewName Relative path under app/views/ without .php
     * @param array<string, mixed> $data     Variables exposed to the view
     */
    protected function view(string $viewName, array $data = []): void
    {
        $viewFile = dirname(__DIR__) . '/views/' . $viewName . '.php';
        if (!is_file($viewFile)) {
            throw new \RuntimeException('View template not found: ' . $viewName);
        }

        $baseUrl = $this->baseUrl;
        $assetUrl = $this->assetUrl;
        $e = static fn(?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();

        $pageTitle = (string) ($data['pageTitle'] ?? 'Contact Manager');
        $flash = $this->getFlash();

        require dirname(__DIR__) . '/views/layout.php';
    }

    /**
     * Render a styled HTTP error card inside the shared layout.
     */
    protected function renderError(int $statusCode, string $title, string $message): void
    {
        http_response_code($statusCode);

        $baseUrl = $this->baseUrl;
        $assetUrl = $this->assetUrl;
        $pageTitle = $title;
        $flash = $this->getFlash();
        $e = static fn(?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

        $content = '<section class="card not-found-card">'
            . '<div class="not-found-code">' . $e((string) $statusCode) . '</div>'
            . '<h1>' . $e($title) . '</h1>'
            . '<p>' . $e($message) . '</p>'
            . '<a href="' . $e($baseUrl . '/') . '" class="btn btn-primary">&larr; Back to Contacts</a>'
            . '</section>';

        require dirname(__DIR__) . '/views/layout.php';
    }

    /**
     * Store a one-time flash message in the session.
     */
    protected function setFlash(string $type, string $message): void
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
     * Retrieve and clear the current flash message from the session.
     *
     * @return array{type: string, message: string}|null
     */
    protected function getFlash(): ?array
    {
        if (!isset($_SESSION['flash_message']) || !is_array($_SESSION['flash_message'])) {
            return null;
        }

        $flash = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);

        $type = (string) ($flash['type'] ?? 'success');
        if (!in_array($type, ['success', 'error', 'warning'], true)) {
            $type = 'success';
        }

        return [
            'type'    => $type,
            'message' => (string) ($flash['message'] ?? ''),
        ];
    }

    /**
     * Redirect to an application route relative to the detected base URL.
     */
    protected function redirect(string $path): never
    {
        $normalized = '/' . ltrim($path, '/');
        header('Location: ' . $this->baseUrl . $normalized);
        exit;
    }

    /**
     * Normalize and trim incoming contact form fields.
     *
     * @param array<string, mixed> $source
     * @return array<string, string>
     */
    private function extractContactInput(array $source): array
    {
        return [
            'name'       => trim((string) ($source['name'] ?? '')),
            'email'      => trim((string) ($source['email'] ?? '')),
            'phone'      => trim((string) ($source['phone'] ?? '')),
            'group_name' => trim((string) ($source['group_name'] ?? 'General')),
            'notes'      => trim((string) ($source['notes'] ?? '')),
        ];
    }

    /**
     * Validate contact input fields and check email uniqueness via ContactModel.
     *
     * @param array<string, string> $data
     * @param int|null              $excludeId Contact ID to exclude during update uniqueness check
     * @return array<string, string>
     */
    private function validateContactInput(array $data, ?int $excludeId = null): array
    {
        $errors = [];

        // Validate Name
        if ($data['name'] === '') {
            $errors['name'] = 'Name is required.';
        } elseif (strlen($data['name']) > 100) {
            $errors['name'] = 'Name must be 100 characters or fewer.';
        }

        // Validate Email (required, valid format, unique in DB)
        if ($data['email'] === '') {
            $errors['email'] = 'Email address is required.';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please enter a valid email address.';
        } elseif (strlen($data['email']) > 150) {
            $errors['email'] = 'Email address must be 150 characters or fewer.';
        } elseif ($this->model()->emailExists($data['email'], $excludeId)) {
            $errors['email'] = $excludeId !== null
                ? 'Another contact already uses this email address.'
                : 'A contact with this email address already exists.';
        }

        // Validate Phone (optional, max 20 chars)
        if ($data['phone'] !== '' && strlen($data['phone']) > 20) {
            $errors['phone'] = 'Phone number must be 20 characters or fewer.';
        }

        // Validate Group against whitelist
        if (!in_array($data['group_name'], ContactModel::GROUPS, true)) {
            $errors['group_name'] = 'Please select a valid contact group.';
        }

        return $errors;
    }
}
