<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 13 - Authentication System | Date: 2026-12-13
 *
 * User Profile view showing account details, email update form, and link to Change Password.
 */
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1">My Profile</h1>
        <p class="text-muted mb-0">View your account details and keep your email address up to date.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= $e($baseUrl . '/change-password') ?>" class="btn btn-outline-primary">Change Password</a>
        <a href="<?= $e($baseUrl . '/products') ?>" class="btn btn-outline-secondary">&larr; Back to Products</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card card-clean p-4 h-100">
            <h2 class="h5 fw-bold mb-3">Account Information</h2>
            <dl class="row mb-0">
                <dt class="col-5 text-muted small fw-semibold py-2 border-bottom">Username</dt>
                <dd class="col-7 fw-semibold py-2 mb-0 border-bottom"><?= $e((string) $user['username']) ?></dd>

                <dt class="col-5 text-muted small fw-semibold py-2 border-bottom">Current Email</dt>
                <dd class="col-7 py-2 mb-0 border-bottom text-break"><?= $e((string) $user['email']) ?></dd>

                <dt class="col-5 text-muted small fw-semibold py-2">Member Since</dt>
                <dd class="col-7 py-2 mb-0 text-muted">
                    <?= $e(date('F j, Y \a\t H:i', strtotime((string) $user['created_at']))) ?>
                </dd>
            </dl>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card card-clean p-4">
            <h2 class="h5 fw-bold mb-1">Update Email Address</h2>
            <p class="text-muted small mb-3">Change the email address associated with your account.</p>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0">
                        <?php foreach ($errors as $errorMsg): ?>
                            <li><?= $e($errorMsg) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= $e($baseUrl . '/profile') ?>" novalidate>
                <div class="mb-3">
                    <label for="email" class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        maxlength="100"
                        required
                        class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                        value="<?= $e($email ?? '') ?>"
                    >
                    <?php if (isset($errors['email'])): ?>
                        <div class="invalid-feedback"><?= $e($errors['email']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">Save Email</button>
                    <a href="<?= $e($baseUrl . '/change-password') ?>" class="btn btn-outline-secondary">Change Password</a>
                </div>
            </form>
        </div>
    </div>
</div>
