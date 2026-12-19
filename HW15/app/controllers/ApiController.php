<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 15 - AJAX Product Management System | Date: 2026-12-14
 *
 * JSON REST API controller powering jQuery AJAX product search, filtering, creation (with 5-layer image upload),
 * deletion, and category retrieval.
 */

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Security;
use App\Models\CategoryModel;
use App\Models\ProductModel;

class ApiController
{
    private ?ProductModel $productModel = null;
    private ?CategoryModel $categoryModel = null;
    private string $baseUrl;
    private string $assetUrl;
    private string $uploadDir;

    public function __construct(string $baseUrl = '', string $assetUrl = '')
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->assetUrl = rtrim($assetUrl !== '' ? $assetUrl : $baseUrl, '/');
        $this->uploadDir = dirname(__DIR__, 2) . '/public/uploads';
    }

    /**
     * GET /api/products
     * Supports optional ?search=, ?category_id= (integer or 'uncategorized'), and optional ?page= / ?per_page=.
     */
    public function getProducts(): void
    {
        Auth::requireApiAuth();

        try {
            $search = trim((string) ($_GET['search'] ?? ''));
            $rawCategory = trim((string) ($_GET['category_id'] ?? ''));

            $uncategorizedOnly = ($rawCategory === 'uncategorized');
            $categoryId = null;
            if (!$uncategorizedOnly && $rawCategory !== '') {
                $parsedCat = filter_var($rawCategory, FILTER_VALIDATE_INT);
                if ($parsedCat !== false && $parsedCat > 0) {
                    $categoryId = (int) $parsedCat;
                }
            }

            $total = $this->products()->countFiltered($search, $categoryId, $uncategorizedOnly);

            $perPageParam = filter_input(INPUT_GET, 'per_page', FILTER_VALIDATE_INT);
            $pageParam = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);

            if ($perPageParam !== false && $perPageParam !== null && $perPageParam > 0) {
                $perPage = min(100, (int) $perPageParam);
                $page = ($pageParam !== false && $pageParam !== null && $pageParam > 0) ? (int) $pageParam : 1;
                $offset = ($page - 1) * $perPage;
                $rows = $this->products()->getPaginated($search, $categoryId, $uncategorizedOnly, $perPage, $offset);
            } else {
                $rows = $this->products()->getAllFiltered($search, $categoryId, $uncategorizedOnly);
            }

            $formatted = array_map([$this, 'formatProduct'], $rows);

            $this->jsonSuccess([
                'products' => $formatted,
                'total'    => $total,
            ], 'Products loaded successfully', 200);
        } catch (\Throwable $e) {
            error_log('[ApiController::getProducts] ' . $e->getMessage());
            $this->jsonError('Internal server error. Please try again.', 500);
        }
    }

    /**
     * POST /api/products
     * Creates a new product with server-side validation and 5-layer hardened image upload.
     */
    public function createProduct(): void
    {
        Csrf::verifyOrAbort($this->baseUrl, $this->assetUrl);
        Auth::requireApiAuth();

        try {
            $name = trim((string) ($_POST['name'] ?? ''));
            $description = trim((string) ($_POST['description'] ?? ''));
            $priceRaw = trim((string) ($_POST['price'] ?? ''));
            $categoryIdRaw = trim((string) ($_POST['category_id'] ?? ''));

            $categories = $this->categories()->getAll();
            $errors = [];

            // Validate product name
            if ($name === '') {
                $errors['name'] = 'Product name is required.';
            } elseif (strlen($name) > 200) {
                $errors['name'] = 'Product name must be 200 characters or fewer.';
            }

            // Validate price (required, numeric > 0)
            if ($priceRaw === '') {
                $errors['price'] = 'Price is required.';
            } elseif (!is_numeric($priceRaw) || (float) $priceRaw <= 0 || (float) $priceRaw > 99999999.99) {
                $errors['price'] = 'Price must be a valid number greater than 0.';
            }

            // Validate category_id when provided
            $categoryId = null;
            if ($categoryIdRaw !== '') {
                $parsedCatId = filter_var($categoryIdRaw, FILTER_VALIDATE_INT);
                $validCategoryIds = array_map(static fn(array $cat): int => (int) $cat['id'], $categories);
                if ($parsedCatId === false || !in_array((int) $parsedCatId, $validCategoryIds, true)) {
                    $errors['category_id'] = 'Please select a valid category.';
                } else {
                    $categoryId = (int) $parsedCatId;
                }
            }

            // Validate optional image upload using full HW 14 5-layer validation
            $imageFile = $_FILES['image'] ?? null;
            $imageCheck = ['valid' => true, 'hasFile' => false, 'error' => null, 'extension' => null];
            if (is_array($imageFile)) {
                $validator = new ProductController($this->baseUrl, $this->assetUrl);
                $imageCheck = $validator->validateImageFile($imageFile);
                if (!$imageCheck['valid']) {
                    $errors['image'] = (string) $imageCheck['error'];
                }
            }

            if (!empty($errors)) {
                $this->jsonError('Please fix the validation errors.', 400, $errors);
            }

            // Move validated uploaded image to public/uploads/ with randomized filename
            $savedImage = null;
            if ($imageCheck['hasFile'] && is_array($imageFile)) {
                $savedImage = $this->storeUploadedImage($imageFile, (string) $imageCheck['extension']);
                if ($savedImage === null) {
                    $this->jsonError('Failed to save uploaded image file on the server.', 500, [
                        'image' => 'Failed to save uploaded image file on the server.',
                    ]);
                }
            }

            try {
                $newId = $this->products()->create([
                    'name'        => $name,
                    'description' => $description,
                    'price'       => number_format((float) $priceRaw, 2, '.', ''),
                    'category_id' => $categoryId,
                    'image'       => $savedImage,
                ]);
            } catch (\Throwable $dbEx) {
                if ($savedImage !== null) {
                    $this->deleteImageFile($savedImage);
                }
                throw $dbEx;
            }

            $createdRow = $this->products()->findById($newId);
            $productPayload = $createdRow !== null
                ? $this->formatProduct($createdRow)
                : [
                    'id'            => $newId,
                    'name'          => $name,
                    'description'   => $description !== '' ? $description : null,
                    'price'         => number_format((float) $priceRaw, 2, '.', ''),
                    'category_id'   => $categoryId,
                    'category_name' => null,
                    'image'         => $savedImage,
                    'image_url'     => $savedImage !== null ? $this->assetUrl . '/uploads/' . basename($savedImage) : null,
                    'created_at'    => date('Y-m-d H:i:s'),
                ];

            $this->jsonSuccess([
                'product' => $productPayload,
            ], 'Product created successfully', 201);
        } catch (\Throwable $e) {
            error_log('[ApiController::createProduct] ' . $e->getMessage());
            $this->jsonError('Internal server error. Please try again.', 500);
        }
    }

    /**
     * DELETE /api/products/{id} (or POST /api/products/{id} with _method=DELETE)
     * Verifies product exists, removes uploaded image file if present, and deletes DB record.
     */
    public function deleteProduct(int $id): void
    {
        Csrf::verifyOrAbort($this->baseUrl, $this->assetUrl);
        Auth::requireApiAuth();

        try {
            if ($id <= 0) {
                $this->jsonError('Invalid product ID.', 400);
            }

            $existing = $this->products()->findById($id);
            if ($existing === null) {
                $this->jsonError('Product not found.', 404);
            }

            $this->products()->delete($id);
            if (!empty($existing['image'])) {
                $this->deleteImageFile((string) $existing['image']);
            }

            $this->jsonSuccess([
                'id' => $id,
            ], 'Product deleted successfully', 200);
        } catch (\Throwable $e) {
            error_log('[ApiController::deleteProduct] ' . $e->getMessage());
            $this->jsonError('Internal server error. Please try again.', 500);
        }
    }

    /**
     * GET /api/categories
     * Returns all categories with product counts.
     */
    public function getCategories(): void
    {
        Auth::requireApiAuth();

        try {
            $rows = $this->categories()->getAllWithProductCount();
            $formatted = array_map(static fn(array $cat): array => [
                'id'            => (int) $cat['id'],
                'name'          => (string) $cat['name'],
                'description'   => $cat['description'] !== null ? (string) $cat['description'] : null,
                'product_count' => (int) ($cat['product_count'] ?? 0),
                'created_at'    => (string) $cat['created_at'],
            ], $rows);

            $this->jsonSuccess([
                'categories' => $formatted,
            ], 'Categories loaded', 200);
        } catch (\Throwable $e) {
            error_log('[ApiController::getCategories] ' . $e->getMessage());
            $this->jsonError('Internal server error. Please try again.', 500);
        }
    }

    /**
     * Format a database product row into the consistent JSON API representation.
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function formatProduct(array $row): array
    {
        $image = !empty($row['image']) ? basename((string) $row['image']) : null;

        return [
            'id'            => (int) $row['id'],
            'name'          => (string) $row['name'],
            'description'   => $row['description'] !== null ? (string) $row['description'] : null,
            'price'         => number_format((float) $row['price'], 2, '.', ''),
            'category_id'   => $row['category_id'] !== null ? (int) $row['category_id'] : null,
            'category_name' => $row['category_name'] !== null ? (string) $row['category_name'] : null,
            'image'         => $image,
            'image_url'     => $image !== null ? $this->assetUrl . '/uploads/' . $image : null,
            'created_at'    => (string) $row['created_at'],
        ];
    }

    /**
     * Save a validated uploaded image to public/uploads/ using a randomized cryptographically secure filename.
     *
     * @param array<string, mixed> $file
     */
    private function storeUploadedImage(array $file, string $extension): ?string
    {
        if (!is_dir($this->uploadDir) && !mkdir($this->uploadDir, 0755, true) && !is_dir($this->uploadDir)) {
            return null;
        }

        $safeFilename = bin2hex(random_bytes(16)) . '.' . $extension;
        $destination = $this->uploadDir . '/' . $safeFilename;

        if (!move_uploaded_file((string) $file['tmp_name'], $destination)) {
            return null;
        }

        return $safeFilename;
    }

    /**
     * Safely delete an uploaded image file from public/uploads/.
     */
    private function deleteImageFile(?string $filename): void
    {
        if ($filename === null || trim($filename) === '') {
            return;
        }

        $fullPath = $this->uploadDir . '/' . basename($filename);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    /**
     * Emit a consistent JSON success response and terminate.
     *
     * @param array<string, mixed> $data
     */
    private function jsonSuccess(array $data, string $message, int $statusCode = 200): never
    {
        http_response_code($statusCode);
        Security::sendHeaders();
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => true,
            'data'    => $data,
            'message' => $message,
        ], JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * Emit a consistent JSON error response and terminate.
     *
     * @param array<string, string>|null $errors
     */
    private function jsonError(string $message, int $statusCode = 400, ?array $errors = null): never
    {
        http_response_code($statusCode);
        Security::sendHeaders();
        header('Content-Type: application/json; charset=utf-8');

        $payload = [
            'success' => false,
            'message' => $message,
        ];
        if ($errors !== null && !empty($errors)) {
            $payload['errors'] = $errors;
        }

        echo json_encode($payload, JSON_UNESCAPED_SLASHES);
        exit;
    }

    protected function products(): ProductModel
    {
        if ($this->productModel === null) {
            $this->productModel = new ProductModel();
        }

        return $this->productModel;
    }

    protected function categories(): CategoryModel
    {
        if ($this->categoryModel === null) {
            $this->categoryModel = new CategoryModel();
        }

        return $this->categoryModel;
    }
}
