<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';

$pdo = Database::pdo();
$ctx = Auth::requireAdmin($pdo);
$adminId = (int)$ctx['user']['telegram_id'];

$action = $_GET['action'] ?? ($_POST['action'] ?? '');
$jsonBody = null;
if ($action === '' && str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
    $jsonBody = json_decode(file_get_contents('php://input') ?: '', true);
    if (is_array($jsonBody)) {
        $action = (string)($jsonBody['action'] ?? '');
    }
}
$input = $jsonBody ?? $_POST;

if ($action === 'stats') {
    $stats = Cache::remember('admin_stats', 30, function () use ($pdo) {
        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));

        return [
            'total_users' => (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
            'today_users' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE created_at >= '{$today} 00:00:00'")->fetchColumn(),
            'yesterday_users' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE created_at >= '{$yesterday} 00:00:00' AND created_at < '{$today} 00:00:00'")->fetchColumn(),
            'reachable_users' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE can_message = 1 AND is_blocked = 0")->fetchColumn(),
            'blocked_users' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE is_blocked = 1")->fetchColumn(),
            'total_ornaments' => (int)$pdo->query("SELECT COUNT(*) FROM ornaments")->fetchColumn(),
            'total_games' => (int)$pdo->query("SELECT COUNT(*) FROM game_scores")->fetchColumn(),
        ];
    });

    $channels = $pdo->query("SELECT * FROM sponsor_channels ORDER BY id DESC")->fetchAll();
    $banners = $pdo->query("SELECT * FROM banners ORDER BY id DESC")->fetchAll();
    $broadcasts = $pdo->query("SELECT * FROM broadcasts ORDER BY id DESC LIMIT 10")->fetchAll();

    jsonResponse([
        'ok' => true,
        'stats' => $stats,
        'channels' => $channels,
        'banners' => $banners,
        'broadcasts' => $broadcasts,
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'error' => 'Method not allowed'], 405);
}

function handleUpload(string $field, array $allowedExts): ?array
{
    if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $f = $_FILES[$field];
    if (($f['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        jsonResponse(['ok' => false, 'error' => 'Fayl yuklaşda xato (kod: ' . $f['error'] . ')'], 400);
    }
    if (($f['size'] ?? 0) > 25 * 1024 * 1024) {
        jsonResponse(['ok' => false, 'error' => 'Fayl hajmi 25 MB dan oşmasligi kerak'], 400);
    }
    $ext = strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts, true)) {
        jsonResponse(['ok' => false, 'error' => 'Ruxsat etilmagan fayl turi: .' . $ext], 400);
    }
    $fileName = date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
    $dest = APP_ROOT . '/public/uploads/' . $fileName;
    if (!move_uploaded_file($f['tmp_name'], $dest)) {
        jsonResponse(['ok' => false, 'error' => 'Faylni saqlab bölmadi'], 500);
    }
    $isVideo = in_array($ext, ['mp4', 'mov', 'webm'], true);
    return [
        'path' => $dest,
        'url' => rtrim(Env::get('APP_URL'), '/') . '/uploads/' . $fileName,
        'type' => $isVideo ? 'video' : 'photo',
    ];
}

/** Only http(s) links may reach a button or the Web App banner (no javascript: or data:). */
function safeUrl(string $url, string $field, int $maxLen = 512): string
{
    $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
    if (mb_strlen($url) > $maxLen || !in_array($scheme, ['http', 'https'], true) || filter_var($url, FILTER_VALIDATE_URL) === false) {
        jsonResponse(['ok' => false, 'error' => "{$field}: faqat https:// bilan boşlanadigan havola ({$maxLen} belgigaça)"], 400);
    }
    return $url;
}

function limitText(string $value, int $maxLen, string $field): string
{
    if (mb_strlen($value) > $maxLen) {
        jsonResponse(['ok' => false, 'error' => "{$field} {$maxLen} belgidan oşmasligi kerak"], 400);
    }
    return $value;
}

