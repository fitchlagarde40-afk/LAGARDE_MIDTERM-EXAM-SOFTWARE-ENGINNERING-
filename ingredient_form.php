
<?php
require_once 'config.php';
require_login();

$pdo = db();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;

$r = [
    'name' => '',
    'pastry_id' => '',
    'quantity' => '0',
    'unit' => 'g',
    'image_path' => null
];

// Load existing active ingredient
if ($id) {
    $s = $pdo->prepare(
        'SELECT * FROM ingredients
         WHERE id = ? AND deleted_at IS NULL'
    );

    $s->execute([$id]);
    $found = $s->fetch();

    if (!$found) {
        http_response_code(404);
        exit('Ingredient not found or already deleted');
    }

    $r = $found;
}

$pastries = $pdo->query(
    'SELECT id, name FROM pastries ORDER BY name'
)->fetchAll();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $r['name'] = trim((string)($_POST['name'] ?? ''));
    $r['pastry_id'] = (string)($_POST['pastry_id'] ?? '');
    $r['quantity'] = trim((string)($_POST['quantity'] ?? ''));
    $r['unit'] = trim((string)($_POST['unit'] ?? ''));

    $validIds = array_map(
        fn($x) => (int)$x['id'],
        $pastries
    );

    $imagePath = $r['image_path'] ?? null;
    $newImage = null;

    // Validate ingredient information
    if (
        $r['name'] === '' ||
        mb_strlen($r['name']) > 150 ||
        !in_array((int)$r['pastry_id'], $validIds, true) ||
        !is_numeric($r['quantity']) ||
        (float)$r['quantity'] < 0 ||
        (float)$r['quantity'] > 999999999 ||
        $r['unit'] === '' ||
        mb_strlen($r['unit']) > 30
    ) {
        $error = 'Enter a valid parent pastry, name, quantity and unit.';
    }

    // Process image upload
    if (
        !$error &&
        isset($_FILES['image']) &&
        $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        $file = $_FILES['image'];

        $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        if ($file['error'] !== UPLOAD_ERR_OK) {

            $error = 'Image upload failed. Please try again.';

        } elseif ($file['size'] > 2 * 1024 * 1024) {

            $error = 'Image must not exceed 2 MB.';

        } else {

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);

            if (
                !isset($allowedTypes[$mime]) ||
                !getimagesize($file['tmp_name'])
            ) {

                $error = 'Only JPG, PNG and WebP images are allowed.';

            } else {

                $uploadDir = __DIR__ . '/uploads/';

                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $filename = bin2hex(random_bytes(16))
                    . '.' . $allowedTypes[$mime];

                $destination = $uploadDir . $filename;

                if (
                    move_uploaded_file(
                        $file['tmp_name'],
                        $destination
                    )
                ) {
                    $newImage = 'uploads/' . $filename;
                    $imagePath = $newImage;
                } else {
                    $error = 'Unable to save the uploaded image.';
                }
            }
        }
    }

    // Save ingredient
    if (!$error) {

        $pdo->beginTransaction();

        try {

            if ($id) {

                // Lock active record before updating
                $check = $pdo->prepare(
                    'SELECT image_path FROM ingredients
                     WHERE id = ?
                     AND deleted_at IS NULL
                     FOR UPDATE'
                );

                $check->execute([$id]);
                $current = $check->fetch();

                if (!$current) {
                    throw new RuntimeException(
                        'Ingredient is no longer available.'
                    );
                }

                if ($newImage === null) {
                    $imagePath = $current['image_path'];
                }

                $s = $pdo->prepare(
                    'UPDATE ingredients
                     SET pastry_id = ?,
                         name = ?,
                         quantity = ?,
                         unit = ?,
                         image_path = ?,
                         updated_at = UTC_TIMESTAMP(6),
                         updated_by = ?
                     WHERE id = ?
                     AND deleted_at IS NULL'
                );

                $s->execute([
                    $r['pastry_id'],
                    $r['name'],
                    $r['quantity'],
                    $r['unit'],
                    $imagePath,
                    user()['id'],
                    $id
                ]);

                audit(
                    $pdo,
                    'ingredient',
                    $id,
                    'UPDATE',
                    $r['name']
                );

            } else {

                $s = $pdo->prepare(
                    'INSERT INTO ingredients
                    (
                        pastry_id,
                        name,
                        quantity,
                        unit,
                        image_path,
                        added_by,
                        updated_by
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?)'
                );

                $s->execute([
                    $r['pastry_id'],
                    $r['name'],
                    $r['quantity'],
                    $r['unit'],
                    $imagePath,
                    user()['id'],
                    user()['id']
                ]);

                $id = (int)$pdo->lastInsertId();

                audit(
                    $pdo,
                    'ingredient',
                    $id,
                    'INSERT',
                    $r['name']
                );
            }

            $pdo->commit();

            flash('Ingredient saved successfully.');

            redirect('ingredients.php');

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($newImage !== null) {
                @unlink(__DIR__ . '/' . $newImage);
            }

            error_log($e->getMessage());

            $error = 'Unable to save the ingredient.';
        }
    }
}

