<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

$secret = Env::get('WEBHOOK_SECRET');
$headerSecret = $_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '';
if ($secret !== '' && !hash_equals($secret, (string)$headerSecret)) {
    http_response_code(403);
    echo 'Forbidden';
    exit;
}

$raw = file_get_contents('php://input');
$update = json_decode($raw ?: '', true);
if (!is_array($update)) {
    echo 'OK';
    exit;
}

$pdo = Database::pdo();

function parseStartPayload(string $payload): ?int
{
    $payload = trim($payload);
    if (preg_match('/^(?:tree_|ref_)(\d+)$/', $payload, $m)) {
        return (int)$m[1];
    }
    if (ctype_digit($payload)) {
        return (int)$payload;
    }
    return null;
}

// Handle block/unblock events
if (isset($update['my_chat_member'])) {
    $mcm = $update['my_chat_member'];
    $tid = (int)($mcm['from']['id'] ?? 0);
    $newStatus = $mcm['new_chat_member']['status'] ?? '';
    if ($tid > 0) {
        if ($newStatus === 'kicked') {
            $pdo->prepare("UPDATE users SET is_blocked = 1 WHERE telegram_id = :tid")->execute([':tid' => $tid]);
            Auth::invalidateUser($tid);
        } elseif ($newStatus === 'member') {
            $pdo->prepare("UPDATE users SET is_blocked = 0, can_message = 1 WHERE telegram_id = :tid")->execute([':tid' => $tid]);
            Auth::invalidateUser($tid);
        }
    }
    echo 'OK';
    exit;
}

