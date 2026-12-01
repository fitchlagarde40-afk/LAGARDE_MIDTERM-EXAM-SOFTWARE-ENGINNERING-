
<?php
require_once 'config.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

verify_csrf();

$id = filter_var(
    $_POST['id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid record');
}

$pdo = db();
$pdo->beginTransaction();

try {

    // Find deleted ingredient
    $s = $pdo->prepare(
        'SELECT name FROM ingredients
         WHERE id = ?
         AND deleted_at IS NOT NULL
         FOR UPDATE'
    );

    $s->execute([$id]);

    $r = $s->fetch();

    if (!$r) {
        $pdo->rollBack();
        http_response_code(404);
        exit('Deleted ingredient not found');
    }

    // Restore ingredient
    $s = $pdo->prepare(
        'UPDATE ingredients
         SET deleted_at = NULL,
             deleted_by = NULL,
             updated_at = UTC_TIMESTAMP(6),
             updated_by = ?
         WHERE id = ?'
    );

    $s->execute([
        user()['id'],
        $id
    ]);

    // Record restoration
    audit(
        $pdo,
        'ingredient',
        (int)$id,
        'RESTORE',
        $r['name']
    );

    $pdo->commit();

    flash('Ingredient successfully restored.');

    redirect('recycle_bin.php');

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    throw $e;
}
