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
        ['command' => 'start', 'description' => '🎄 Arçamni oçiş'],
    ],
]);
echo "setMyCommands: " . json_encode($cmds, JSON_UNESCAPED_UNICODE) . PHP_EOL;

$menu = Telegram::call('setChatMenuButton', [
    'menu_button' => [
        'type' => 'web_app',
        'text' => '🎄 Arça',
        'web_app' => ['url' => $appUrl . '/'],
    ],
]);
echo "setChatMenuButton: " . json_encode($menu, JSON_UNESCAPED_UNICODE) . PHP_EOL;

// Branding: display name and the texts shown on the bot profile / empty chat.
$brand = [
    'setMyName' => ['name' => 'Tilakcha — Yangi yil arçasi'],
    'setMyShortDescription' => ['short_description' => '🎄 Yangi yil arçangizni bezating va döstlaringizdan 2027-yil uçun tilaklar yiğing!'],
    'setMyDescription' => ['description' => implode("\n", [
        '🎄 Tilakcha — sizning Yangi yil arçangiz!',
        '',
        '🎁 Öz arçangizni oçing va havolani döstlarga yuboring',
        '✨ Döstlaringiz arçangizga öyinçoq osib, 2027-yil uçun tilak yozadi',
        '🎮 «Sovğa tutiş» öyinida rekord örnating',
        '🔮 Har kuni 2027-yil başoratini oçing',
        '🏆 Reytingda eng çiroyli arçalar bilan bellaşing',
        '',
        '👇 Boşlaş uçun «Boşlaş» tugmasini bosing',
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
