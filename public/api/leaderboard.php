<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';

$pdo = Database::pdo();
$ctx = Auth::requireApiUser($pdo);
$tid = (int)$ctx['user']['telegram_id'];

$board = Cache::remember('leaderboard', 60, function () use ($pdo) {
    $topPlayers = $pdo->query("
        SELECT telegram_id, first_name, username, best_score
        FROM users
        WHERE best_score > 0
        ORDER BY best_score DESC, id ASC
        LIMIT 20
    ")->fetchAll();

    $topTrees = $pdo->query("
        SELECT u.telegram_id, u.first_name, u.username, COUNT(o.id) AS ornaments_count
        FROM users u
        INNER JOIN ornaments o ON o.owner_telegram_id = u.telegram_id
        GROUP BY u.telegram_id, u.first_name, u.username, u.id
        ORDER BY ornaments_count DESC, u.id ASC
        LIMIT 20
    ")->fetchAll();

    return [
        'top_players' => $topPlayers,
        'top_trees' => $topTrees,
    ];
});

foreach ($board['top_players'] as &$p) {
    $p['is_me'] = ((int)$p['telegram_id'] === $tid);
    $p['best_score'] = (int)$p['best_score'];
}
unset($p);

foreach ($board['top_trees'] as &$t) {
    $t['is_me'] = ((int)$t['telegram_id'] === $tid);
    $t['ornaments_count'] = (int)$t['ornaments_count'];
}
unset($t);

jsonResponse([
    'ok' => true,
    'top_players' => $board['top_players'],
    'top_trees' => $board['top_trees'],
]);
