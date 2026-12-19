<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 14 - Security Audit & Hardening | Date: 2026-12-14
 *
 * ProductController handles auth-protected & CSRF-protected product listing, CRUD,
 * detail view, and 5-layer hardened image upload validation/storage.
 */

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Security;
use App\Models\CategoryModel;
use App\Models\ProductModel;

class ProductController
{
    public const PER_PAGE = 10;
    public const MAX_IMAGE_SIZE = 2097152; // 2 MB (2 * 1024 * 1024 bytes)

    /** @var array<string, string[]> */
    private const MIME_EXTENSION_MAP = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png'  => ['png'],
        'image/gif'  => ['gif'],
    ];

    /** @var array<string, int> */
    private const MIME_IMAGETYPE_MAP = [
        'image/jpeg' => IMAGETYPE_JPEG,
        'image/png'  => IMAGETYPE_PNG,
        'image/gif'  => IMAGETYPE_GIF,
    ];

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
     * Display paginated products with combined search and category filter.
     */
    public function index(): void
    {
        Auth::requireAuth($this->baseUrl);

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

        $totalProducts = $this->products()->countFiltered($search, $categoryId, $uncategorizedOnly);
        $totalPages = max(1, (int) ceil($totalProducts / self::PER_PAGE));

        $requestedPage = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
        $currentPage = ($requestedPage !== false && $requestedPage !== null && $requestedPage > 0)
            ? (int) $requestedPage
            : 1;
        $currentPage = min($currentPage, $totalPages);

        $offset = ($currentPage - 1) * self::PER_PAGE;
        $products = $this->products()->getPaginated(
            $search,
            $categoryId,
            $uncategorizedOnly,
            self::PER_PAGE,
            $offset
        );
        $categories = $this->categories()->getAll();

        $selectedCategoryParam = $uncategorizedOnly
            ? 'uncategorized'
            : ($categoryId !== null ? (string) $categoryId : '');

        $this->view('products/index', [
            'pageTitle'             => 'Products',
            'activeNav'             => 'products',
            'products'              => $products,
            'categories'            => $categories,
            'search'                => $search,
            'selectedCategoryParam' => $selectedCategoryParam,
            'totalProducts'         => $totalProducts,
            'currentPage'           => $currentPage,
            'totalPages'            => $totalPages,
            'perPage'               => self::PER_PAGE,
        ]);
    }

    /**
     * Display full details for a single product.
     */
    public function show(): void
    {
        Auth::requireAuth($this->baseUrl);

        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        $product = ($id !== false && $id !== null && $id > 0)
            ? $this->products()->findById($id)
            : null;

        if ($product === null) {
            $this->notFound('The product you are looking for does not exist.', 'Product Not Found');
            return;
        }

        $baseUrl = $this->baseUrl;
        $assetUrl = $this->assetUrl;
        $pageTitle = (string) $product['name'];
        $activeNav = 'products';
        $e = static fn(mixed $value): string => Security::escape($value);

        $imageHtml = !empty($product['image'])
            ? '<img src="' . $e($assetUrl . '/uploads/' . basename((string) $product['image'])) . '" alt="' . $e((string) $product['name']) . '" class="product-detail-img">'
            : '<div class="product-detail-placeholder">No Image Available</div>';

        $categoryBadge = !empty($product['category_name'])
            ? '<span class="badge badge-category px-3 py-2">' . $e((string) $product['category_name']) . '</span>'
            : '<span class="badge badge-uncategorized px-3 py-2">Uncategorized</span>';

        $descriptionHtml = !empty($product['description'])
            ? '<p class="mb-4">' . nl2br($e((string) $product['description'])) . '</p>'
            : '<p class="text-muted fst-italic mb-4">No description provided for this product.</p>';

        $content = '<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">'
            . '<div><h1 class="h3 mb-1">Product Details</h1>'
            . '<p class="text-muted mb-0">Inspect full product specifications and media.</p></div>'
            . '<a href="' . $e($baseUrl . '/') . '" class="btn btn-outline-secondary">&larr; Back to Products</a>'
            . '</div>'
            . '<div class="card card-clean p-4">'
            . '<div class="row g-4 align-items-start">'
            . '<div class="col-md-5">' . $imageHtml . '</div>'
            . '<div class="col-md-7">'
            . '<div class="mb-2">' . $categoryBadge . '</div>'
            . '<h2 class="h3 fw-bold mb-2">' . $e((string) $product['name']) . '</h2>'
            . '<div class="fs-4 price-cell mb-3">$' . $e(number_format((float) $product['price'], 2)) . '</div>'
            . $descriptionHtml
            . '<div class="small text-muted border-top pt-3 mb-4">'
            . '<div><strong>Created:</strong> ' . $e((string) $product['created_at']) . '</div>'
            . '<div><strong>Last Updated:</strong> ' . $e((string) $product['updated_at']) . '</div>'
            . '</div>'
            . '<div class="d-flex flex-wrap gap-2">'
            . '<a href="' . $e($baseUrl . '/products/edit?id=' . (string) $product['id']) . '" class="btn btn-primary">Edit Product</a>'
            . '<form method="post" action="' . $e($baseUrl . '/products/delete') . '" data-confirm="Are you sure you want to delete this product?">'
            . Csrf::inputField()
            . '<input type="hidden" name="id" value="' . $e((string) $product['id']) . '">'
            . '<button type="submit" class="btn btn-outline-danger">Delete Product</button>'
            . '</form>'
            . '</div>'
            . '</div></div></div>';

        require dirname(__DIR__) . '/views/layout.php';
    }

    /**
     * Show the Add Product form with category dropdown.
     */
    public function create(): void
    {
        Auth::requireAuth($this->baseUrl);

        $this->view('products/create', [
            'pageTitle'  => 'Add Product',
            'activeNav'  => 'products',
            'categories' => $this->categories()->getAll(),
            'errors'     => [],
            'formData'   => [
                'name'        => '',
                'description' => '',
                'price'       => '',
                'category_id' => '',
            ],
        ]);
    }

    /**
     * Validate inputs and optional image upload, then insert a new product (POST-Redirect-GET).
     */
    public function store(): void
    {
        Csrf::verifyOrAbort($this->baseUrl, $this->assetUrl);
        Auth::requireAuth($this->baseUrl);

        $formData = $this->extractProductInput($_POST);
        $categories = $this->categories()->getAll();
        $errors = $this->validateProductInput($formData, $categories);

        $imageFile = $_FILES['image'] ?? null;
        $imageCheck = ['valid' => true, 'hasFile' => false, 'error' => null, 'extension' => null];
        if (is_array($imageFile)) {
            $imageCheck = $this->validateImageFile($imageFile);
            if (!$imageCheck['valid']) {
                $errors['image'] = (string) $imageCheck['error'];
            }
        }

        if (empty($errors)) {
            $savedImage = null;
            if ($imageCheck['hasFile'] && is_array($imageFile)) {
                $savedImage = $this->storeUploadedImage($imageFile, (string) $imageCheck['extension']);
                if ($savedImage === null) {
                    $errors['image'] = 'Failed to save uploaded image file on the server.';
                }
            }

            if (empty($errors)) {
                try {
                    $this->products()->create([
                        'name'        => $formData['name'],
                        'description' => $formData['description'],
                        'price'       => number_format((float) $formData['price'], 2, '.', ''),
                        'category_id' => $formData['category_id'] !== '' ? (int) $formData['category_id'] : null,
                        'image'       => $savedImage,
                    ]);

                    $this->setFlash('success', 'Product "' . $formData['name'] . '" was added successfully.');
                    $this->redirect('/');
                } catch (\Throwable $e) {
                    if ($savedImage !== null) {
                        $this->deleteImageFile($savedImage);
                    }
                    $errors['general'] = 'Unable to save product. Please try again.';
                }
            }
        }

        $this->view('products/create', [
            'pageTitle'  => 'Add Product',
            'activeNav'  => 'products',
            'categories' => $categories,
            'errors'     => $errors,
            'formData'   => $formData,
        ]);
    }

    /**
     * Show the pre-filled Edit Product form with current image preview.
     */
    public function edit(): void
    {
        Auth::requireAuth($this->baseUrl);

        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        $product = ($id !== false && $id !== null && $id > 0)
            ? $this->products()->findById($id)
            : null;

        if ($product === null) {
            $this->notFound('The product you are looking for does not exist.', 'Product Not Found');
            return;
        }

        $this->view('products/edit', [
            'pageTitle'    => 'Edit Product',
            'activeNav'    => 'products',
            'productId'    => (int) $product['id'],
            'originalName' => (string) $product['name'],
            'currentImage' => $product['image'] ? (string) $product['image'] : null,
            'categories'   => $this->categories()->getAll(),
            'errors'       => [],
            'formData'     => [
                'name'        => (string) ($product['name'] ?? ''),
                'description' => (string) ($product['description'] ?? ''),
                'price'       => number_format((float) $product['price'], 2, '.', ''),
                'category_id' => $product['category_id'] !== null ? (string) $product['category_id'] : '',
            ],
        ]);
    }

    /**
     * Validate and update an existing product, optionally replacing or removing its image (PRG).
     */
    public function update(): void
    {
        Csrf::verifyOrAbort($this->baseUrl, $this->assetUrl);
        Auth::requireAuth($this->baseUrl);

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id === false || $id === null || $id <= 0) {
            $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        }

        $product = ($id !== false && $id !== null && $id > 0)
            ? $this->products()->findById($id)
            : null;

        if ($product === null) {
            $this->notFound('The product you are trying to update does not exist.', 'Product Not Found');
            return;
        }

        $productId = (int) $product['id'];
        $oldImage = !empty($product['image']) ? (string) $product['image'] : null;
        $removeImage = isset($_POST['remove_image']) && $_POST['remove_image'] === '1';

        $formData = $this->extractProductInput($_POST);
        $categories = $this->categories()->getAll();
        $errors = $this->validateProductInput($formData, $categories);

        $imageFile = $_FILES['image'] ?? null;
        $imageCheck = ['valid' => true, 'hasFile' => false, 'error' => null, 'extension' => null];
        if (is_array($imageFile)) {
            $imageCheck = $this->validateImageFile($imageFile);
            if (!$imageCheck['valid']) {
                $errors['image'] = (string) $imageCheck['error'];
            }
        }

        if (empty($errors)) {
            $newImageToStore = $oldImage;
            $uploadedNewFile = null;

            if ($imageCheck['hasFile'] && is_array($imageFile)) {
                $uploadedNewFile = $this->storeUploadedImage($imageFile, (string) $imageCheck['extension']);
                if ($uploadedNewFile === null) {
                    $errors['image'] = 'Failed to save replacement image file on the server.';
                } else {
                    $newImageToStore = $uploadedNewFile;
                }
            } elseif ($removeImage) {
                $newImageToStore = null;
            }

            if (empty($errors)) {
                try {
                    $this->products()->update($productId, [
                        'name'        => $formData['name'],
                        'description' => $formData['description'],
                        'price'       => number_format((float) $formData['price'], 2, '.', ''),
                        'category_id' => $formData['category_id'] !== '' ? (int) $formData['category_id'] : null,
                        'image'       => $newImageToStore,
                    ]);

                    // Clean up old uploaded image when replaced or removed
                    if ($oldImage !== null && ($uploadedNewFile !== null || $removeImage)) {
                        $this->deleteImageFile($oldImage);
                    }

                    $this->setFlash('success', 'Product "' . $formData['name'] . '" was updated successfully.');
                    $this->redirect('/');
                } catch (\Throwable $e) {
                    if ($uploadedNewFile !== null) {
                        $this->deleteImageFile($uploadedNewFile);
                    }
                    $errors['general'] = 'Unable to update product. Please try again.';
                }
            }
        }

        $this->view('products/edit', [
            'pageTitle'    => 'Edit Product',
            'activeNav'    => 'products',
            'productId'    => $productId,
            'originalName' => (string) $product['name'],
            'currentImage' => $oldImage,
            'categories'   => $categories,
            'errors'       => $errors,
            'formData'     => $formData,
        ]);
    }

    /**
     * Permanently delete a product via POST and remove its uploaded image file if present.
     */
    public function delete(): void
    {
        Csrf::verifyOrAbort($this->baseUrl, $this->assetUrl);
        Auth::requireAuth($this->baseUrl);

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id === false || $id === null || $id <= 0) {
            $this->setFlash('error', 'Invalid product ID specified.');
            $this->redirect('/');
        }

        $existing = $this->products()->findById($id);
        if ($existing === null) {
            $this->setFlash('warning', 'Product not found or already deleted.');
            $this->redirect('/');
        }

        $this->products()->delete($id);
        if (!empty($existing['image'])) {
            $this->deleteImageFile((string) $existing['image']);
        }

        $this->setFlash('success', 'Product "' . $existing['name'] . '" was deleted successfully.');
        $this->redirect('/');
    }

    /**
     * Validate an uploaded image array against size (max 2 MB), extension whitelist,
     * and real MIME type via finfo (JPEG, PNG, GIF only).
     *
     * @param array<string, mixed> $file Standard $_FILES['image'] structure
     * @return array{valid: bool, hasFile: bool, error: ?string, extension: ?string, mime: ?string}
     */
    public function validateImageFile(array $file): array
    {
        $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

        if ($errorCode === UPLOAD_ERR_NO_FILE) {
            return ['valid' => true, 'hasFile' => false, 'error' => null, 'extension' => null, 'mime' => null];
        }

        if ($errorCode === UPLOAD_ERR_INI_SIZE || $errorCode === UPLOAD_ERR_FORM_SIZE) {
            return ['valid' => false, 'hasFile' => true, 'error' => 'Image size must not exceed 2 MB.', 'extension' => null, 'mime' => null];
        }

        if ($errorCode !== UPLOAD_ERR_OK) {
            return ['valid' => false, 'hasFile' => true, 'error' => 'An error occurred while uploading the image.', 'extension' => null, 'mime' => null];
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');
        if ($tmpName === '' || !is_file($tmpName)) {
            return ['valid' => false, 'hasFile' => true, 'error' => 'Uploaded image file could not be read.', 'extension' => null, 'mime' => null];
        }

        $reportedSize = (int) ($file['size'] ?? 0);
        $actualSize = (int) filesize($tmpName);
        if ($reportedSize <= 0 || $actualSize <= 0 || $reportedSize > self::MAX_IMAGE_SIZE || $actualSize > self::MAX_IMAGE_SIZE) {
            return ['valid' => false, 'hasFile' => true, 'error' => 'Image size must be greater than 0 bytes and at most 2 MB.', 'extension' => null, 'mime' => null];
        }

        // Layer 1: Validate file extension against allowlist
        $originalName = (string) ($file['name'] ?? '');
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
        if (!in_array($extension, $allowedExtensions, true)) {
            return ['valid' => false, 'hasFile' => true, 'error' => 'Only JPG, JPEG, PNG, and GIF image files are allowed.', 'extension' => null, 'mime' => null];
        }

        // Layer 2: Validate real MIME type via finfo_file() (never trust $_FILES['type'])
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = $finfo !== false ? (string) finfo_file($finfo, $tmpName) : '';
        if ($finfo !== false) {
            finfo_close($finfo);
        }
        if (!isset(self::MIME_EXTENSION_MAP[$mimeType])) {
            return ['valid' => false, 'hasFile' => true, 'error' => 'Invalid image content. File must be a genuine JPEG, PNG, or GIF image.', 'extension' => null, 'mime' => $mimeType];
        }

        if (!in_array($extension, self::MIME_EXTENSION_MAP[$mimeType], true)) {
            return ['valid' => false, 'hasFile' => true, 'error' => 'File extension does not match the actual image type.', 'extension' => null, 'mime' => $mimeType];
        }

        // Layer 3: Verify valid image structure & dimensions using getimagesize()
        $imageInfo = @getimagesize($tmpName);
        if (
            $imageInfo === false
            || (int) ($imageInfo[0] ?? 0) <= 0
            || (int) ($imageInfo[1] ?? 0) <= 0
            || (int) ($imageInfo[2] ?? 0) !== (self::MIME_IMAGETYPE_MAP[$mimeType] ?? -1)
        ) {
            return ['valid' => false, 'hasFile' => true, 'error' => 'Uploaded file failed image verification.', 'extension' => null, 'mime' => $mimeType];
        }

        return [
            'valid'     => true,
            'hasFile'   => true,
            'error'     => null,
            'extension' => $extension,
            'mime'      => $mimeType,
        ];
    }

    /**
     * Render a clean 404 Not Found page inside the shared layout.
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

    /**
     * Save a validated uploaded image to public/uploads/ using a unique safe filename.
     *
     * @param array<string, mixed> $file
     */
    protected function storeUploadedImage(array $file, string $extension): ?string
    {
        if (!is_dir($this->uploadDir) && !mkdir($this->uploadDir, 0755, true) && !is_dir($this->uploadDir)) {
            return null;
        }

        // Layer 5: Randomized cryptographically secure filename prevents path traversal & collisions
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
    protected function deleteImageFile(?string $filename): void
    {
        if ($filename === null || trim($filename) === '') {
            return;
        }

        $safeName = basename($filename);
        $fullPath = $this->uploadDir . '/' . $safeName;
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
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
        $e = static fn(mixed $value): string => Security::escape($value);

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();

        $pageTitle = (string) ($data['pageTitle'] ?? 'Product Management System');
        $activeNav = (string) ($data['activeNav'] ?? 'products');

        require dirname(__DIR__) . '/views/layout.php';
    }

    protected function renderError(int $statusCode, string $title, string $message): void
    {
        http_response_code($statusCode);

        $baseUrl = $this->baseUrl;
        $assetUrl = $this->assetUrl;
        $pageTitle = $title;
        $activeNav = 'products';
        $e = static fn(mixed $value): string => Security::escape($value);

        $homeLink = Auth::check() ? $baseUrl . '/products' : $baseUrl . '/login';
        $homeLabel = Auth::check() ? '&larr; Back to Products' : '&larr; Back to Login';

        $content = '<div class="card card-clean p-5 text-center mx-auto" style="max-width: 600px;">'
            . '<div class="error-code mb-2">' . $e((string) $statusCode) . '</div>'
            . '<h1 class="h3 mb-2">' . $e($title) . '</h1>'
            . '<p class="text-muted mb-4">' . $e($message) . '</p>'
            . '<div><a href="' . $e($homeLink) . '" class="btn btn-primary">' . $homeLabel . '</a></div>'
            . '</div>';

        require dirname(__DIR__) . '/views/layout.php';
    }

    protected function setFlash(string $type, string $message): void
    {
        Auth::setFlash($type, $message);
    }

    protected function redirect(string $path): never
    {
        $normalized = '/' . ltrim($path, '/');
        header('Location: ' . $this->baseUrl . $normalized);
        exit;
    }

    /**
     * @param array<string, mixed> $source
     * @return array<string, string>
     */
    private function extractProductInput(array $source): array
    {
        return [
            'name'        => trim((string) ($source['name'] ?? '')),
            'description' => trim((string) ($source['description'] ?? '')),
            'price'       => trim((string) ($source['price'] ?? '')),
            'category_id' => trim((string) ($source['category_id'] ?? '')),
        ];
    }

    /**
     * @param array<string, string>             $data
     * @param array<int, array<string, mixed>>  $categories
     * @return array<string, string>
     */
    private function validateProductInput(array $data, array $categories): array
    {
        $errors = [];

        if ($data['name'] === '') {
            $errors['name'] = 'Product name is required.';
        } elseif (strlen($data['name']) > 200) {
            $errors['name'] = 'Product name must be 200 characters or fewer.';
        }

        if ($data['price'] === '') {
            $errors['price'] = 'Price is required.';
        } elseif (!is_numeric($data['price']) || (float) $data['price'] < 0 || (float) $data['price'] > 99999999.99) {
            $errors['price'] = 'Price must be a valid non-negative number (up to 99,999,999.99).';
        }

        if ($data['category_id'] !== '') {
            $catId = filter_var($data['category_id'], FILTER_VALIDATE_INT);
            $validIds = array_map(static fn(array $cat): int => (int) $cat['id'], $categories);
            if ($catId === false || !in_array((int) $catId, $validIds, true)) {
                $errors['category_id'] = 'Please select a valid category.';
            }
        }

        return $errors;
    }
}
