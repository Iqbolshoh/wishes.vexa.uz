<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$pdo = Database::pdo();
$ctx = Auth::requireApiUser($pdo);
$author = $ctx['user'];
$authorId = (int)$author['telegram_id'];

if (Cache::hitRateLimit("orn:{$authorId}", 12, 60)) {
    jsonResponse(['ok' => false, 'error' => 'Juda tez yuboryapsiz, biroz kuting ⏳'], 429);
}

$body = json_decode(file_get_contents('php://input') ?: '', true);
if (!is_array($body)) {
    jsonResponse(['ok' => false, 'error' => 'Noto‘g‘ri JSON'], 400);
}

$ownerId = (int)($body['owner_telegram_id'] ?? 0);
$type = trim((string)($body['ornament_type'] ?? ''));
$message = trim((string)($body['message'] ?? ''));
$isAnonymous = !empty($body['is_anonymous']) ? 1 : 0;
$posX = isset($body['pos_x']) ? (float)$body['pos_x'] : 50.0;
$posY = isset($body['pos_y']) ? (float)$body['pos_y'] : 50.0;

if ($ownerId <= 0) {
    jsonResponse(['ok' => false, 'error' => 'Archa egasi topilmadi'], 400);
}
if (!array_key_exists($type, TreeService::ORNAMENTS)) {
    jsonResponse(['ok' => false, 'error' => 'O‘yinchoq turi noto‘g‘ri'], 400);
}

$msgLen = mb_strlen($message, 'UTF-8');
if ($msgLen < 2 || $msgLen > 240) {
    jsonResponse(['ok' => false, 'error' => 'Tilak matni 2 tadan 240 tagacha belgidan iborat bo‘lishi kerak'], 400);
}

$ownerCheck = $pdo->prepare("SELECT telegram_id FROM users WHERE telegram_id = :tid LIMIT 1");
$ownerCheck->execute([':tid' => $ownerId]);
if (!$ownerCheck->fetch()) {
    jsonResponse(['ok' => false, 'error' => 'Bunday archa mavjud emas'], 404);
}

$cntStmt = $pdo->prepare("SELECT COUNT(*) FROM ornaments WHERE owner_telegram_id = :oid AND author_telegram_id = :aid");
$cntStmt->execute([':oid' => $ownerId, ':aid' => $authorId]);
if ((int)$cntStmt->fetchColumn() >= 3) {
    jsonResponse(['ok' => false, 'error' => 'Siz bu archaga allaqachon 3 ta o‘yinchoq osdingiz 🎄'], 429);
}

$posX = max(18.0, min(82.0, $posX));
$posY = max(20.0, min(84.0, $posY));

$authorName = trim((string)$author['first_name']);
if ($authorName === '') {
    $authorName = 'Do‘st';
}

$ins = $pdo->prepare("
    INSERT INTO ornaments (owner_telegram_id, author_telegram_id, author_name, is_anonymous, ornament_type, pos_x, pos_y, message, created_at)
    VALUES (:oid, :aid, :aname, :anon, :otype, :px, :py, :msg, :now)
");
$ins->execute([
    ':oid' => $ownerId,
    ':aid' => $authorId,
    ':aname' => mb_substr($authorName, 0, 128),
    ':anon' => $isAnonymous,
    ':otype' => $type,
    ':px' => $posX,
    ':py' => $posY,
    ':msg' => $message,
    ':now' => date('Y-m-d H:i:s'),
]);

TreeService::invalidate($ownerId);

if ($ownerId !== $authorId) {
    $label = $isAnonymous ? 'Sirli do‘st 🎭' : $authorName;
    Telegram::notifyNewOrnament($pdo, $ownerId, $label, TreeService::emojiFor($type));
}

$tree = TreeService::getTreePayload($pdo, $ownerId, $authorId);
jsonResponse([
    'ok' => true,
    'tree' => $tree,
]);