// Handle Inline Query (tg.switchInlineQuery sharing)
if (isset($update['inline_query'])) {
    $iq = $update['inline_query'];
    $iqId = (string)$iq['id'];
    $from = $iq['from'] ?? [];
    $tid = (int)($from['id'] ?? 0);
    $firstName = trim((string)($from['first_name'] ?? 'Do‘st'));
    if ($firstName === '') {
        $firstName = 'Do‘st';
    }

    if ($tid > 0) {
        Auth::upsertUser($pdo, $from);
    }

    $queryText = trim((string)($iq['query'] ?? ''));
    $targetId = parseStartPayload($queryText) ?? $tid;
    $botUser = Env::get('BOT_USERNAME', 'TilakchaBot');
    $shareUrl = "https://t.me/{$botUser}?start=tree_{$targetId}";

    // Invite card: the owner's name + wish count, shown as a large link preview.
    $owner = ShareCard::owner($targetId);
    $ownerName = $owner && $owner['name'] !== '' ? $owner['name'] : $firstName;
    $count = $owner['count'] ?? 0;
    $inviteUrl = ShareCard::inviteUrl($targetId, $count);
    $safeName = htmlspecialchars($ownerName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $countLine = $count > 0 ? "Archada allaqachon <b>{$count} ta</b> tilak bor." : 'Birinchi tilakni siz yozing!';

    $results = [[
        'type' => 'article',
        'id' => 'tree_' . $targetId . '_' . $count,
        'title' => "{$ownerName}ning Yangi yil archasini ulashish",
        'description' => 'Do‘stingizni archaga o‘yinchoq va tilak osishga taklif qiling!',
        'thumbnail_url' => ShareCard::imageUrl($targetId, $count),
        'thumbnail_width' => 1200,
        'thumbnail_height' => 630,
        'input_message_content' => [
            'message_text' => "🎄 <b>{$safeName}</b> sizni <a href=\"{$inviteUrl}\">Yangi yil archasiga</a> taklif qilmoqda!\n\n✨ {$countLine} O‘yinchoq osib, 2027-yil uchun tilagingizni yozib keting 👇",
            'parse_mode' => 'HTML',
            'link_preview_options' => [
                'url' => $inviteUrl,
                'prefer_large_media' => true,
                'show_above_text' => true,
            ],
        ],
        'reply_markup' => [
            'inline_keyboard' => [[
                [
                    'text' => '🎁 O‘yinchoq osish va tilak yozish',
                    'url' => $shareUrl,
                ],
            ]],
        ],
    ]];

    Telegram::call('answerInlineQuery', [
        'inline_query_id' => $iqId,
        'results' => $results,
        'cache_time' => 10,
        'is_personal' => true,
    ]);
    echo 'OK';
    exit;
}

function sendSubscriptionGate(int $chatId, array $missing, string $payload): void
{
    $buttons = [];
    foreach ($missing as $ch) {
        $buttons[] = [[
            'text' => '📢 ' . $ch['title'],
            'url' => $ch['invite_url'],
        ]];
    }
    $buttons[] = [[
        'text' => '✅ Obuna bo‘ldim, tekshirish',
        'callback_data' => 'check_sub:' . $payload,
    ]];

    $text = "🎄 <b>Tilakcha</b> ga xush kelibsiz!\n\n"
          . "Davom etish uchun quyidagi homiy kanallarga obuna bo‘ling va <b>Tekshirish</b> tugmasini bosing 👇";

    Telegram::sendMessage($chatId, $text, ['inline_keyboard' => $buttons]);
}

function sendWelcomeWebApp(PDO $pdo, int $chatId, array $user, string $payload): void
{
    $treeOwnerId = parseStartPayload($payload);
    $viewerId = (int)$user['telegram_id'];

    if ($treeOwnerId !== null && $treeOwnerId > 0 && $treeOwnerId !== $viewerId) {
        $stmt = $pdo->prepare("SELECT first_name FROM users WHERE telegram_id = :tid LIMIT 1");
        $stmt->execute([':tid' => $treeOwnerId]);
        $owner = $stmt->fetch();
        if ($owner) {
            $ownerName = htmlspecialchars($owner['first_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $text = "🎄 <b>{$ownerName}</b> sizni o‘z Yangi yil archasiga taklif qildi!\n\n"
                  . "✨ Archaga o‘yinchoq osib, 2027-yil uchun chiroyli tilak yozib keting.\n"
                  . "🎁 Shuningdek, o‘zingiz ham archa yaratib do‘stlaringizga tarqatishingiz mumkin!";

            $markup = [
                'inline_keyboard' => [
                    [[
                        'text' => "🎄 {$owner['first_name']}ning archasini ochish",
                        'web_app' => ['url' => Telegram::webAppUrl($treeOwnerId)],
                    ]],
                    [[
                        'text' => '✨ O‘z archamni ochish',
                        'web_app' => ['url' => Telegram::webAppUrl()],
                    ]],
                ],
            ];
            Telegram::sendMessage($chatId, $text, $markup);
            return;
        }
    }

    $name = htmlspecialchars($user['first_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $text = "🎄 <b>Yangi yilingiz bilan, {$name}!</b>\n\n"
          . "Bu yerda siz:\n"
          . "✨ O‘zingizning Yangi yil archangizni bezatasiz\n"
          . "🎁 Do‘stlaringizdan o‘yinchoq va tilaklar yig‘asiz\n"
          . "🎮 <b>Sovg‘a tutish</b> mini-o‘yinini o‘ynaysiz\n"
          . "🔮 2027-yil uchun maxsus bashorat olasiz\n\n"
          . "Boshlash uchun pastdagi tugmani bosing 👇";

    $markup = [
        'inline_keyboard' => [[
            [
                'text' => '🎄 Archamni ochish',
                'web_app' => ['url' => Telegram::webAppUrl()],
            ],
        ]],
    ];
    Telegram::sendMessage($chatId, $text, $markup);
}

// Handle callback query (subscription verification)
if (isset($update['callback_query'])) {
    $cq = $update['callback_query'];
    $cqId = $cq['id'];
    $from = $cq['from'] ?? [];
    $chatId = (int)($cq['message']['chat']['id'] ?? ($from['id'] ?? 0));
    $messageId = (int)($cq['message']['message_id'] ?? 0);
    $data = (string)($cq['data'] ?? '');

    if (str_starts_with($data, 'check_sub:') && !empty($from['id'])) {
        $payload = substr($data, strlen('check_sub:'));
        $tid = (int)$from['id'];
        $user = Auth::upsertUser($pdo, $from, parseStartPayload($payload), true);
        $sub = Telegram::checkSubscriptions($pdo, $tid, true);

        if (!$sub['ok']) {
            Telegram::call('answerCallbackQuery', [
                'callback_query_id' => $cqId,
                'text' => 'Hali barcha kanallarga obuna bo‘lmadingiz ❌',
                'show_alert' => true,
            ]);
        } else {
            Telegram::call('answerCallbackQuery', [
                'callback_query_id' => $cqId,
                'text' => 'Tasdiqlandi! ✅',
            ]);
            if ($messageId > 0) {
                Telegram::call('deleteMessage', [
                    'chat_id' => $chatId,
                    'message_id' => $messageId,
                ]);
            }
            sendWelcomeWebApp($pdo, $chatId, $user, $payload);
        }
    }
    echo 'OK';
    exit;
}

// Handle messages (only /start is active; any other text opens Web App button)
if (isset($update['message'])) {
    $msg = $update['message'];
    $chat = $msg['chat'] ?? [];
    if (($chat['type'] ?? '') !== 'private') {
        echo 'OK';
        exit;
    }

    $from = $msg['from'] ?? [];
    $chatId = (int)($chat['id'] ?? 0);
    if ($chatId <= 0 || empty($from['id'])) {
        echo 'OK';
        exit;
    }

    $text = trim((string)($msg['text'] ?? ''));
    $payload = '';
    if (preg_match('/^\/start(?:\s+(.+))?$/u', $text, $m)) {
        $payload = trim($m[1] ?? '');
    }

    $refId = parseStartPayload($payload);
    $user = Auth::upsertUser($pdo, $from, $refId, true);

    $sub = Telegram::checkSubscriptions($pdo, (int)$from['id']);
    if (!$sub['ok']) {
        sendSubscriptionGate($chatId, $sub['missing'], $payload);
        echo 'OK';
        exit;
    }

    if (str_starts_with($text, '/start')) {
        sendWelcomeWebApp($pdo, $chatId, $user, $payload);
    } else {
        Telegram::sendMessage($chatId, "🎄 Barcha imkoniyatlar Web App ichida! Ochish uchun tugmani bosing 👇", [
            'inline_keyboard' => [[
                [
                    'text' => '🎄 Tilakcha Web App ni ochish',
                    'web_app' => ['url' => Telegram::webAppUrl()],
                ],
            ]],
        ]);
    }
}

echo 'OK';
