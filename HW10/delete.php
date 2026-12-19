<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 10 - Contact Manager | Date: 2026-12-06
 *
 * Confirm and permanently delete a contact via POST request.
 */

require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

    if ($postId === false || $postId === null || $postId <= 0) {
        set_flash('error', 'Invalid contact ID specified.');
        header('Location: index.php');
        exit;
    }

    $lookupStmt = $pdo->prepare('SELECT id, name FROM contacts WHERE id = :id LIMIT 1');
    $lookupStmt->execute([':id' => $postId]);
    $existing = $lookupStmt->fetch();

    if (!$existing) {
        set_flash('warning', 'Contact not found or already deleted.');
        header('Location: index.php');
        exit;
    }

    $deleteStmt = $pdo->prepare('DELETE FROM contacts WHERE id = :id');
    $deleteStmt->execute([':id' => $postId]);

    set_flash('success', 'Contact "' . $existing['name'] . '" was deleted successfully.');
    header('Location: index.php');
    exit;
}

// GET request: load contact details for confirmation
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$contact = null;

if ($id !== false && $id !== null && $id > 0) {
    $stmt = $pdo->prepare(
        'SELECT id, name, email, phone, group_name, notes, created_at
         FROM contacts
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $contact = $stmt->fetch();
}

if (!$contact) {
    http_response_code(404);
    render_header('Contact Not Found');
    ?>
    <section class="card not-found-card">
        <h1>Contact Not Found</h1>
        <p>The contact you are trying to delete does not exist or has already been removed.</p>
        <a href="index.php" class="btn btn-primary">&larr; Back to Contacts</a>
    </section>
    <?php
    render_footer();
    exit;
}

render_header('Delete Contact');
?>

<section class="page-header">
    <div>
        <h1>Delete Contact</h1>
        <p class="subtitle">Please review the contact information before confirming deletion.</p>
    </div>
    <div class="header-actions">
        <a href="index.php" class="btn btn-secondary">&larr; Back to Contacts</a>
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
            <dd><?= e($contact['name']) ?></dd>
        </div>
        <div class="detail-row">
            <dt>Email</dt>
            <dd><?= !empty($contact['email']) ? e($contact['email']) : '&mdash;' ?></dd>
        </div>
        <div class="detail-row">
            <dt>Phone</dt>
            <dd><?= !empty($contact['phone']) ? e($contact['phone']) : '&mdash;' ?></dd>
        </div>
        <div class="detail-row">
            <dt>Group</dt>
            <dd><?= e($contact['group_name'] ?: 'General') ?></dd>
        </div>
        <div class="detail-row">
            <dt>Notes</dt>
            <dd><?= !empty($contact['notes']) ? nl2br(e($contact['notes'])) : '&mdash;' ?></dd>
        </div>
        <div class="detail-row">
            <dt>Created At</dt>
            <dd><?= e(date('Y-m-d H:i', strtotime($contact['created_at']))) ?></dd>
        </div>
    </dl>

    <form method="post" action="delete.php" class="delete-actions">
        <input type="hidden" name="id" value="<?= e((string) $contact['id']) ?>">
        <button type="submit" class="btn btn-danger">Confirm Delete</button>
        <a href="index.php" class="btn btn-secondary">Cancel</a>
    </form>
</section>

<?php render_footer(); ?>
