
<?php
require_once 'config.php';
require_login();

$sql = 'SELECT i.*,
        p.name AS pastry_name,
        CONCAT(u.first_name, " ", u.last_name) AS deleter
        FROM ingredients i
        JOIN pastries p ON p.id = i.pastry_id
        JOIN users u ON u.id = i.deleted_by
        WHERE i.deleted_at IS NOT NULL
        ORDER BY i.deleted_at DESC';

$rows = db()->query($sql)->fetchAll();

layout_start('Recycle Bin');
?>

<div class="toolbar">

    <p>
        View deleted ingredients, identify who deleted
        them, and restore records.
    </p>

    <a class="button" href="ingredients.php">
        Back to Ingredients
    </a>

</div>

<div class="panel table-wrap">

    <table>

        <thead>
            <tr>
                <th>ID</th>
                <th>Ingredient</th>
                <th>Parent pastry</th>
                <th>Quantity</th>
                <th>Deleted by</th>
                <th>Deleted by ID</th>
                <th>Exact time deleted</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>

        <?php foreach ($rows as $r): ?>

            <tr>

                <td><?= (int)$r['id'] ?></td>

                <td>
                    <strong><?= h($r['name']) ?></strong>
                </td>

                <td><?= h($r['pastry_name']) ?></td>

                <td>
                    <?= h($r['quantity'].' '.$r['unit']) ?>
                </td>

                <td><?= h($r['deleter']) ?></td>

                <td><?= (int)$r['deleted_by'] ?></td>

                <td class="nowrap">
                    <?= h(time_display($r['deleted_at'])) ?>
                </td>

                <td>

                    <form method="post"
                          action="restore.php"
                          onsubmit="return confirm('Restore this ingredient?')">

                        <input type="hidden"
                               name="csrf"
                               value="<?= h(csrf()) ?>">

                        <input type="hidden"
                               name="id"
                               value="<?= (int)$r['id'] ?>">

                        <button type="submit" class="button">
                            Restore
                        </button>

                    </form>

                </td>

            </tr>

        <?php endforeach; ?>

        <?php if (!$rows): ?>

            <tr>
                <td colspan="8">
                    The Recycle Bin is empty.
                </td>
            </tr>

        <?php endif; ?>

        </tbody>

    </table>

</div>

<?php layout_end(); ?>
