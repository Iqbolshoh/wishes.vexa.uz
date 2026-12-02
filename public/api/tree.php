<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';

$pdo = Database::pdo();
$ctx = Auth::requireApiUser($pdo);
$tid = (int)$ctx['user']['telegram_id'];

$ownerId = !empty($_GET['owner_id']) && ctype_digit((string)$_GET['owner_id'])
    ? (int)$_GET['owner_id']
    : $tid;

$tree = TreeService::getTreePayload($pdo, $ownerId, $tid);
if ($tree === null) {
    jsonResponse(['ok' => false, 'error' => 'Archa topilmadi'], 404);
}

jsonResponse([
    'ok' => true,
    'tree' => $tree,
]);
