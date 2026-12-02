<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';

$pdo = Database::pdo();
$ctx = Auth::requireApiUser($pdo);
$user = $ctx['user'];
$tid = (int)$user['telegram_id'];

$forceCheckSub = !empty($_GET['check_sub']);
$sub = Telegram::checkSubscriptions($pdo, $tid, $forceCheckSub);
if (!$sub['ok']) {
    jsonResponse([
        'ok' => true,
        'subscription_required' => true,
        'missing_channels' => $sub['missing'],
        'me' => [
            'telegram_id' => $tid,
            'first_name' => $user['first_name'],
            'is_admin' => Env::isAdmin($tid),
        ],
    ]);
}

$requestedTree = 0;
if (!empty($_GET['tree']) && ctype_digit((string)$_GET['tree'])) {
    $requestedTree = (int)$_GET['tree'];
} elseif ($ctx['start_param'] !== '' && preg_match('/^(?:tree_|ref_)(\d+)$/', $ctx['start_param'], $m)) {
    $requestedTree = (int)$m[1];
}

$tree = null;
if ($requestedTree > 0) {
    $tree = TreeService::getTreePayload($pdo, $requestedTree, $tid);
}
if ($tree === null) {
    $tree = TreeService::getTreePayload($pdo, $tid, $tid);
}

$banner = Cache::remember('active_banner', 300, function () use ($pdo) {
    $row = $pdo->query("SELECT id, title, subtitle, image_url, target_url, button_text FROM banners WHERE is_active = 1 ORDER BY id DESC LIMIT 1")->fetch();
    return $row ?: false;
});
if ($banner === false) {
    $banner = null;
}

$today = date('Y-m-d');
$todayPrediction = null;
if (($user['last_prediction_date'] ?? '') === $today && !empty($user['last_prediction_text'])) {
    $todayPrediction = [
        'text' => $user['last_prediction_text'],
        'word' => $user['last_prediction_word'] ?: 'Omad',
        'date' => $today,
    ];
}

jsonResponse([
    'ok' => true,
    'subscription_required' => false,
    'bot_username' => Env::get('BOT_USERNAME', 'TilakchaBot'),
    'me' => [
        'telegram_id' => $tid,
        'first_name' => $user['first_name'],
        'username' => $user['username'],
        'best_score' => (int)$user['best_score'],
        'plays_count' => (int)$user['plays_count'],
        'is_admin' => Env::isAdmin($tid),
        'today_prediction' => $todayPrediction,
        'my_share_url' => 'https://t.me/' . Env::get('BOT_USERNAME', 'TilakchaBot') . '?start=tree_' . $tid,
        'story_image_url' => rtrim(Env::get('APP_URL'), '/') . '/story.php?id=' . $tid,
    ],
    'tree' => $tree,
    'ornament_types' => TreeService::ORNAMENTS,
    'banner' => $banner,
]);
