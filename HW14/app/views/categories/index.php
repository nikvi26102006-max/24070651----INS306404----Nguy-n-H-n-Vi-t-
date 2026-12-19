<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 14 - Security Audit & Hardening | Date: 2026-12-14
 *
 * Categories listing view with escaped output, CSRF-protected delete form, and CSP-safe confirmation.
 */

use App\Core\Csrf;
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1">Categories</h1>
        <p class="text-muted mb-0">
            Total Categories: <strong><?= $e((string) count($categories)) ?></strong>
            &middot; Deleting a category automatically keeps its products as <em>Uncategorized</em> (<code>ON DELETE SET NULL</code>).
        </p>
    </div>
    <div>
        <a href="<?= $e($baseUrl . '/categories/create') ?>" class="btn btn-primary">+ Add Category</a>
    </div>
</div>

<div class="card card-clean overflow-hidden">
    <?php if (empty($categories)): ?>
        <div class="p-5 text-center text-muted">
            <p class="mb-3">No categories have been created yet.</p>
            <a href="<?= $e($baseUrl . '/categories/create') ?>" class="btn btn-primary">+ Add First Category</a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 product-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Description</th>
                        <th class="text-center">Products</th>
                        <th>Created At</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $category): ?>
                        <tr>
                            <td class="fw-semibold"><?= $e((string) $category['name']) ?></td>
                            <td>
                                <?php if (!empty($category['description'])): ?>
                                    <span class="text-muted small"><?= $e((string) $category['description']) ?></span>
                                <?php else: ?>
                                    <span class="text-muted fst-italic small">No description</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <a
                                    href="<?= $e($baseUrl . '/?category_id=' . (string) $category['id']) ?>"
                                    class="badge rounded-pill badge-category text-decoration-none px-3 py-2"
                                    title="Filter products in this category"
                                >
                                    <?= $e((string) $category['product_count']) ?>
                                </a>
                            </td>
                            <td class="text-muted small text-nowrap">
                                <?= $e(date('Y-m-d H:i', strtotime((string) $category['created_at']))) ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex gap-1">
                                    <a href="<?= $e($baseUrl . '/categories/edit?id=' . (string) $category['id']) ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                                    <form
                                        method="post"
                                        action="<?= $e($baseUrl . '/categories/delete') ?>"
                                        class="d-inline"
                                        data-confirm="Delete category &quot;<?= $e((string) $category['name']) ?>&quot;? Products in this category will remain and become Uncategorized."
                                    >
                                        <?= Csrf::inputField() ?>
                                        <input type="hidden" name="id" value="<?= $e((string) $category['id']) ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
