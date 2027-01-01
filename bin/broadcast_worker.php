<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/src/bootstrap.php';

$pdo = Database::pdo();
$broadcastId = isset($argv[1]) && ctype_digit((string)$argv[1]) ? (int)$argv[1] : 0;

if ($broadcastId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM broadcasts WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $broadcastId]);
    $job = $stmt->fetch();
} else {
    $job = $pdo->query("SELECT * FROM broadcasts WHERE status = 'pending' ORDER BY id ASC LIMIT 1")->fetch();
}

if (!$job || !in_array($job['status'], ['pending', 'running'], true)) {
    exit(0);
}

$jobId = (int)$job['id'];
$pdo->prepare("UPDATE broadcasts SET status = 'running' WHERE id = :id")->execute([':id' => $jobId]);

$markup = null;
if (!empty($job['button_text']) && !empty($job['button_url'])) {
    $markup = [
        'inline_keyboard' => [[[
            'text' => $job['button_text'],
            'url' => $job['button_url'],
        ]]],
    ];
}

$sent = (int)$job['sent_count'];
$blocked = (int)$job['blocked_count'];
$failed = (int)$job['failed_count'];
$lastId = (int)$job['last_user_id'];
$mediaType = (string)$job['media_type'];
$mediaPath = (string)($job['media_path'] ?? '');
$text = (string)$job['message_text'];
$adminId = (int)$job['admin_telegram_id'];

$cachedFileId = null;

while (true) {
    $statusCheck = $pdo->prepare("SELECT status FROM broadcasts WHERE id = :id");
    $statusCheck->execute([':id' => $jobId]);
    if ($statusCheck->fetchColumn() === 'cancelled') {
        break;
    }

    $batchStmt = $pdo->prepare("
        SELECT id, telegram_id
        FROM users
        WHERE id > :last_id AND can_message = 1 AND is_blocked = 0
        ORDER BY id ASC
        LIMIT 100
    ");
    $batchStmt->execute([':last_id' => $lastId]);
    $users = $batchStmt->fetchAll();

    if (empty($users)) {
        $pdo->prepare("
            UPDATE broadcasts
            SET status = 'completed', sent_count = :s, blocked_count = :b, failed_count = :f, last_user_id = :lid, finished_at = :now
            WHERE id = :id
        ")->execute([
            ':s' => $sent,
            ':b' => $blocked,
            ':f' => $failed,
            ':lid' => $lastId,
            ':now' => date('Y-m-d H:i:s'),
            ':id' => $jobId,
        ]);
        break;
    }

    foreach ($users as $u) {
        $lastId = (int)$u['id'];
        $tid = (int)$u['telegram_id'];

        $attempts = 0;
        do {
            $attempts++;
            if ($mediaType === 'none') {
                $res = Telegram::sendMessage($tid, $text, $markup);
            } else {
                $source = $cachedFileId ?: $mediaPath;
                $res = Telegram::sendMedia($tid, $mediaType, $source, $text, $markup);
                if (!empty($res['ok']) && $cachedFileId === null) {
                    if ($mediaType === 'photo' && !empty($res['result']['photo'])) {
                        $photos = $res['result']['photo'];
                        $cachedFileId = end($photos)['file_id'] ?? null;
                    } elseif ($mediaType === 'video' && !empty($res['result']['video']['file_id'])) {
                        $cachedFileId = $res['result']['video']['file_id'];
                    }
                }
            }

            if (!empty($res['ok'])) {
                $sent++;
                break;
            }

            $code = (int)($res['error_code'] ?? 0);
            if ($code === 429) {
                if ($attempts >= 3) {
                    // Still rate-limited after the last retry: count it, do not skip silently.
                    $failed++;
                    break;
                }
                $retry = (int)($res['parameters']['retry_after'] ?? 3);
                sleep(min(30, max(1, $retry)));
                continue;
            }
            if ($code === 403 || str_contains(strtolower((string)($res['description'] ?? '')), 'blocked')) {
                $blocked++;
                $pdo->prepare("UPDATE users SET is_blocked = 1 WHERE telegram_id = :tid")->execute([':tid' => $tid]);
                Auth::invalidateUser($tid);
                break;
            }
            $failed++;
            break;
        } while ($attempts < 3);

        usleep(38000); // ~26 messages/sec
    }

    $pdo->prepare("
        UPDATE broadcasts
        SET sent_count = :s, blocked_count = :b, failed_count = :f, last_user_id = :lid
        WHERE id = :id
    ")->execute([
        ':s' => $sent,
        ':b' => $blocked,
        ':f' => $failed,
        ':lid' => $lastId,
        ':id' => $jobId,
    ]);
}

Cache::del('admin_stats');

$finalStatus = $pdo->query("SELECT status FROM broadcasts WHERE id = {$jobId}")->fetchColumn();
if ($adminId > 0) {
    $summary = "📢 <b>Rassilka yakunlandi (#{$jobId})</b>\n\n"
             . "Holat: <b>{$finalStatus}</b>\n"
             . "✅ Yuborildi: <b>{$sent}</b>\n"
             . "🚫 Bloklagan: <b>{$blocked}</b>\n"
             . "⚠️ Xato: <b>{$failed}</b>";
    Telegram::sendMessage($adminId, $summary);
}
