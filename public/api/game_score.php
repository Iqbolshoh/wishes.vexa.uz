<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$pdo = Database::pdo();
$ctx = Auth::requireApiUser($pdo);
$user = $ctx['user'];
$tid = (int)$user['telegram_id'];

if (Cache::hitRateLimit("game:{$tid}", 15, 60)) {
    jsonResponse(['ok' => false, 'error' => 'Juda tez sörov yuborildi'], 429);
}

$body = json_decode(file_get_contents('php://input') ?: '', true);
$score = isset($body['score']) ? (int)$body['score'] : 0;
if ($score < 0) {
    $score = 0;
}
if ($score > 3000) {
    $score = 3000;
}

$now = date('Y-m-d H:i:s');
$pdo->prepare("INSERT INTO game_scores (telegram_id, score, played_at) VALUES (:tid, :sc, :now)")
    ->execute([':tid' => $tid, ':sc' => $score, ':now' => $now]);

$prevBest = (int)$user['best_score'];
$bestScore = max($prevBest, $score);
$playsCount = (int)$user['plays_count'] + 1;

// GREATEST() keeps the stored record even when the cached user row is stale.
$pdo->prepare("UPDATE users SET best_score = GREATEST(best_score, :sc), plays_count = plays_count + 1 WHERE telegram_id = :tid")
    ->execute([':sc' => $score, ':tid' => $tid]);

$fresh = $pdo->prepare("SELECT best_score, plays_count FROM users WHERE telegram_id = :tid LIMIT 1");
$fresh->execute([':tid' => $tid]);
$row = $fresh->fetch();
if ($row) {
    $bestScore = (int)$row['best_score'];
    $playsCount = (int)$row['plays_count'];
}

Auth::invalidateUser($tid);
if ($score >= $bestScore && $score > $prevBest) {
    Cache::del('leaderboard');
}
Cache::del('admin_stats');

jsonResponse([
    'ok' => true,
    'score' => $score,
    'best_score' => $bestScore,
    'plays_count' => $playsCount,
    'is_new_record' => $score > $prevBest && $score >= $bestScore,
]);
