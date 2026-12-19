<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 14 - Security Audit & Hardening | Date: 2026-12-14
 *
 * Login view with CSRF token, username/email input, password, remember-me checkbox, and Register link.
 */

use App\Core\Csrf;
?>

<div class="row justify-content-center py-4">
    <div class="col-12 col-sm-10 col-md-7 col-lg-5">
        <div class="card card-clean p-4 p-md-5">
            <div class="text-center mb-4">
                <h1 class="h3 fw-bold mb-1">Sign In</h1>
                <p class="text-muted small mb-0">Log in to access the Product Management System.</p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger" role="alert">
                    <?php if (count($errors) === 1): ?>
                        <?= $e((string) reset($errors)) ?>
                    <?php else: ?>
                        <strong>Please correct the following errors:</strong>
                        <ul class="mb-0 mt-1">
                            <?php foreach ($errors as $errorMsg): ?>
                                <li><?= $e($errorMsg) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= $e($baseUrl . '/login') ?>" novalidate>
                <?= Csrf::inputField() ?>
                <div class="mb-3">
                    <label for="identifier" class="form-label fw-semibold">Username or Email</label>
                    <input
                        type="text"
                        id="identifier"
                        name="identifier"
                        required
                        autocomplete="username"
                        class="form-control <?= isset($errors['identifier']) ? 'is-invalid' : '' ?>"
                        value="<?= $e($formData['identifier'] ?? '') ?>"
                        placeholder="Enter your username or email"
                    >
                    <?php if (isset($errors['identifier'])): ?>
                        <div class="invalid-feedback"><?= $e($errors['identifier']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label fw-semibold">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        required
                        autocomplete="current-password"
                        class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                        placeholder="Enter your password"
                    >
                    <?php if (isset($errors['password'])): ?>
                        <div class="invalid-feedback"><?= $e($errors['password']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="mb-4 form-check">
                    <input
                        type="checkbox"
                        class="form-check-input"
                        id="remember_me"
                        name="remember_me"
                        value="1"
                        <?= !empty($formData['remember_me']) ? 'checked' : '' ?>
                    >
                    <label class="form-check-label small" for="remember_me">
                        Remember me for 30 days
                    </label>
                </div>

                <div class="d-grid mb-3">
                    <button type="submit" class="btn btn-primary btn-lg">Log In</button>
                </div>
            </form>

            <div class="text-center small text-muted pt-2 border-top">
                Don&rsquo;t have an account yet?
                <a href="<?= $e($baseUrl . '/register') ?>" class="fw-semibold text-decoration-none">Create an account</a>
            </div>
        </div>
    </div>
</div>
