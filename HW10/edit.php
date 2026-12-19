<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 10 - Contact Manager | Date: 2026-12-06
 *
 * Edit an existing contact with server-side validation and unique email check excluding current record.
 */

require_once __DIR__ . '/config.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$contact = null;

if ($id !== false && $id !== null && $id > 0) {
    $fetchStmt = $pdo->prepare(
        'SELECT id, name, email, phone, group_name, notes, created_at, updated_at
         FROM contacts
         WHERE id = :id
         LIMIT 1'
    );
    $fetchStmt->execute([':id' => $id]);
    $contact = $fetchStmt->fetch();
}

if (!$contact) {
    http_response_code(404);
    render_header('Contact Not Found');
    ?>
    <section class="card not-found-card">
        <h1>Contact Not Found</h1>
        <p>The contact you are looking for does not exist or may have been deleted.</p>
        <a href="index.php" class="btn btn-primary">&larr; Back to Contacts</a>
    </section>
    <?php
    render_footer();
    exit;
}

$formData = [
    'name'       => (string) ($contact['name'] ?? ''),
    'email'      => (string) ($contact['email'] ?? ''),
    'phone'      => (string) ($contact['phone'] ?? ''),
    'group_name' => (string) ($contact['group_name'] ?: 'General'),
    'notes'      => (string) ($contact['notes'] ?? ''),
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData['name']       = trim((string) ($_POST['name'] ?? ''));
    $formData['email']      = trim((string) ($_POST['email'] ?? ''));
    $formData['phone']      = trim((string) ($_POST['phone'] ?? ''));
    $formData['group_name'] = trim((string) ($_POST['group_name'] ?? 'General'));
    $formData['notes']      = trim((string) ($_POST['notes'] ?? ''));

    // Validate Name
    if ($formData['name'] === '') {
        $errors['name'] = 'Name is required.';
    } elseif (strlen($formData['name']) > 100) {
        $errors['name'] = 'Name must be 100 characters or fewer.';
    }

    // Validate Email (required, valid format, and unique excluding current contact)
    if ($formData['email'] === '') {
        $errors['email'] = 'Email address is required.';
    } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    } elseif (strlen($formData['email']) > 150) {
        $errors['email'] = 'Email address must be 150 characters or fewer.';
    } else {
        $dupStmt = $pdo->prepare('SELECT id FROM contacts WHERE email = :email AND id != :id LIMIT 1');
        $dupStmt->execute([
            ':email' => $formData['email'],
            ':id'    => $contact['id'],
        ]);
        if ($dupStmt->fetch()) {
            $errors['email'] = 'Another contact already uses this email address.';
        }
    }

    // Validate Phone (optional, max 20 chars)
    if ($formData['phone'] !== '' && strlen($formData['phone']) > 20) {
        $errors['phone'] = 'Phone number must be 20 characters or fewer.';
    }

    // Validate Group against allowed options
    if (!in_array($formData['group_name'], CONTACT_GROUPS, true)) {
        $errors['group_name'] = 'Please select a valid contact group.';
    }

    if (empty($errors)) {
        try {
            $updateStmt = $pdo->prepare(
                'UPDATE contacts
                 SET name = :name,
                     email = :email,
                     phone = :phone,
                     group_name = :group_name,
                     notes = :notes
                 WHERE id = :id'
            );
            $updateStmt->execute([
                ':name'       => $formData['name'],
                ':email'      => $formData['email'],
                ':phone'      => $formData['phone'] !== '' ? $formData['phone'] : null,
                ':group_name' => $formData['group_name'],
                ':notes'      => $formData['notes'] !== '' ? $formData['notes'] : null,
                ':id'         => $contact['id'],
            ]);

            set_flash('success', 'Contact "' . $formData['name'] . '" was updated successfully.');
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errors['email'] = 'Another contact already uses this email address.';
            } else {
                $errors['general'] = 'Unable to update contact. Please try again.';
            }
        }
    }
}

render_header('Edit Contact');
?>

<section class="page-header">
    <div>
        <h1>Edit Contact</h1>
        <p class="subtitle">Updating details for <strong><?= e($contact['name']) ?></strong>.</p>
    </div>
    <div class="header-actions">
        <a href="index.php" class="btn btn-secondary">&larr; Back to Contacts</a>
    </div>
</section>

<section class="card form-card">
    <?php if (!empty($errors)): ?>
        <div class="flash flash-error" role="alert">
            <strong>Please correct the following errors:</strong>
            <ul class="error-list">
                <?php foreach ($errors as $errorMsg): ?>
                    <li><?= e($errorMsg) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="edit.php?id=<?= e((string) $contact['id']) ?>" class="contact-form" novalidate>
        <div class="form-group">
            <label for="name">Name <span class="required">*</span></label>
            <input
                type="text"
                id="name"
                name="name"
                maxlength="100"
                required
                class="<?= isset($errors['name']) ? 'input-error' : '' ?>"
                value="<?= e($formData['name']) ?>"
            >
            <?php if (isset($errors['name'])): ?>
                <span class="field-error"><?= e($errors['name']) ?></span>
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
                value="<?= e($formData['email']) ?>"
            >
            <?php if (isset($errors['email'])): ?>
                <span class="field-error"><?= e($errors['email']) ?></span>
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
                    value="<?= e($formData['phone']) ?>"
                >
                <?php if (isset($errors['phone'])): ?>
                    <span class="field-error"><?= e($errors['phone']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="group_name">Group</label>
                <select
                    id="group_name"
                    name="group_name"
                    class="<?= isset($errors['group_name']) ? 'input-error' : '' ?>"
                >
                    <?php foreach (CONTACT_GROUPS as $groupOption): ?>
                        <option
                            value="<?= e($groupOption) ?>"
                            <?= $formData['group_name'] === $groupOption ? 'selected' : '' ?>
                        >
                            <?= e($groupOption) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['group_name'])): ?>
                    <span class="field-error"><?= e($errors['group_name']) ?></span>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-group">
            <label for="notes">Notes</label>
            <textarea id="notes" name="notes" rows="4"><?= e($formData['notes']) ?></textarea>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Update Contact</button>
            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</section>

<?php render_footer(); ?>
