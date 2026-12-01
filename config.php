<?php
declare(strict_types=1);
// Change database credentials for your local environment.
const DB_HOST = '127.0.0.1';
const DB_NAME = 'pastry_inventory';
const DB_USER = 'root';
const DB_PASS = '';
const APP_TIMEZONE = 'Asia/Manila';
date_default_timezone_set(APP_TIMEZONE);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);
}
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET time_zone = '+00:00'");
    }
    return $pdo;
}
function h(?string $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function user(): ?array { return $_SESSION['user'] ?? null; }
function require_login(): void { if (!user()) { header('Location: login.php'); exit; } }
function csrf(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function verify_csrf(): void { if (!isset($_POST['csrf']) || !hash_equals(csrf(), (string)$_POST['csrf'])) { http_response_code(403); exit('Invalid security token. Reload and try again.'); } }
function flash(string $message, string $kind='success'): void { $_SESSION['flash'] = ['message'=>$message,'kind'=>$kind]; }
function redirect(string $path): never { header('Location: '.$path); exit; }
function time_display(?string $utc): string {
    if (!$utc) return '—';
    $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s.u', $utc, new DateTimeZone('UTC'));
    if (!$date) $date = new DateTimeImmutable($utc, new DateTimeZone('UTC'));
    return $date->setTimezone(new DateTimeZone(APP_TIMEZONE))->format('Y-m-d H:i:s.u').' ('.APP_TIMEZONE.')';
}
function audit(PDO $pdo, string $entity, int $recordId, string $operation, string $label): void {
    $statement = $pdo->prepare('INSERT INTO audit_logs (entity_type, record_id, operation, record_label, performed_by) VALUES (?, ?, ?, ?, ?)');
    $statement->execute([$entity,$recordId,$operation,$label,user()['id']]);
}
function layout_start(string $title): void { $current = user(); ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= h($title) ?> | PastryTrack</title><link rel="stylesheet" href="style.css"></head><body>
<header class="topbar"><div class="container nav"><a class="brand" href="index.php">PastryTrack <span>Inventory</span></a><nav><?php if($current): ?><a href="index.php">Dashboard</a><a href="pastries.php">Pastries</a><a href="ingredients.php">Ingredients</a><a href="audit.php">Activity Log</a>
<a href="recycle_bin.php">Recycle Bin</a><span class="user"><?= h($current['first_name'].' '.$current['last_name']) ?></span><form action="logout.php" method="post" class="inline"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><button class="textbutton">Log out</button></form><?php else: ?><a href="login.php">Log in</a><a href="register.php">Register</a><?php endif; ?></nav></div></header>
<main class="container"><div class="page-title"><h1><?= h($title) ?></h1></div><?php if(!empty($_SESSION['flash'])): $f=$_SESSION['flash']; unset($_SESSION['flash']); ?><div class="alert <?= h($f['kind']) ?>"><?= h($f['message']) ?></div><?php endif; ?>
<?php }
function layout_end(): void { ?></main><footer class="container footer">PastryTrack · School project demo · Times shown in <?= h(APP_TIMEZONE) ?></footer></body></html><?php }