layout_start($id ? 'Edit ingredient' : 'Add ingredient');
?>

<section class="panel narrow">

    <?php if ($error): ?>

        <div class="alert error">
            <?= h($error) ?>
        </div>

    <?php endif; ?>

    <?php if (!$pastries): ?>

        <div class="alert error">
            You must
            <a href="pastry_form.php">add a pastry</a>
            first.
        </div>

    <?php else: ?>

        <form method="post" enctype="multipart/form-data">

            <input type="hidden"
                   name="csrf"
                   value="<?= h(csrf()) ?>">

            <label>
                Parent pastry

                <select name="pastry_id" required>

                    <option value="">
                        Select a pastry
                    </option>

                    <?php foreach ($pastries as $p): ?>

                        <option
                            value="<?= (int)$p['id'] ?>"
                            <?= (string)$p['id'] ===
                                (string)$r['pastry_id']
                                ? 'selected' : '' ?>
                        >
                            <?= h($p['name']) ?>
                        </option>

                    <?php endforeach; ?>

                </select>
            </label>

            <label>
                Ingredient name

                <input
                    name="name"
                    value="<?= h($r['name']) ?>"
                    required
                    maxlength="150"
                >
            </label>

            <div class="two">

                <label>
                    Quantity

                    <input
                        type="number"
                        step="0.001"
                        min="0"
                        name="quantity"
                        value="<?= h($r['quantity']) ?>"
                        required
                    >
                </label>

                <label>
                    Unit

                    <input
                        name="unit"
                        value="<?= h($r['unit']) ?>"
                        required
                        maxlength="30"
                        placeholder="g, kg, pcs, ml"
                    >
                </label>

            </div>

            <!-- Ingredient Image Upload -->

            <label>
                Ingredient image

                <input
                    type="file"
                    name="image"
                    accept="image/jpeg,image/png,image/webp"
                    onchange="previewImage(event)"
                >
            </label>

            <small>
                Accepted formats: JPG, PNG and WebP.
                Maximum file size: 2 MB.
            </small>

            <div style="margin:15px 0;">

                <img
                    id="imagePreview"
                    src="<?= h($r['image_path'] ?? '') ?>"
                    alt="Ingredient image preview"
                    style="
                        width:150px;
                        height:150px;
                        object-fit:cover;
                        border-radius:8px;
                        border:1px solid #ddd;
                        display:<?= !empty($r['image_path'])
                            ? 'block' : 'none' ?>;
                    "
                >

            </div>

            <div class="button-row">

                <button class="button">
                    Save ingredient
                </button>

                <a href="ingredients.php"
                   class="button secondary">
                    Cancel
                </a>

            </div>

        </form>

    <?php endif; ?>

</section>

<script>
function previewImage(event) {

    const file = event.target.files[0];
    const preview = document.getElementById('imagePreview');

    if (file) {

        const reader = new FileReader();

        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
        };

        reader.readAsDataURL(file);
    }
}
</script>

<?php layout_end(); ?>
