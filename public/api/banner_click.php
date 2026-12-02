<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$pdo = Database::pdo();
Auth::requireApiUser($pdo);

$body = json_decode(file_get_contents('php://input') ?: '', true);
$id = (int)($body['id'] ?? 0);
if ($id > 0) {
    $pdo->prepare("UPDATE banners SET clicks = clicks + 1 WHERE id = :id")->execute([':id' => $id]);
}

jsonResponse(['ok' => true]);
