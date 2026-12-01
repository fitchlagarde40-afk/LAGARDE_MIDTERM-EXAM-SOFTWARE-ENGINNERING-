
<?php
require_once 'config.php';
require_login();

// Get search keyword
$search = trim($_GET['search'] ?? '');

// Base query
$sql = 'SELECT i.*,
        p.name pastry_name,
        CONCAT(c.first_name," ",c.last_name) creator,
        CONCAT(u.first_name," ",u.last_name) editor
        FROM ingredients i
        JOIN pastries p ON p.id=i.pastry_id
        JOIN users c ON c.id=i.added_by
        JOIN users u ON u.id=i.updated_by';

$sql .= ' WHERE i.deleted_at IS NULL';

$params = [];

// Apply search filter
if ($search !== '') {
    $sql .= ' AND (
        i.name LIKE ?
        OR p.name LIKE ?
        OR i.unit LIKE ?
    )';

    $params = [
        "%$search%",
        "%$search%",
        "%$search%"
    ];
}

$sql .= ' ORDER BY i.id DESC';

// Execute prepared statement
$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

layout_start('Ingredients · Child entity');
?>

<div class="toolbar">
    <p>
        Each ingredient belongs to one pastry.
        Audit fields are tracked independently.
    </p>

    <a class="button" href="ingredient_form.php">
        + Add ingredient
    </a>
</div>

<!-- Search Feature -->
<div class="panel" style="margin-bottom:20px;">

    <form method="GET" action="ingredients.php"
          style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">

        <input
            type="text"
            name="search"
            placeholder="Search ingredient, parent pastry or unit..."
            value="<?= h($search) ?>"
            style="flex:1; min-width:200px;"
        >

        <button type="submit" class="button">
            Search
        </button>

        <a href="ingredients.php" class="button">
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

<!-- Ingredient Records -->
<div class="panel table-wrap">

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Image</th>
                <th>Ingredient</th>
                <th>Parent pastry</th>
                <th>Quantity</th>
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
                </td>

                <td><?= h($r['pastry_name']) ?></td>

                <td>
                    <?= h($r['quantity'].' '.$r['unit']) ?>
                </td>

                <td class="nowrap">
                    <?= h(time_display($r['created_at'])) ?>
                </td>

                <td><?= h($r['creator']) ?></td>

                <td class="nowrap">
                    <?= h(time_display($r['updated_at'])) ?>
                </td>

                <td><?= h($r['editor']) ?></td>

                <td class="actions">

                    <a href="ingredient_form.php?id=<?= (int)$r['id'] ?>">
                        Edit
                    </a>

                    <form method="post"
                          action="delete.php"
                          onsubmit="return confirm('Delete this ingredient?')">

                        <input type="hidden"
                               name="csrf"
                               value="<?= h(csrf()) ?>">

                        <input type="hidden"
                               name="entity"
                               value="ingredient">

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
                <td colspan="9">

                    <?php if ($search !== ''): ?>

                        No matching ingredients found.

                    <?php else: ?>

                        No ingredients yet. Create a pastry first,
                        then add ingredients.

                    <?php endif; ?>

                </td>
            </tr>

        <?php endif; ?>

        </tbody>
    </table>

</div>

<?php layout_end(); ?>
