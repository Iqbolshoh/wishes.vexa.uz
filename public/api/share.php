<?php
declare(strict_types=1);

/*
 * Prepares a card message (photo + caption + buttons) that the Mini App sends
 * through Telegram.WebApp.shareMessage() to any chat, group or channel.
 * POST {kind: "greet"|"invite", owner_id?: int} -> {ok, id}
 */
require_once dirname(__DIR__, 2) . '/src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$pdo = Database::pdo();
$ctx = Auth::requireApiUser($pdo);
$user = $ctx['user'];
$tid = (int)$user['telegram_id'];

if (Cache::hitRateLimit("share:{$tid}", 20, 60)) {
    jsonResponse(['ok' => false, 'error' => 'Juda tez, biroz kuting'], 429);
}

$body = json_decode(file_get_contents('php://input') ?: '', true);
$kind = (is_array($body) && ($body['kind'] ?? '') === 'invite') ? 'invite' : 'greet';
$sender = ['id' => $tid, 'name' => (string)$user['first_name']];

$owner = null;
if ($kind === 'invite') {
    $ownerId = (int)($body['owner_id'] ?? $tid) ?: $tid;
    $info = ShareCard::owner($ownerId);
    if ($info === null) {
        jsonResponse(['ok' => false, 'error' => 'Bunday archa mavjud emas'], 404);
    }
    $owner = ['id' => $ownerId, 'name' => $info['name'], 'count' => $info['count']];
    // Render now so Telegram finds the image ready when the message is sent.
    ShareCard::path($ownerId, $info['name'], $info['count']);
} else {
    ShareCard::path($tid, $sender['name'], 0, 'greet');
}

$res = Telegram::call('savePreparedInlineMessage', [
    'user_id' => $tid,
    'result' => ShareCard::inlinePhoto($kind, $sender, $owner),
    'allow_user_chats' => true,
    'allow_group_chats' => true,
    'allow_channel_chats' => true,
]);

if (empty($res['ok']) || empty($res['result']['id'])) {
    jsonResponse(['ok' => false, 'error' => 'Ulashishni tayyorlab bo‘lmadi'], 502);
}

jsonResponse(['ok' => true, 'id' => $res['result']['id']]);
