<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 14 - Security Audit & Hardening | Date: 2026-12-14
 *
 * Registration view with CSRF token, username, email, password, confirm password, sticky values, and errors.
 */

use App\Core\Csrf;
?>

<div class="row justify-content-center py-4">
    <div class="col-12 col-sm-10 col-md-8 col-lg-5">
        <div class="card card-clean p-4 p-md-5">
            <div class="text-center mb-4">
                <h1 class="h3 fw-bold mb-1">Create Account</h1>
                <p class="text-muted small mb-0">Register to manage products and categories securely.</p>
            </div>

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

            <form method="post" action="<?= $e($baseUrl . '/register') ?>" novalidate>
                <?= Csrf::inputField() ?>
                <div class="mb-3">
                    <label for="username" class="form-label fw-semibold">Username <span class="text-danger">*</span></label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        maxlength="50"
                        required
                        autocomplete="username"
                        class="form-control <?= isset($errors['username']) ? 'is-invalid' : '' ?>"
                        value="<?= $e($formData['username'] ?? '') ?>"
                        placeholder="e.g., nguyenviet"
                    >
                    <div class="form-text">3&ndash;50 characters (letters, numbers, underscores, hyphens).</div>
                    <?php if (isset($errors['username'])): ?>
                        <div class="invalid-feedback"><?= $e($errors['username']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        maxlength="100"
                        required
                        autocomplete="email"
                        class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                        value="<?= $e($formData['email'] ?? '') ?>"
                        placeholder="e.g., user@example.com"
                    >
                    <?php if (isset($errors['email'])): ?>
                        <div class="invalid-feedback"><?= $e($errors['email']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        minlength="8"
                        required
                        autocomplete="new-password"
                        class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                        placeholder="Minimum 8 characters"
                    >
                    <?php if (isset($errors['password'])): ?>
                        <div class="invalid-feedback"><?= $e($errors['password']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="mb-4">
                    <label for="confirm_password" class="form-label fw-semibold">Confirm Password <span class="text-danger">*</span></label>
                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        minlength="8"
                        required
                        autocomplete="new-password"
                        class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>"
                        placeholder="Re-enter your password"
                    >
                    <?php if (isset($errors['confirm_password'])): ?>
                        <div class="invalid-feedback"><?= $e($errors['confirm_password']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="d-grid mb-3">
                    <button type="submit" class="btn btn-primary btn-lg">Register</button>
                </div>
            </form>

            <div class="text-center small text-muted pt-2 border-top">
                Already have an account?
                <a href="<?= $e($baseUrl . '/login') ?>" class="fw-semibold text-decoration-none">Log in here</a>
            </div>
        </div>
    </div>
</div>