switch ($action) {
    case 'add_channel':
        $chatId = trim((string)($input['chat_id'] ?? ''));
        $title = trim((string)($input['title'] ?? ''));
        $inviteUrl = trim((string)($input['invite_url'] ?? ''));
        if ($chatId === '' || $title === '' || $inviteUrl === '') {
            jsonResponse(['ok' => false, 'error' => 'Barça maydonlarni töldiring'], 400);
        }
        limitText($chatId, 128, 'Kanal ID');
        limitText($title, 160, 'Nomi');
        safeUrl($inviteUrl, 'Taklif havolasi');
        $stmt = $pdo->prepare("
            INSERT INTO sponsor_channels (chat_id, title, invite_url, is_active, created_at)
            VALUES (:cid, :title, :url, 1, :now)
            ON DUPLICATE KEY UPDATE title = VALUES(title), invite_url = VALUES(invite_url), is_active = 1
        ");
        $stmt->execute([
            ':cid' => $chatId,
            ':title' => $title,
            ':url' => $inviteUrl,
            ':now' => date('Y-m-d H:i:s'),
        ]);
        Cache::del('sponsor_channels');
        jsonResponse(['ok' => true]);

    case 'toggle_channel':
        $id = (int)($input['id'] ?? 0);
        $pdo->prepare("UPDATE sponsor_channels SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id")
            ->execute([':id' => $id]);
        Cache::del('sponsor_channels');
        jsonResponse(['ok' => true]);

    case 'delete_channel':
        $id = (int)($input['id'] ?? 0);
        $pdo->prepare("DELETE FROM sponsor_channels WHERE id = :id")->execute([':id' => $id]);
        Cache::del('sponsor_channels');
        jsonResponse(['ok' => true]);

    case 'save_banner':
        $title = trim((string)($input['title'] ?? ''));
        $subtitle = trim((string)($input['subtitle'] ?? ''));
        $targetUrl = trim((string)($input['target_url'] ?? ''));
        $buttonText = trim((string)($input['button_text'] ?? 'Oçiş'));
        if ($title === '' || $targetUrl === '') {
            jsonResponse(['ok' => false, 'error' => 'Sarlavha va havolani kiriting'], 400);
        }
        limitText($title, 160, 'Sarlavha');
        limitText($subtitle, 255, 'Izoh');
        limitText($buttonText, 64, 'Tugma matni');
        safeUrl($targetUrl, 'Havola');
        $imageUrl = trim((string)($input['image_url'] ?? ''));
        if ($imageUrl !== '') {
            safeUrl($imageUrl, 'Rasm havolasi');
        }
        $upload = handleUpload('image', ['jpg', 'jpeg', 'png', 'webp', 'gif']);
        $imageUrl = $upload['url'] ?? ($imageUrl ?: null);

        // Swap the active banner atomically: a failed insert keeps the old one on.
        $pdo->beginTransaction();
        $pdo->exec("UPDATE banners SET is_active = 0");
        $pdo->prepare("
            INSERT INTO banners (title, subtitle, image_url, target_url, button_text, is_active, created_at)
            VALUES (:t, :s, :img, :url, :btn, 1, :now)
        ")->execute([
            ':t' => $title,
            ':s' => $subtitle,
            ':img' => $imageUrl,
            ':url' => $targetUrl,
            ':btn' => $buttonText ?: 'Oçiş',
            ':now' => date('Y-m-d H:i:s'),
        ]);
        $pdo->commit();
        Cache::del('active_banner');
        jsonResponse(['ok' => true]);

    case 'toggle_banner':
        $id = (int)($input['id'] ?? 0);
        $pdo->prepare("UPDATE banners SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id")
            ->execute([':id' => $id]);
        Cache::del('active_banner');
        jsonResponse(['ok' => true]);

    case 'delete_banner':
        $id = (int)($input['id'] ?? 0);
        $pdo->prepare("DELETE FROM banners WHERE id = :id")->execute([':id' => $id]);
        Cache::del('active_banner');
        jsonResponse(['ok' => true]);

    case 'create_broadcast':
        $messageText = trim((string)($input['message_text'] ?? ''));
        $buttonText = trim((string)($input['button_text'] ?? ''));
        $buttonUrl = trim((string)($input['button_url'] ?? ''));
        $mode = trim((string)($input['mode'] ?? 'test'));

        // Telegram caps a media caption at 1024 characters and a text message at 4096.
        $hasMedia = !empty($_FILES['media']['name']);
        limitText($messageText, $hasMedia ? 1024 : 4096, 'Xabar matni');
        limitText($buttonText, 64, 'Tugma matni');
        if ($buttonUrl !== '') {
            safeUrl($buttonUrl, 'Tugma havolasi');
        }

        $upload = handleUpload('media', ['jpg', 'jpeg', 'png', 'webp', 'gif', 'mp4']);
        $mediaType = $upload['type'] ?? 'none';
        $mediaPath = $upload['path'] ?? null;

        if ($messageText === '' && $mediaType === 'none') {
            jsonResponse(['ok' => false, 'error' => 'Matn yoki media fayl kiriting'], 400);
        }

        $markup = null;
        if ($buttonText !== '' && $buttonUrl !== '') {
            $markup = [
                'inline_keyboard' => [[[
                    'text' => $buttonText,
                    'url' => $buttonUrl,
                ]]],
            ];
        }

        if ($mode === 'test') {
            $res = $mediaType === 'none'
                ? Telegram::sendMessage($adminId, $messageText, $markup)
                : Telegram::sendMedia($adminId, $mediaType, $mediaPath, $messageText, $markup);
            if (empty($res['ok'])) {
                jsonResponse(['ok' => false, 'error' => 'Test yuborişda xato: ' . ($res['description'] ?? 'Noma‘lum')], 400);
            }
            jsonResponse(['ok' => true, 'test_sent' => true]);
        }

        $runningCount = (int)$pdo->query("SELECT COUNT(*) FROM broadcasts WHERE status IN ('pending', 'running')")->fetchColumn();
        if ($runningCount > 0) {
            jsonResponse(['ok' => false, 'error' => 'Hozir boşqa rassilka ketmoqda. Avval uning tugaşini kuting yoki töxtating.'], 409);
        }

        $totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE can_message = 1 AND is_blocked = 0")->fetchColumn();
        if ($totalUsers === 0) {
            jsonResponse(['ok' => false, 'error' => 'Yuboriş uçun faol foydalanuvçi topilmadi'], 400);
        }

        $pdo->prepare("
            INSERT INTO broadcasts (admin_telegram_id, message_text, media_type, media_path, button_text, button_url, status, total_users, created_at)
            VALUES (:aid, :txt, :mtype, :mpath, :bt, :bu, 'pending', :total, :now)
        ")->execute([
            ':aid' => $adminId,
            ':txt' => $messageText,
            ':mtype' => $mediaType,
            ':mpath' => $mediaPath,
            ':bt' => $buttonText ?: null,
            ':bu' => $buttonUrl ?: null,
            ':total' => $totalUsers,
            ':now' => date('Y-m-d H:i:s'),
        ]);

        $broadcastId = (int)$pdo->lastInsertId();
        $workerScript = APP_ROOT . '/bin/broadcast_worker.php';
        $logFile = APP_ROOT . '/storage/logs/broadcast.log';
        $cmd = 'nohup php ' . escapeshellarg($workerScript) . ' ' . $broadcastId . ' >> ' . escapeshellarg($logFile) . ' 2>&1 &';
        exec($cmd);

        jsonResponse(['ok' => true, 'broadcast_id' => $broadcastId]);

    case 'cancel_broadcast':
        $id = (int)($input['id'] ?? 0);
        $pdo->prepare("UPDATE broadcasts SET status = 'cancelled', finished_at = :now WHERE id = :id AND status IN ('pending', 'running')")
            ->execute([':now' => date('Y-m-d H:i:s'), ':id' => $id]);
        jsonResponse(['ok' => true]);

    default:
        jsonResponse(['ok' => false, 'error' => 'Noma‘lum amal'], 400);
}
