<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 11 - OOP & MVC Contact Manager | Date: 2026-12-12
 *
 * Delete confirmation view (GET) with POST form to permanently remove a contact.
 */
?>

<section class="page-header">
    <div>
        <h1>Delete Contact</h1>
        <p class="subtitle">Please review the contact information before confirming deletion.</p>
    </div>
    <div class="header-actions">
        <a href="<?= $e($baseUrl . '/') ?>" class="btn btn-secondary">&larr; Back to Contacts</a>
    </div>
</section>

<section class="card delete-card">
    <div class="delete-warning-banner">
        <strong>Are you sure you want to delete this contact?</strong>
        <p>This action cannot be undone.</p>
    </div>

    <dl class="detail-list">
        <div class="detail-row">
            <dt>Name</dt>
            <dd><?= $e($contact['name']) ?></dd>
        </div>
        <div class="detail-row">
            <dt>Email</dt>
            <dd><?= !empty($contact['email']) ? $e($contact['email']) : '&mdash;' ?></dd>
        </div>
        <div class="detail-row">
            <dt>Phone</dt>
            <dd><?= !empty($contact['phone']) ? $e($contact['phone']) : '&mdash;' ?></dd>
        </div>
        <div class="detail-row">
            <dt>Group</dt>
            <dd><?= $e($contact['group_name'] ?: 'General') ?></dd>
        </div>
        <div class="detail-row">
            <dt>Notes</dt>
            <dd><?= !empty($contact['notes']) ? nl2br($e($contact['notes'])) : '&mdash;' ?></dd>
        </div>
        <div class="detail-row">
            <dt>Created At</dt>
            <dd><?= $e(date('Y-m-d H:i', strtotime((string) $contact['created_at']))) ?></dd>
        </div>
    </dl>

    <form method="post" action="<?= $e($baseUrl . '/contacts/delete') ?>" class="delete-actions">
        <input type="hidden" name="id" value="<?= $e((string) $contact['id']) ?>">
        <button type="submit" class="btn btn-danger">Confirm Delete</button>
        <a href="<?= $e($baseUrl . '/') ?>" class="btn btn-secondary">Cancel</a>
    </form>
</section>
