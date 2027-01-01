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
    $firstName = trim((string)($from['first_name'] ?? 'Döst'));
    if ($firstName === '') {
        $firstName = 'Döst';
    }

    if ($tid > 0) {
        Auth::upsertUser($pdo, $from);
    }

    $queryText = trim((string)($iq['query'] ?? ''));
    $targetId = parseStartPayload($queryText) ?? $tid;

    // Photo cards with buttons: a New Year greeting from the sender and an
    // invite to the (sender's or requested) tree. "tree_<id>" puts the invite first.
    $info = ShareCard::owner($targetId);
    $owner = [
        'id' => $targetId,
        'name' => $info && $info['name'] !== '' ? $info['name'] : $firstName,
        'count' => $info['count'] ?? 0,
    ];
    $sender = ['id' => $tid, 'name' => $firstName];
    // Pre-render the cards so Telegram can fetch them instantly.
    ShareCard::path($tid, $firstName, 0, 'greet');
    ShareCard::path($targetId, $owner['name'], $owner['count']);
    $greet = ShareCard::inlinePhoto('greet', $sender);
    $invite = ShareCard::inlinePhoto('invite', $sender, $owner);
    $results = str_starts_with($queryText, 'tree_') ? [$invite, $greet] : [$greet, $invite];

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
    // callback_data is limited to 64 bytes: keep only a valid tree payload.
    $treeId = parseStartPayload($payload);
    $buttons[] = [[
        'text' => '✅ Obuna böldim, tekşiriş',
        'callback_data' => 'check_sub:' . ($treeId !== null ? 'tree_' . $treeId : ''),
    ]];

    $text = "🎄 <b>Tilakcha</b> ga xuş kelibsiz!\n\n"
          . "Davom etiş uçun quyidagi homiy kanallarga obuna böling va <b>Tekşiriş</b> tugmasini bosing 👇";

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
            $text = "🎄 <b>{$ownerName}</b> sizni öz Yangi yil arçasiga taklif qildi!\n\n"
                  . "✨ Arçaga öyinçoq osib, 2027-yil uçun çiroyli tilak yozib keting.\n"
                  . "🎁 Şuningdek, özingiz ham arça yaratib döstlaringizga tarqatişingiz mumkin!";

            $markup = [
                'inline_keyboard' => [
                    [[
                        'text' => "🎄 {$owner['first_name']}ning arçasini oçiş",
                        'web_app' => ['url' => Telegram::webAppUrl($treeOwnerId)],
                    ]],
                    [[
                        'text' => '✨ Öz arçamni oçiş',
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
          . "✨ Özingizning Yangi yil arçangizni bezatasiz\n"
          . "🎁 Döstlaringizdan öyinçoq va tilaklar yiğasiz\n"
          . "🎮 <b>Sovğa tutiş</b> mini-öyinini öynaysiz\n"
          . "🔮 2027-yil uçun maxsus başorat olasiz\n\n"
          . "Boşlaş uçun pastdagi tugmani bosing 👇";

    $markup = [
        'inline_keyboard' => [[
            [
                'text' => '🎄 Arçamni oçiş',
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
                'text' => 'Hali barça kanallarga obuna bölmadingiz ❌',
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
        Telegram::sendMessage($chatId, "🎄 Barça imkoniyatlar Web App içida! Oçiş uçun tugmani bosing 👇", [
            'inline_keyboard' => [[
                [
                    'text' => '🎄 Tilakcha Web App ni oçiş',
                    'web_app' => ['url' => Telegram::webAppUrl()],
                ],
            ]],
        ]);
    }
}

echo 'OK';
