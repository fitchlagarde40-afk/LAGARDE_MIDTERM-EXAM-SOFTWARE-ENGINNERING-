
<?php
require_once 'config.php';
require_login();

// Get search keyword
$search = trim($_GET['search'] ?? '');

// Base query
$sql = 'SELECT p.*,
        CONCAT(c.first_name," ",c.last_name) creator,
        CONCAT(u.first_name," ",u.last_name) editor,
        COUNT(i.id) ingredient_count
        FROM pastries p
        JOIN users c ON c.id=p.added_by
        JOIN users u ON u.id=p.updated_by
        LEFT JOIN ingredients i ON i.pastry_id=p.id
AND i.deleted_at IS NULL;

$params = [];

// Apply search filter
if ($search !== '') {
    $sql .= ' WHERE (
        p.name LIKE ?
        OR p.category LIKE ?
        OR p.description LIKE ?
    )';

    $params = [
        "%$search%",
        "%$search%",
        "%$search%"
    ];
}

$sql .= ' GROUP BY p.id ORDER BY p.id DESC';

// Execute prepared statement
$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

layout_start('Pastries · Parent entity');
?>

<div class="toolbar">
    <p>
        Every pastry shows who added and last updated it,
        with system-generated timestamps.
    </p>

    <a class="button" href="pastry_form.php">
        + Add pastry
    </a>
</div>

<!-- Search Feature -->
<div class="panel" style="margin-bottom: 20px;">
    <form method="GET" action="pastries.php"
          style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">

        <input
            type="text"
            name="search"
            placeholder="Search pastry name, category or description..."
            value="<?= h($search) ?>"
            style="flex:1; min-width:200px;"
        >

        <button type="submit" class="button">
            Search
        </button>

        <a href="pastries.php" class="button">
            Clear
        </a>

    </form>

    <?php if ($search !== ''): ?>
        <p style="margin-top:15px;">
            Search results for:
            <strong><?= h($search) ?></strong>
            — <?= count($rows) ?> record(s) found.
        </p>
    <?php endif; ?>
</div>

<!-- Pastry Records -->
<div class="panel table-wrap">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Pastry</th>
                <th>Category</th>
                <th>Price</th>
                <th>Ingredients</th>
                <th>Exact time added</th>
                <th>Added by</th>
                <th>Exact time last updated</th>
                <th>Last updated by</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>

        <?php foreach ($rows as $r): ?>

            <tr>
                <td><?= h($r['id']) ?></td>

                <td>
                    <strong><?= h($r['name']) ?></strong>
                    <br>
                    <small><?= h($r['description']) ?></small>
                </td>

                <td><?= h($r['category']) ?></td>

                <td>
                    ₱<?= number_format((float)$r['price'], 2) ?>
                </td>

                <td><?= (int)$r['ingredient_count'] ?></td>

                <td class="nowrap">
                    <?= h(time_display($r['created_at'])) ?>
                </td>

                <td><?= h($r['creator']) ?></td>

                <td class="nowrap">
                    <?= h(time_display($r['updated_at'])) ?>
                </td>

                <td><?= h($r['editor']) ?></td>

                <td class="actions">

                    <a href="pastry_form.php?id=<?= (int)$r['id'] ?>">
                        Edit
                    </a>

                    <form method="post"
                          action="delete.php"
                          onsubmit="return confirm('Delete this pastry? Only pastries without associated ingredients can be deleted.')">

                        <input type="hidden"
                               name="csrf"
                               value="<?= h(csrf()) ?>">

                        <input type="hidden"
                               name="entity"
                               value="pastry">

                        <input type="hidden"
                               name="id"
                               value="<?= (int)$r['id'] ?>">

                        <button class="link-danger">
                            Delete
                        </button>

                    </form>

                </td>
            </tr>

        <?php endforeach; ?>

        <?php if (!$rows): ?>
            <tr>
                <td colspan="10">
                    <?php if ($search !== ''): ?>
                        No matching pastries found.
                    <?php else: ?>
                        No pastries yet. Add your first pastry.
                    <?php endif; ?>
                </td>
            </tr>
        <?php endif; ?>

        </tbody>
    </table>
</div>

<?php layout_end(); ?>
