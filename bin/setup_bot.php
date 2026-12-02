<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/src/bootstrap.php';

Database::pdo();

$appUrl = rtrim(Env::get('APP_URL'), '/');
$secret = Env::get('WEBHOOK_SECRET');

$wh = Telegram::call('setWebhook', [
    'url' => $appUrl . '/webhook.php',
    'secret_token' => $secret,
    'allowed_updates' => ['message', 'callback_query', 'inline_query', 'my_chat_member'],
    'drop_pending_updates' => false,
]);
echo "setWebhook: " . json_encode($wh, JSON_UNESCAPED_UNICODE) . PHP_EOL;

$cmds = Telegram::call('setMyCommands', [
    'commands' => [
        ['command' => 'start', 'description' => '🎄 Archamni ochish'],
    ],
]);
echo "setMyCommands: " . json_encode($cmds, JSON_UNESCAPED_UNICODE) . PHP_EOL;

$menu = Telegram::call('setChatMenuButton', [
    'menu_button' => [
        'type' => 'web_app',
        'text' => '🎄 Archa',
        'web_app' => ['url' => $appUrl . '/'],
    ],
]);
echo "setChatMenuButton: " . json_encode($menu, JSON_UNESCAPED_UNICODE) . PHP_EOL;

// Branding: display name and the texts shown on the bot profile / empty chat.
$brand = [
    'setMyName' => ['name' => 'Tilakcha — Yangi yil archasi'],
    'setMyShortDescription' => ['short_description' => '🎄 Yangi yil archangizni bezating va do‘stlaringizdan 2027-yil uchun tilaklar yig‘ing!'],
    'setMyDescription' => ['description' => implode("\n", [
        '🎄 Tilakcha — sizning Yangi yil archangiz!',
        '',
        '🎁 O‘z archangizni oching va havolani do‘stlarga yuboring',
        '✨ Do‘stlaringiz archangizga o‘yinchoq osib, 2027-yil uchun tilak yozadi',
        '🎮 «Sovg‘a tutish» o‘yinida rekord o‘rnating',
        '🔮 Har kuni 2027-yil bashoratini oching',
        '🏆 Reytingda eng chiroyli archalar bilan bellashing',
        '',
        '👇 Boshlash uchun «Boshlash» tugmasini bosing',
    ])],
];
foreach ($brand as $method => $params) {
    echo "{$method}: " . json_encode(Telegram::call($method, $params), JSON_UNESCAPED_UNICODE) . PHP_EOL;
}

// Profile photo (Bot API setMyProfilePhoto): php bin/setup_bot.php --avatar
if (in_array('--avatar', $argv ?? [], true)) {
    $avatar = APP_ROOT . '/public/assets/bot-avatar.jpg';
    $res = is_file($avatar)
        ? Telegram::call('setMyProfilePhoto', [
            'photo' => json_encode(['type' => 'static', 'photo' => 'attach://avatar']),
            'avatar' => new CURLFile($avatar, 'image/jpeg', 'bot-avatar.jpg'),
        ], true)
        : ['ok' => false, 'description' => 'bot-avatar.jpg missing, run bin/render_brand.sh'];
    echo "setMyProfilePhoto: " . json_encode($res, JSON_UNESCAPED_UNICODE) . PHP_EOL;
}
