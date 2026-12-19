<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 14 - Security Audit & Hardening | Date: 2026-12-14
 *
 * Product listing view with escaped search/filter/table output, CSRF-protected delete form,
 * CSP-compliant confirmation attribute, and pagination.
 */

use App\Core\Csrf;

$hasActiveFilter = ($search !== '' || $selectedCategoryParam !== '');

$buildPageUrl = static function (int $targetPage) use ($baseUrl, $search, $selectedCategoryParam): string {
    $params = ['page' => $targetPage];
    if ($search !== '') {
        $params['search'] = $search;
    }
    if ($selectedCategoryParam !== '') {
        $params['category_id'] = $selectedCategoryParam;
    }

    return $baseUrl . '/?' . http_build_query($params);
};

$startIndex = $totalProducts > 0 ? (($currentPage - 1) * $perPage) + 1 : 0;
$endIndex = min($totalProducts, $currentPage * $perPage);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1">Product Catalog</h1>
        <p class="text-muted mb-0">
            <?php if ($totalProducts > 0): ?>
                Showing <strong><?= $e((string) $startIndex) ?>&ndash;<?= $e((string) $endIndex) ?></strong>
                of <strong><?= $e((string) $totalProducts) ?></strong> product<?= $totalProducts === 1 ? '' : 's' ?>
                (Page <strong><?= $e((string) $currentPage) ?></strong> of <strong><?= $e((string) $totalPages) ?></strong>)
            <?php else: ?>
                Total Products: <strong>0</strong>
            <?php endif; ?>
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= $e($baseUrl . '/categories') ?>" class="btn btn-outline-secondary">Manage Categories</a>
        <a href="<?= $e($baseUrl . '/products/create') ?>" class="btn btn-primary">+ Add Product</a>
    </div>
</div>

<!-- Combined Search + Category Filter Toolbar -->
<div class="card card-clean p-3 mb-4">
    <form method="get" action="<?= $e($baseUrl . '/') ?>" class="row g-2 align-items-end" role="search">
        <div class="col-12 col-md-5">
            <label for="search" class="form-label small fw-semibold text-muted mb-1">Search by Product Name</label>
            <input
                type="text"
                id="search"
                name="search"
                class="form-control"
                placeholder="Type product name..."
                value="<?= $e($search) ?>"
            >
        </div>
        <div class="col-12 col-md-4">
            <label for="category_id" class="form-label small fw-semibold text-muted mb-1">Filter by Category</label>
            <select id="category_id" name="category_id" class="form-select">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option
                        value="<?= $e((string) $cat['id']) ?>"
                        <?= $selectedCategoryParam === (string) $cat['id'] ? 'selected' : '' ?>
                    >
                        <?= $e((string) $cat['name']) ?>
                    </option>
                <?php endforeach; ?>
                <option value="uncategorized" <?= $selectedCategoryParam === 'uncategorized' ? 'selected' : '' ?>>
                    Uncategorized
                </option>
            </select>
        </div>
        <div class="col-12 col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1">Search / Filter</button>
            <?php if ($hasActiveFilter): ?>
                <a href="<?= $e($baseUrl . '/') ?>" class="btn btn-outline-secondary">Reset</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Product Table -->
<div class="card card-clean overflow-hidden">
    <?php if (empty($products)): ?>
        <div class="p-5 text-center text-muted">
            <?php if ($hasActiveFilter): ?>
                <p class="mb-3">No products matched your current search or category filter.</p>
                <a href="<?= $e($baseUrl . '/') ?>" class="btn btn-outline-secondary">Clear Filters</a>
            <?php else: ?>
                <p class="mb-3">No products found yet. Start by adding your first product.</p>
                <a href="<?= $e($baseUrl . '/products/create') ?>" class="btn btn-primary">+ Add Product</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 product-table">
                <thead>
                    <tr>
                        <th style="width: 78px;">Image</th>
                        <th>Product</th>
                        <th>Category</th>
                        <th class="text-end">Price</th>
                        <th>Created</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td>
                                <?php if (!empty($product['image'])): ?>
                                    <a href="<?= $e($baseUrl . '/products/show?id=' . (string) $product['id']) ?>">
                                        <img
                                            src="<?= $e($assetUrl . '/uploads/' . basename((string) $product['image'])) ?>"
                                            alt="<?= $e((string) $product['name']) ?>"
                                            class="product-thumb"
                                        >
                                    </a>
                                <?php else: ?>
                                    <div class="product-thumb-placeholder">No Image</div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="<?= $e($baseUrl . '/products/show?id=' . (string) $product['id']) ?>" class="product-name-link">
                                    <?= $e((string) $product['name']) ?>
                                </a>
                                <?php if (!empty($product['description'])): ?>
                                    <div class="product-desc-clamp"><?= $e((string) $product['description']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($product['category_name'])): ?>
                                    <span class="badge rounded-pill badge-category px-3 py-2">
                                        <?= $e((string) $product['category_name']) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="badge rounded-pill badge-uncategorized px-3 py-2">
                                        Uncategorized
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end price-cell">
                                $<?= $e(number_format((float) $product['price'], 2)) ?>
                            </td>
                            <td class="text-muted small text-nowrap">
                                <?= $e(date('Y-m-d', strtotime((string) $product['created_at']))) ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex gap-1 action-group">
                                    <a href="<?= $e($baseUrl . '/products/show?id=' . (string) $product['id']) ?>" class="btn btn-sm btn-outline-primary">View</a>
                                    <a href="<?= $e($baseUrl . '/products/edit?id=' . (string) $product['id']) ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                                    <form
                                        method="post"
                                        action="<?= $e($baseUrl . '/products/delete') ?>"
                                        class="d-inline"
                                        data-confirm="Are you sure you want to delete &quot;<?= $e((string) $product['name']) ?>&quot;?"
                                    >
                                        <?= Csrf::inputField() ?>
                                        <input type="hidden" name="id" value="<?= $e((string) $product['id']) ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination Bar -->
        <?php if ($totalPages > 1): ?>
            <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3 px-3">
                <span class="small text-muted">
                    Page <?= $e((string) $currentPage) ?> of <?= $e((string) $totalPages) ?>
                </span>
                <nav aria-label="Product pagination">
                    <ul class="pagination pagination-sm mb-0">
                        <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= $e($buildPageUrl(max(1, $currentPage - 1))) ?>" aria-label="Previous">
                                &laquo; Previous
                            </a>
                        </li>

                        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                            <li class="page-item <?= $p === $currentPage ? 'active' : '' ?>" <?= $p === $currentPage ? 'aria-current="page"' : '' ?>>
                                <a class="page-link" href="<?= $e($buildPageUrl($p)) ?>"><?= $e((string) $p) ?></a>
                            </li>
                        <?php endfor; ?>

                        <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= $e($buildPageUrl(min($totalPages, $currentPage + 1))) ?>" aria-label="Next">
                                Next &raquo;
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
