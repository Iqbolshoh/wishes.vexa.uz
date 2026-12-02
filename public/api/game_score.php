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

$bestScore = max((int)$user['best_score'], $score);
$playsCount = (int)$user['plays_count'] + 1;

$pdo->prepare("UPDATE users SET best_score = :best, plays_count = :plays WHERE telegram_id = :tid")
    ->execute([':best' => $bestScore, ':plays' => $playsCount, ':tid' => $tid]);

jsonResponse([
    'ok' => true,
    'score' => $score,
    'best_score' => $bestScore,
    'plays_count' => $playsCount,
    'is_new_record' => $score > (int)$user['best_score'],
]);
