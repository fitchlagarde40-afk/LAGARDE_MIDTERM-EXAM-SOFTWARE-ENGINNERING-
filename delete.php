
<?php
require_once 'config.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

verify_csrf();

$entity = (string)($_POST['entity'] ?? '');
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

if (!in_array($entity, ['pastry', 'ingredient'], true)
    || !$id || $id < 1) {
    http_response_code(400);
    exit('Invalid request');
}

$pdo = db();
$pdo->beginTransaction();

try {

    if ($entity === 'ingredient') {

        // Find active ingredient
        $s = $pdo->prepare(
            'SELECT name FROM ingredients
             WHERE id = ? AND deleted_at IS NULL
             FOR UPDATE'
        );

        $s->execute([$id]);
        $r = $s->fetch();

        if (!$r) {
            $pdo->rollBack();
            http_response_code(404);
            exit('Ingredient not found');
        }

        // Soft deletion
        $s = $pdo->prepare(
            'UPDATE ingredients
             SET deleted_at = UTC_TIMESTAMP(6),
                 deleted_by = ?
             WHERE id = ?
             AND deleted_at IS NULL'
        );

        $s->execute([
            user()['id'],
            $id
        ]);

        // Record deletion in activity log
        audit(
            $pdo,
            'ingredient',
            (int)$id,
            'DELETE',
            $r['name']
        );

        $back = 'ingredients.php';

        $message = 'Ingredient moved to the Recycle Bin.';

    } else {

        // Find parent pastry
        $s = $pdo->prepare(
            'SELECT name FROM pastries
             WHERE id = ? FOR UPDATE'
        );

        $s->execute([$id]);
        $r = $s->fetch();

        if (!$r) {
            $pdo->rollBack();
            http_response_code(404);
            exit('Pastry not found');
        }

        // Protect ingredients from permanent deletion
        $s = $pdo->prepare(
            'SELECT id FROM ingredients
             WHERE pastry_id = ? FOR UPDATE'
        );

        $s->execute([$id]);

        if ($s->fetch()) {

            $pdo->rollBack();

            flash(
                'Cannot delete this pastry because it has associated ingredients, including records in the Recycle Bin.',
                'error'
            );

            redirect('pastries.php');
        }

        // Record pastry deletion
        audit(
            $pdo,
            'pastry',
            (int)$id,
            'DELETE',
            $r['name']
        );

        $s = $pdo->prepare(
            'DELETE FROM pastries WHERE id = ?'
        );

        $s->execute([$id]);

        $back = 'pastries.php';

        $message = 'Pastry successfully deleted.';
    }

    $pdo->commit();

    flash($message);
    redirect($back);

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    throw $e;
}
