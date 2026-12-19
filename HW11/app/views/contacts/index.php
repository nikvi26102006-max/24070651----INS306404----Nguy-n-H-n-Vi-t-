<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 11 - OOP & MVC Contact Manager | Date: 2026-12-12
 *
 * Contact listing view: total count, search bar, sortable columns, and Edit/Delete actions.
 */

$buildSortUrl = static function (string $column) use ($baseUrl, $sort, $dir, $search): string {
    $nextDir = ($column === $sort && $dir === 'ASC') ? 'DESC' : 'ASC';
    $params = [
        'sort' => $column,
        'dir'  => $nextDir,
    ];
    if ($search !== '') {
        $params['search'] = $search;
    }

    return $baseUrl . '/?' . http_build_query($params);
};

$sortIndicator = static function (string $column) use ($sort, $dir): string {
    if ($column !== $sort) {
        return '<span class="sort-icon sort-inactive" aria-hidden="true">&#8645;</span>';
    }

    return $dir === 'ASC'
        ? '<span class="sort-icon sort-active" aria-hidden="true">&#9650;</span>'
        : '<span class="sort-icon sort-active" aria-hidden="true">&#9660;</span>';
};

$groupBadgeClass = static function (string $group): string {
    $map = [
        'Family'  => 'badge-family',
        'Friends' => 'badge-friends',
        'Work'    => 'badge-work',
        'General' => 'badge-general',
        'Other'   => 'badge-other',
    ];

    return $map[$group] ?? 'badge-general';
};
?>

<section class="page-header">
    <div>
        <h1>Contact Directory</h1>
        <p class="subtitle">
            Total Contacts: <strong><?= $e((string) $totalContacts) ?></strong>
            <?php if ($search !== ''): ?>
                &middot; Showing <strong><?= $e((string) $matchingCount) ?></strong>
                result<?= $matchingCount === 1 ? '' : 's' ?> for &ldquo;<?= $e($search) ?>&rdquo;
            <?php endif; ?>
        </p>
    </div>
    <div class="header-actions">
        <a href="<?= $e($baseUrl . '/contacts/create') ?>" class="btn btn-primary">+ Add New Contact</a>
    </div>
</section>

<section class="toolbar card">
    <form method="get" action="<?= $e($baseUrl . '/') ?>" class="search-form" role="search">
        <input type="hidden" name="sort" value="<?= $e($sort) ?>">
        <input type="hidden" name="dir" value="<?= $e($dir) ?>">
        <label for="search" class="sr-only">Search contacts by name or email</label>
        <input
            type="text"
            id="search"
            name="search"
            class="search-input"
            placeholder="Search by name or email..."
            value="<?= $e($search) ?>"
        >
        <button type="submit" class="btn btn-primary">Search</button>
        <?php if ($search !== ''): ?>
            <a href="<?= $e($baseUrl . '/') ?>" class="btn btn-secondary">Clear</a>
        <?php endif; ?>
    </form>
</section>

<section class="card table-card">
    <?php if (empty($contacts)): ?>
        <div class="empty-state">
            <?php if ($search !== ''): ?>
                <p>No contacts matched &ldquo;<strong><?= $e($search) ?></strong>&rdquo;.</p>
                <a href="<?= $e($baseUrl . '/') ?>" class="btn btn-secondary">Show All Contacts</a>
            <?php else: ?>
                <p>No contacts found yet. Start by adding your first contact.</p>
                <a href="<?= $e($baseUrl . '/contacts/create') ?>" class="btn btn-primary">+ Add New Contact</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="contacts-table">
                <thead>
                    <tr>
                        <th>
                            <a href="<?= $e($buildSortUrl('name')) ?>" class="sort-link">
                                Name <?= $sortIndicator('name') ?>
                            </a>
                        </th>
                        <th>
                            <a href="<?= $e($buildSortUrl('email')) ?>" class="sort-link">
                                Email <?= $sortIndicator('email') ?>
                            </a>
                        </th>
                        <th>
                            <a href="<?= $e($buildSortUrl('phone')) ?>" class="sort-link">
                                Phone <?= $sortIndicator('phone') ?>
                            </a>
                        </th>
                        <th>
                            <a href="<?= $e($buildSortUrl('group_name')) ?>" class="sort-link">
                                Group <?= $sortIndicator('group_name') ?>
                            </a>
                        </th>
                        <th>
                            <a href="<?= $e($buildSortUrl('created_at')) ?>" class="sort-link">
                                Created At <?= $sortIndicator('created_at') ?>
                            </a>
                        </th>
                        <th class="actions-col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($contacts as $contact): ?>
                        <tr>
                            <td class="cell-name">
                                <strong><?= $e($contact['name']) ?></strong>
                                <?php if (!empty($contact['notes'])): ?>
                                    <div class="contact-note-preview"><?= $e($contact['notes']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($contact['email'])): ?>
                                    <a href="mailto:<?= $e($contact['email']) ?>" class="email-link"><?= $e($contact['email']) ?></a>
                                <?php else: ?>
                                    <span class="muted">&mdash;</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= !empty($contact['phone']) ? $e($contact['phone']) : '<span class="muted">&mdash;</span>' ?>
                            </td>
                            <td>
                                <?php $groupLabel = (string) ($contact['group_name'] ?: 'General'); ?>
                                <span class="badge <?= $e($groupBadgeClass($groupLabel)) ?>">
                                    <?= $e($groupLabel) ?>
                                </span>
                            </td>
                            <td class="cell-date">
                                <?= $e(date('Y-m-d H:i', strtotime((string) $contact['created_at']))) ?>
                            </td>
                            <td class="cell-actions">
                                <a href="<?= $e($baseUrl . '/contacts/edit?id=' . (string) $contact['id']) ?>" class="btn btn-secondary btn-sm">Edit</a>
                                <a href="<?= $e($baseUrl . '/contacts/delete?id=' . (string) $contact['id']) ?>" class="btn btn-danger btn-sm">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
