<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 10 - Contact Manager | Date: 2026-12-06
 *
 * Contact listing page with search, column sorting, and CRUD action links.
 */

require_once __DIR__ . '/config.php';

// Whitelist allowed columns and sort directions to prevent SQL injection.
$allowedSortColumns = [
    'name'       => 'name',
    'email'      => 'email',
    'phone'      => 'phone',
    'group_name' => 'group_name',
    'created_at' => 'created_at',
];

$search = trim((string) ($_GET['search'] ?? ''));

$sortParam = (string) ($_GET['sort'] ?? 'name');
$sort = array_key_exists($sortParam, $allowedSortColumns) ? $sortParam : 'name';
$orderColumn = $allowedSortColumns[$sort];

$dirParam = strtoupper((string) ($_GET['dir'] ?? 'ASC'));
$dir = ($dirParam === 'DESC') ? 'DESC' : 'ASC';

// Count total contacts stored in the database.
$countStmt = $pdo->prepare('SELECT COUNT(*) FROM contacts');
$countStmt->execute();
$totalContacts = (int) $countStmt->fetchColumn();

// Fetch contacts (filtered by search term when provided) with safe whitelisted ORDER BY.
if ($search !== '') {
    $sql = "SELECT id, name, email, phone, group_name, notes, created_at, updated_at
            FROM contacts
            WHERE name LIKE :search OR email LIKE :search_email
            ORDER BY {$orderColumn} {$dir}, id ASC";
    $stmt = $pdo->prepare($sql);
    $likeValue = '%' . $search . '%';
    $stmt->execute([
        ':search'       => $likeValue,
        ':search_email' => $likeValue,
    ]);
} else {
    $sql = "SELECT id, name, email, phone, group_name, notes, created_at, updated_at
            FROM contacts
            ORDER BY {$orderColumn} {$dir}, id ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
}

$contacts = $stmt->fetchAll();
$matchingCount = count($contacts);

/**
 * Build a column sort link preserving the active search query.
 */
function build_sort_url(string $column, string $currentSort, string $currentDir, string $search): string
{
    $nextDir = ($column === $currentSort && $currentDir === 'ASC') ? 'DESC' : 'ASC';
    $params = [
        'sort' => $column,
        'dir'  => $nextDir,
    ];
    if ($search !== '') {
        $params['search'] = $search;
    }

    return 'index.php?' . http_build_query($params);
}

/**
 * Return a visual indicator for the active sort column and direction.
 */
function sort_indicator(string $column, string $currentSort, string $currentDir): string
{
    if ($column !== $currentSort) {
        return '<span class="sort-icon sort-inactive" aria-hidden="true">&#8645;</span>';
    }

    return $currentDir === 'ASC'
        ? '<span class="sort-icon sort-active" aria-hidden="true">&#9650;</span>'
        : '<span class="sort-icon sort-active" aria-hidden="true">&#9660;</span>';
}

/**
 * Return a CSS class suffix for a contact group badge.
 */
function group_badge_class(string $group): string
{
    $map = [
        'Family'  => 'badge-family',
        'Friends' => 'badge-friends',
        'Work'    => 'badge-work',
        'General' => 'badge-general',
        'Other'   => 'badge-other',
    ];

    return $map[$group] ?? 'badge-general';
}

render_header('All Contacts');
?>

<section class="page-header">
    <div>
        <h1>Contact Directory</h1>
        <p class="subtitle">
            Total Contacts: <strong><?= e((string) $totalContacts) ?></strong>
            <?php if ($search !== ''): ?>
                &middot; Showing <strong><?= e((string) $matchingCount) ?></strong>
                result<?= $matchingCount === 1 ? '' : 's' ?> for &ldquo;<?= e($search) ?>&rdquo;
            <?php endif; ?>
        </p>
    </div>
    <div class="header-actions">
        <a href="add.php" class="btn btn-primary">+ Add New Contact</a>
    </div>
</section>

<section class="toolbar card">
    <form method="get" action="index.php" class="search-form" role="search">
        <input type="hidden" name="sort" value="<?= e($sort) ?>">
        <input type="hidden" name="dir" value="<?= e($dir) ?>">
        <label for="search" class="sr-only">Search contacts by name or email</label>
        <input
            type="text"
            id="search"
            name="search"
            class="search-input"
            placeholder="Search by name or email..."
            value="<?= e($search) ?>"
        >
        <button type="submit" class="btn btn-primary">Search</button>
        <?php if ($search !== ''): ?>
            <a href="index.php" class="btn btn-secondary">Clear</a>
        <?php endif; ?>
    </form>
</section>

<section class="card table-card">
    <?php if (empty($contacts)): ?>
        <div class="empty-state">
            <?php if ($search !== ''): ?>
                <p>No contacts matched &ldquo;<strong><?= e($search) ?></strong>&rdquo;.</p>
                <a href="index.php" class="btn btn-secondary">Show All Contacts</a>
            <?php else: ?>
                <p>No contacts found yet. Start by adding your first contact.</p>
                <a href="add.php" class="btn btn-primary">+ Add New Contact</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="contacts-table">
                <thead>
                    <tr>
                        <th>
                            <a href="<?= e(build_sort_url('name', $sort, $dir, $search)) ?>" class="sort-link">
                                Name <?= sort_indicator('name', $sort, $dir) ?>
                            </a>
                        </th>
                        <th>
                            <a href="<?= e(build_sort_url('email', $sort, $dir, $search)) ?>" class="sort-link">
                                Email <?= sort_indicator('email', $sort, $dir) ?>
                            </a>
                        </th>
                        <th>
                            <a href="<?= e(build_sort_url('phone', $sort, $dir, $search)) ?>" class="sort-link">
                                Phone <?= sort_indicator('phone', $sort, $dir) ?>
                            </a>
                        </th>
                        <th>
                            <a href="<?= e(build_sort_url('group_name', $sort, $dir, $search)) ?>" class="sort-link">
                                Group <?= sort_indicator('group_name', $sort, $dir) ?>
                            </a>
                        </th>
                        <th>
                            <a href="<?= e(build_sort_url('created_at', $sort, $dir, $search)) ?>" class="sort-link">
                                Created At <?= sort_indicator('created_at', $sort, $dir) ?>
                            </a>
                        </th>
                        <th class="actions-col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($contacts as $contact): ?>
                        <tr>
                            <td class="cell-name">
                                <strong><?= e($contact['name']) ?></strong>
                                <?php if (!empty($contact['notes'])): ?>
                                    <div class="contact-note-preview"><?= e($contact['notes']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($contact['email'])): ?>
                                    <a href="mailto:<?= e($contact['email']) ?>" class="email-link"><?= e($contact['email']) ?></a>
                                <?php else: ?>
                                    <span class="muted">&mdash;</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= !empty($contact['phone']) ? e($contact['phone']) : '<span class="muted">&mdash;</span>' ?>
                            </td>
                            <td>
                                <?php $groupLabel = $contact['group_name'] ?: 'General'; ?>
                                <span class="badge <?= e(group_badge_class($groupLabel)) ?>">
                                    <?= e($groupLabel) ?>
                                </span>
                            </td>
                            <td class="cell-date">
                                <?= e(date('Y-m-d H:i', strtotime($contact['created_at']))) ?>
                            </td>
                            <td class="cell-actions">
                                <a href="edit.php?id=<?= e((string) $contact['id']) ?>" class="btn btn-secondary btn-sm">Edit</a>
                                <a href="delete.php?id=<?= e((string) $contact['id']) ?>" class="btn btn-danger btn-sm">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php render_footer(); ?>
