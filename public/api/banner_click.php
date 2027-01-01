<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$pdo = Database::pdo();
$ctx = Auth::requireApiUser($pdo);
$tid = (int)$ctx['user']['telegram_id'];

// One user can not inflate the click counter: at most 5 counted clicks a minute.
if (Cache::hitRateLimit("banner_click:{$tid}", 5, 60)) {
    jsonResponse(['ok' => true]);
}

$body = json_decode(file_get_contents('php://input') ?: '', true);
$id = (int)($body['id'] ?? 0);
if ($id > 0) {
    $pdo->prepare("UPDATE banners SET clicks = clicks + 1 WHERE id = :id")->execute([':id' => $id]);
}

jsonResponse(['ok' => true]);
