<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 11 - OOP & MVC Contact Manager | Date: 2026-12-12
 *
 * Add contact form view with validation error list and sticky field values.
 */
?>

<section class="page-header">
    <div>
        <h1>Add New Contact</h1>
        <p class="subtitle">Fill in the contact details below. Fields marked with <span class="required">*</span> are required.</p>
    </div>
    <div class="header-actions">
        <a href="<?= $e($baseUrl . '/') ?>" class="btn btn-secondary">&larr; Back to Contacts</a>
    </div>
</section>

<section class="card form-card">
    <?php if (!empty($errors)): ?>
        <div class="flash flash-error" role="alert">
            <strong>Please correct the following errors:</strong>
            <ul class="error-list">
                <?php foreach ($errors as $errorMsg): ?>
                    <li><?= $e($errorMsg) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= $e($baseUrl . '/contacts/store') ?>" class="contact-form" novalidate>
        <div class="form-group">
            <label for="name">Name <span class="required">*</span></label>
            <input
                type="text"
                id="name"
                name="name"
                maxlength="100"
                required
                class="<?= isset($errors['name']) ? 'input-error' : '' ?>"
                value="<?= $e($formData['name']) ?>"
                placeholder="e.g., Jane Doe"
            >
            <?php if (isset($errors['name'])): ?>
                <span class="field-error"><?= $e($errors['name']) ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="email">Email <span class="required">*</span></label>
            <input
                type="email"
                id="email"
                name="email"
                maxlength="150"
                required
                class="<?= isset($errors['email']) ? 'input-error' : '' ?>"
                value="<?= $e($formData['email']) ?>"
                placeholder="e.g., jane.doe@example.com"
            >
            <?php if (isset($errors['email'])): ?>
                <span class="field-error"><?= $e($errors['email']) ?></span>
            <?php endif; ?>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="phone">Phone</label>
                <input
                    type="tel"
                    id="phone"
                    name="phone"
                    maxlength="20"
                    class="<?= isset($errors['phone']) ? 'input-error' : '' ?>"
                    value="<?= $e($formData['phone']) ?>"
                    placeholder="e.g., (555) 123-4567"
                >
                <?php if (isset($errors['phone'])): ?>
                    <span class="field-error"><?= $e($errors['phone']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="group_name">Group</label>
                <select
                    id="group_name"
                    name="group_name"
                    class="<?= isset($errors['group_name']) ? 'input-error' : '' ?>"
                >
                    <?php foreach ($groups as $groupOption): ?>
                        <option
                            value="<?= $e($groupOption) ?>"
                            <?= $formData['group_name'] === $groupOption ? 'selected' : '' ?>
                        >
                            <?= $e($groupOption) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['group_name'])): ?>
                    <span class="field-error"><?= $e($errors['group_name']) ?></span>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-group">
            <label for="notes">Notes</label>
            <textarea
                id="notes"
                name="notes"
                rows="4"
                placeholder="Optional notes about this contact..."
            ><?= $e($formData['notes']) ?></textarea>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save Contact</button>
            <a href="<?= $e($baseUrl . '/') ?>" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</section>
