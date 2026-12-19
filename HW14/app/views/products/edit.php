<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 14 - Security Audit & Hardening | Date: 2026-12-14
 *
 * Edit Product form view with CSRF token, pre-filled escaped data, current image preview,
 * and optional image replacement or removal.
 */

use App\Core\Csrf;
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1">Edit Product</h1>
        <p class="text-muted mb-0">Updating details for <strong><?= $e($originalName) ?></strong>.</p>
    </div>
    <a href="<?= $e($baseUrl . '/') ?>" class="btn btn-outline-secondary">&larr; Back to Products</a>
</div>

<div class="card card-clean p-4" style="max-width: 760px;">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger" role="alert">
            <strong>Please correct the following errors:</strong>
            <ul class="mb-0 mt-1">
                <?php foreach ($errors as $errorMsg): ?>
                    <li><?= $e($errorMsg) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= $e($baseUrl . '/products/update') ?>" enctype="multipart/form-data" novalidate>
        <?= Csrf::inputField() ?>
        <input type="hidden" name="id" value="<?= $e((string) $productId) ?>">

        <div class="mb-3">
            <label for="name" class="form-label fw-semibold">Product Name <span class="text-danger">*</span></label>
            <input
                type="text"
                id="name"
                name="name"
                maxlength="200"
                required
                class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
                value="<?= $e($formData['name']) ?>"
            >
            <?php if (isset($errors['name'])): ?>
                <div class="invalid-feedback"><?= $e($errors['name']) ?></div>
            <?php endif; ?>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label for="price" class="form-label fw-semibold">Price (USD) <span class="text-danger">*</span></label>
                <div class="input-group has-validation">
                    <span class="input-group-text">$</span>
                    <input
                        type="number"
                        id="price"
                        name="price"
                        step="0.01"
                        min="0"
                        required
                        class="form-control <?= isset($errors['price']) ? 'is-invalid' : '' ?>"
                        value="<?= $e($formData['price']) ?>"
                    >
                    <?php if (isset($errors['price'])): ?>
                        <div class="invalid-feedback"><?= $e($errors['price']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-md-6">
                <label for="category_id" class="form-label fw-semibold">Category</label>
                <select
                    id="category_id"
                    name="category_id"
                    class="form-select <?= isset($errors['category_id']) ? 'is-invalid' : '' ?>"
                >
                    <option value="">-- Uncategorized --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option
                            value="<?= $e((string) $cat['id']) ?>"
                            <?= $formData['category_id'] === (string) $cat['id'] ? 'selected' : '' ?>
                        >
                            <?= $e((string) $cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['category_id'])): ?>
                    <div class="invalid-feedback"><?= $e($errors['category_id']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="mb-3">
            <label for="description" class="form-label fw-semibold">Description</label>
            <textarea
                id="description"
                name="description"
                rows="4"
                class="form-control"
            ><?= $e($formData['description']) ?></textarea>
        </div>

        <?php if (!empty($currentImage)): ?>
            <div class="mb-3 p-3 bg-light border rounded">
                <div class="small fw-semibold text-muted mb-2">Current Product Image</div>
                <div class="d-flex flex-wrap align-items-center gap-3">
                    <img
                        src="<?= $e($assetUrl . '/uploads/' . basename($currentImage)) ?>"
                        alt="<?= $e($originalName) ?>"
                        class="product-preview-img"
                    >
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="remove_image" name="remove_image" value="1">
                        <label class="form-check-label text-danger small fw-semibold" for="remove_image">
                            Remove current image
                        </label>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="mb-4">
            <label for="image" class="form-label fw-semibold">
                <?= !empty($currentImage) ? 'Replace Image (Optional)' : 'Upload Product Image (Optional)' ?>
            </label>
            <input
                type="file"
                id="image"
                name="image"
                accept=".jpg,.jpeg,.png,.gif,image/jpeg,image/png,image/gif"
                class="form-control <?= isset($errors['image']) ? 'is-invalid' : '' ?>"
            >
            <div class="form-text">Accepted formats: JPEG, PNG, GIF. Maximum file size: 2 MB. Uploading a new image automatically removes the old file.</div>
            <?php if (isset($errors['image'])): ?>
                <div class="invalid-feedback"><?= $e($errors['image']) ?></div>
            <?php endif; ?>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">Update Product</button>
            <a href="<?= $e($baseUrl . '/') ?>" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </form>
</div>
