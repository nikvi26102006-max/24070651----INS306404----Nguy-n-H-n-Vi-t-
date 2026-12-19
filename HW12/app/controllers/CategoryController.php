<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 12 - Product Management System | Date: 2026-12-13
 *
 * CategoryController manages CRUD actions for product categories using PRG and session flash messages.
 */

namespace App\Controllers;

use App\Models\CategoryModel;

class CategoryController
{
    private ?CategoryModel $categoryModel = null;
    private string $baseUrl;
    private string $assetUrl;

    public function __construct(string $baseUrl = '', string $assetUrl = '')
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->assetUrl = rtrim($assetUrl !== '' ? $assetUrl : $baseUrl, '/');
    }

    /**
     * List all categories along with the number of products in each category.
     */
    public function index(): void
    {
        $categories = $this->model()->getAllWithProductCount();

        $this->view('categories/index', [
            'pageTitle'  => 'Categories',
            'activeNav'  => 'categories',
            'categories' => $categories,
        ]);
    }

    /**
     * Show the form to create a new category.
     */
    public function create(): void
    {
        $this->view('categories/create', [
            'pageTitle' => 'Add Category',
            'activeNav' => 'categories',
            'errors'    => [],
            'formData'  => [
                'name'        => '',
                'description' => '',
            ],
        ]);
    }

    /**
     * Validate and store a new category (POST-Redirect-GET).
     */
    public function store(): void
    {
        $formData = [
            'name'        => trim((string) ($_POST['name'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
        ];

        $errors = $this->validateInput($formData);

        if (empty($errors)) {
            $this->model()->create($formData);
            $this->setFlash('success', 'Category "' . $formData['name'] . '" was created successfully.');
            $this->redirect('/categories');
        }

        $this->view('categories/create', [
            'pageTitle' => 'Add Category',
            'activeNav' => 'categories',
            'errors'    => $errors,
            'formData'  => $formData,
        ]);
    }

    /**
     * Show the edit form pre-filled with an existing category.
     */
    public function edit(): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        $category = ($id !== false && $id !== null && $id > 0)
            ? $this->model()->findById($id)
            : null;

        if ($category === null) {
            $this->notFound('The category you are looking for does not exist.', 'Category Not Found');
            return;
        }

        $this->view('categories/edit', [
            'pageTitle'    => 'Edit Category',
            'activeNav'    => 'categories',
            'categoryId'   => (int) $category['id'],
            'originalName' => (string) $category['name'],
            'errors'       => [],
            'formData'     => [
                'name'        => (string) ($category['name'] ?? ''),
                'description' => (string) ($category['description'] ?? ''),
            ],
        ]);
    }

    /**
     * Validate and update an existing category (POST-Redirect-GET).
     */
    public function update(): void
    {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id === false || $id === null || $id <= 0) {
            $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        }

        $category = ($id !== false && $id !== null && $id > 0)
            ? $this->model()->findById($id)
            : null;

        if ($category === null) {
            $this->notFound('The category you are trying to update does not exist.', 'Category Not Found');
            return;
        }

        $categoryId = (int) $category['id'];
        $formData = [
            'name'        => trim((string) ($_POST['name'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
        ];

        $errors = $this->validateInput($formData, $categoryId);

        if (empty($errors)) {
            $this->model()->update($categoryId, $formData);
            $this->setFlash('success', 'Category "' . $formData['name'] . '" was updated successfully.');
            $this->redirect('/categories');
        }

        $this->view('categories/edit', [
            'pageTitle'    => 'Edit Category',
            'activeNav'    => 'categories',
            'categoryId'   => $categoryId,
            'originalName' => (string) $category['name'],
            'errors'       => $errors,
            'formData'     => $formData,
        ]);
    }

    /**
     * Delete a category via POST. Related products become "Uncategorized" via ON DELETE SET NULL.
     */
    public function delete(): void
    {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id === false || $id === null || $id <= 0) {
            $this->setFlash('error', 'Invalid category ID specified.');
            $this->redirect('/categories');
        }

        $existing = $this->model()->findById($id);
        if ($existing === null) {
            $this->setFlash('warning', 'Category not found or already deleted.');
            $this->redirect('/categories');
        }

        $this->model()->delete($id);
        $this->setFlash(
            'success',
            'Category "' . $existing['name'] . '" was deleted. Any linked products are now marked as Uncategorized.'
        );
        $this->redirect('/categories');
    }

    /**
     * Render a styled 404 Not Found error page inside the shared layout.
     */
    public function notFound(string $message = 'The page you requested could not be found.', string $title = '404 - Page Not Found'): void
    {
        http_response_code(404);

        $baseUrl = $this->baseUrl;
        $assetUrl = $this->assetUrl;
        $pageTitle = $title;
        $activeNav = 'categories';
        $flash = $this->getFlash();
        $e = static fn(?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

        $content = '<div class="card card-clean p-5 text-center mx-auto" style="max-width: 600px;">'
            . '<div class="error-code mb-2">404</div>'
            . '<h1 class="h3 mb-2">' . $e($title) . '</h1>'
            . '<p class="text-muted mb-4">' . $e($message) . '</p>'
            . '<div><a href="' . $e($baseUrl . '/categories') . '" class="btn btn-primary">&larr; Back to Categories</a></div>'
            . '</div>';

        require dirname(__DIR__) . '/views/layout.php';
    }

    protected function model(): CategoryModel
    {
        if ($this->categoryModel === null) {
            $this->categoryModel = new CategoryModel();
        }

        return $this->categoryModel;
    }

    /**
     * Render a view template inside the shared Bootstrap 5 layout.
     *
     * @param string               $viewName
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
        $e = static fn(?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();

        $pageTitle = (string) ($data['pageTitle'] ?? 'Categories');
        $activeNav = (string) ($data['activeNav'] ?? 'categories');
        $flash = $this->getFlash();

        require dirname(__DIR__) . '/views/layout.php';
    }

    protected function setFlash(string $type, string $message): void
    {
        $allowed = ['success', 'error', 'warning'];
        if (!in_array($type, $allowed, true)) {
            $type = 'success';
        }

        $_SESSION['flash_message'] = [
            'type'    => $type,
            'message' => $message,
        ];
    }

    /**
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

    protected function redirect(string $path): never
    {
        $normalized = '/' . ltrim($path, '/');
        header('Location: ' . $this->baseUrl . $normalized);
        exit;
    }

    /**
     * Validate category form input.
     *
     * @param array<string, string> $data
     * @param int|null              $excludeId
     * @return array<string, string>
     */
    private function validateInput(array $data, ?int $excludeId = null): array
    {
        $errors = [];

        if ($data['name'] === '') {
            $errors['name'] = 'Category name is required.';
        } elseif (strlen($data['name']) > 100) {
            $errors['name'] = 'Category name must be 100 characters or fewer.';
        } elseif ($this->model()->nameExists($data['name'], $excludeId)) {
            $errors['name'] = 'A category with this name already exists.';
        }

        return $errors;
    }
}
