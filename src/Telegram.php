<?php
declare(strict_types=1);

final class Telegram
{
    public static function call(string $method, array $params = [], bool $multipart = false): array
    {
        $token = Env::get('BOT_TOKEN');
        if ($token === '') {
            return ['ok' => false, 'description' => 'BOT_TOKEN missing'];
        }

        $url = "https://api.telegram.org/bot{$token}/{$method}";
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 20,
        ]);

        if ($multipart) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $params);
        } else {
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($params, JSON_UNESCAPED_UNICODE));
        }

        $body = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            return ['ok' => false, 'description' => $err ?: 'cURL error'];
        }

        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            return ['ok' => false, 'description' => 'Invalid JSON from Telegram'];
        }
        return $decoded;
    }

    public static function sendMessage(int|string $chatId, string $text, ?array $replyMarkup = null, string $parseMode = 'HTML'): array
    {
        $params = [
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => $parseMode,
            'disable_web_page_preview' => true,
        ];
        if ($replyMarkup !== null) {
            $params['reply_markup'] = $replyMarkup;
        }
        return self::call('sendMessage', $params);
    }

    public static function sendMedia(int|string $chatId, string $mediaType, string $mediaPath, string $caption, ?array $replyMarkup = null): array
    {
        $isUrl = str_starts_with($mediaPath, 'http://') || str_starts_with($mediaPath, 'https://');
        $field = $mediaType === 'video' ? 'video' : 'photo';
        $method = $mediaType === 'video' ? 'sendVideo' : 'sendPhoto';

        if (!$isUrl && is_file($mediaPath)) {
            $params = [
                'chat_id' => (string)$chatId,
                'caption' => $caption,
                'parse_mode' => 'HTML',
                $field => new CURLFile($mediaPath),
            ];
            if ($replyMarkup !== null) {
                $params['reply_markup'] = json_encode($replyMarkup, JSON_UNESCAPED_UNICODE);
            }
            return self::call($method, $params, true);
        }

        $params = [
            'chat_id' => $chatId,
            'caption' => $caption,
            'parse_mode' => 'HTML',
            $field => $mediaPath,
        ];
        if ($replyMarkup !== null) {
            $params['reply_markup'] = $replyMarkup;
        }
        return self::call($method, $params);
    }

    public static function activeSponsorChannels(PDO $pdo): array
    {
        return Cache::remember('sponsor_channels', 300, function () use ($pdo) {
            return $pdo->query("SELECT id, chat_id, title, invite_url FROM sponsor_channels WHERE is_active = 1 ORDER BY id ASC")->fetchAll();
        });
    }

    public static function checkSubscriptions(PDO $pdo, int $telegramId, bool $forceFresh = false): array
    {
        $channels = self::activeSponsorChannels($pdo);
        if (empty($channels)) {
            return ['ok' => true, 'missing' => []];
        }

        if (!$forceFresh && Cache::get("sub_ok:{$telegramId}") === '1') {
            return ['ok' => true, 'missing' => []];
        }

        $missing = [];
        foreach ($channels as $ch) {
            $res = self::call('getChatMember', [
                'chat_id' => $ch['chat_id'],
                'user_id' => $telegramId,
            ]);
            if (empty($res['ok'])) {
                $desc = strtolower((string)($res['description'] ?? ''));
                if (str_contains($desc, 'user not found')) {
                    $missing[] = $ch;
                }
                continue;
            }
            $status = $res['result']['status'] ?? 'left';
            if (!in_array($status, ['member', 'administrator', 'creator', 'restricted'], true)) {
                $missing[] = $ch;
            }
        }

        if (empty($missing)) {
            Cache::set("sub_ok:{$telegramId}", '1', 180);
            return ['ok' => true, 'missing' => []];
        }

        Cache::del("sub_ok:{$telegramId}");
        return ['ok' => false, 'missing' => $missing];
    }

    public static function webAppUrl(?int $treeOwnerId = null): string
    {
        $base = rtrim(Env::get('APP_URL', 'https://tilakcha.vexa.uz'), '/');
        if ($treeOwnerId !== null && $treeOwnerId > 0) {
            return $base . '/?tree=' . $treeOwnerId;
        }
        return $base . '/';
    }

    public static function notifyNewOrnament(PDO $pdo, int $ownerTelegramId, string $authorLabel, string $ornamentEmoji): void
    {
        $stmt = $pdo->prepare("SELECT can_message, is_blocked FROM users WHERE telegram_id = :tid LIMIT 1");
        $stmt->execute([':tid' => $ownerTelegramId]);
        $owner = $stmt->fetch();

        if (!$owner || (int)$owner['can_message'] !== 1 || (int)$owner['is_blocked'] === 1) {
            return;
        }

        $safeName = htmlspecialchars($authorLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $text = "✨ <b>Archangezga yangi o‘yinchoq osildi!</b>\n\n"
              . "{$ornamentEmoji} Kimdan: <b>{$safeName}</b>\n"
              . "Tilakni o‘qish uchun archangizni oching 👇";

        $markup = [
            'inline_keyboard' => [[
                [
                    'text' => '🎄 Archamni ochish',
                    'web_app' => ['url' => self::webAppUrl($ownerTelegramId)],
                ],
            ]],
        ];

        $res = self::sendMessage($ownerTelegramId, $text, $markup);
        if (empty($res['ok']) && (int)($res['error_code'] ?? 0) === 403) {
            $pdo->prepare("UPDATE users SET is_blocked = 1 WHERE telegram_id = :tid")->execute([':tid' => $ownerTelegramId]);
            Auth::invalidateUser($ownerTelegramId);
        }
    }
}
