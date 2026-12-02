<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/src/bootstrap.php';

// Ensure database schema is initialized
Database::pdo();

$appUrl = rtrim(Env::get('APP_URL'), '/');
$secret = Env::get('WEBHOOK_SECRET');

$wh = Telegram::call('setWebhook', [
    'url' => $appUrl . '/webhook.php',
    'secret_token' => $secret,
    'allowed_updates' => ['message', 'callback_query', 'my_chat_member'],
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
