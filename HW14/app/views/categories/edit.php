<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 14 - Security Audit & Hardening | Date: 2026-12-14
 *
 * Edit Category form view with CSRF token, pre-filled escaped data, and sticky values on error.
 */

use App\Core\Csrf;
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1">Edit Category</h1>
        <p class="text-muted mb-0">Updating category <strong><?= $e($originalName) ?></strong>.</p>
    </div>
    <a href="<?= $e($baseUrl . '/categories') ?>" class="btn btn-outline-secondary">&larr; Back to Categories</a>
</div>

<div class="card card-clean p-4" style="max-width: 680px;">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger" role="alert">
            <strong>Please fix the following errors:</strong>
            <ul class="mb-0 mt-1">
                <?php foreach ($errors as $errorMsg): ?>
                    <li><?= $e($errorMsg) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= $e($baseUrl . '/categories/update') ?>" novalidate>
        <?= Csrf::inputField() ?>
        <input type="hidden" name="id" value="<?= $e((string) $categoryId) ?>">

        <div class="mb-3">
            <label for="name" class="form-label fw-semibold">Category Name <span class="text-danger">*</span></label>
            <input
                type="text"
                id="name"
                name="name"
                maxlength="100"
                required
                class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
                value="<?= $e($formData['name']) ?>"
            >
            <?php if (isset($errors['name'])): ?>
                <div class="invalid-feedback"><?= $e($errors['name']) ?></div>
            <?php endif; ?>
        </div>

        <div class="mb-4">
            <label for="description" class="form-label fw-semibold">Description</label>
            <textarea
                id="description"
                name="description"
                rows="4"
                class="form-control"
            ><?= $e($formData['description']) ?></textarea>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">Update Category</button>
            <a href="<?= $e($baseUrl . '/categories') ?>" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </form>
</div>
