<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 13 - Authentication System | Date: 2026-12-13
 *
 * Change Password view requiring current password verification and minimum 8-character new password.
 */
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1">Change Password</h1>
        <p class="text-muted mb-0">Update the password for <strong><?= $e((string) $user['username']) ?></strong>.</p>
    </div>
    <a href="<?= $e($baseUrl . '/profile') ?>" class="btn btn-outline-secondary">&larr; Back to Profile</a>
</div>

<div class="card card-clean p-4" style="max-width: 600px;">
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

    <form method="post" action="<?= $e($baseUrl . '/change-password') ?>" novalidate>
        <div class="mb-3">
            <label for="current_password" class="form-label fw-semibold">Current Password <span class="text-danger">*</span></label>
            <input
                type="password"
                id="current_password"
                name="current_password"
                required
                autocomplete="current-password"
                class="form-control <?= isset($errors['current_password']) ? 'is-invalid' : '' ?>"
                placeholder="Enter your current password"
            >
            <?php if (isset($errors['current_password'])): ?>
                <div class="invalid-feedback"><?= $e($errors['current_password']) ?></div>
            <?php endif; ?>
        </div>

        <div class="mb-3">
            <label for="new_password" class="form-label fw-semibold">New Password <span class="text-danger">*</span></label>
            <input
                type="password"
                id="new_password"
                name="new_password"
                minlength="8"
                required
                autocomplete="new-password"
                class="form-control <?= isset($errors['new_password']) ? 'is-invalid' : '' ?>"
                placeholder="Minimum 8 characters"
            >
            <?php if (isset($errors['new_password'])): ?>
                <div class="invalid-feedback"><?= $e($errors['new_password']) ?></div>
            <?php endif; ?>
        </div>

        <div class="mb-4">
            <label for="confirm_password" class="form-label fw-semibold">Confirm New Password <span class="text-danger">*</span></label>
            <input
                type="password"
                id="confirm_password"
                name="confirm_password"
                minlength="8"
                required
                autocomplete="new-password"
                class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>"
                placeholder="Re-enter your new password"
            >
            <?php if (isset($errors['confirm_password'])): ?>
                <div class="invalid-feedback"><?= $e($errors['confirm_password']) ?></div>
            <?php endif; ?>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">Update Password</button>
            <a href="<?= $e($baseUrl . '/profile') ?>" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </form>
</div>
