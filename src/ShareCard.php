<?php
declare(strict_types=1);

/**
 * Personal invite card (1200x630 JPEG) used as og:image of /t/{id}, so a shared
 * invite link shows "<Name> sizni Yangi yil archasiga taklif qilmoqda" + wish
 * count in the Telegram link preview. Background is pre-rendered from
 * design/og-share-bg.html (bin/render_brand.sh); cards are cached as files.
 */
final class ShareCard
{
    private const CACHE_DIR = '/storage/og';

    /** @return array{name: string, count: int}|null */
    public static function owner(int $tid): ?array
    {
        if ($tid <= 0) {
            return null;
        }
        $pdo = Database::pdo();
        $stmt = $pdo->prepare("SELECT first_name FROM users WHERE telegram_id = :tid LIMIT 1");
        $stmt->execute([':tid' => $tid]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $cStmt = $pdo->prepare("SELECT COUNT(*) FROM ornaments WHERE owner_telegram_id = :tid");
        $cStmt->execute([':tid' => $tid]);

        return ['name' => trim((string)$row['first_name']), 'count' => (int)$cStmt->fetchColumn()];
    }

    /** Public invite URL whose preview shows the personal card. */
    public static function inviteUrl(int $tid, int $count): string
    {
        $base = rtrim(Env::get('APP_URL', 'https://tilakcha.vexa.uz'), '/');
        return "{$base}/t/{$tid}?n={$count}";
    }

    public static function imageUrl(int $tid, int $count): string
    {
        $base = rtrim(Env::get('APP_URL', 'https://tilakcha.vexa.uz'), '/');
        return "{$base}/og.php?id={$tid}&n={$count}";
    }

    /**
     * InlineQueryResultPhoto for chats/groups: card image + caption + buttons.
     * Used by api/share.php (savePreparedInlineMessage) and webhook inline mode.
     *
     * @param array{id: int, name: string} $sender  who is sharing
     * @param array{id: int, name: string, count: int}|null $owner  tree being shared (invite)
     */
    public static function inlinePhoto(string $kind, array $sender, ?array $owner = null): array
    {
        $bot = Env::get('BOT_USERNAME', 'TilakchaBot');
        $e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $senderName = trim($sender['name']) !== '' ? trim($sender['name']) : 'Do‘stingiz';

        if ($kind === 'greet') {
            $img = self::greetingUrl($sender['id'], $senderName);
            $caption = "🎄 <b>{$e($senderName)}</b> sizni Yangi yil bilan tabriklaydi!\n\n"
                . "✨ 2027-yil sizga baxt, sog‘lik va omad olib kelsin!\n"
                . "🎁 Javob tilagingizni uning archasiga o‘yinchoq osib yozing 👇";
            $keyboard = [
                [['text' => '🎁 Javob tilak yozish', 'url' => "https://t.me/{$bot}?start=tree_{$sender['id']}"]],
                [['text' => '🎄 O‘z archamni ochish', 'url' => "https://t.me/{$bot}"]],
            ];
            $title = 'Yangi yil tabrigi yuborish';
            $desc = "{$senderName} nomidan tabrik kartochkasi";
            $id = "greet_{$sender['id']}";
        } else {
            $owner ??= ['id' => $sender['id'], 'name' => $senderName, 'count' => 0];
            $ownerName = trim($owner['name']) !== '' ? trim($owner['name']) : $senderName;
            $count = (int)$owner['count'];
            $img = self::imageUrl($owner['id'], $count);
            $countLine = $count > 0 ? "Archada allaqachon <b>{$count} ta</b> tilak bor." : 'Birinchi tilakni siz yozing!';
            $caption = "🎄 <b>{$e($ownerName)}</b> sizni Yangi yil archasiga taklif qilmoqda!\n\n"
                . "✨ {$countLine}\n"
                . "🎁 O‘yinchoq osib, 2027-yil uchun tilagingizni yozib keting 👇";
            $keyboard = [
                [['text' => '🎁 O‘yinchoq osish va tilak yozish', 'url' => "https://t.me/{$bot}?start=tree_{$owner['id']}"]],
            ];
            $title = "{$ownerName}ning archasiga taklif";
            $desc = 'Archaga o‘yinchoq va tilak osishga chaqirish';
            $id = "tree_{$owner['id']}_{$count}";
        }

        return [
            'type' => 'photo',
            'id' => $id,
            'photo_url' => $img,
            'thumbnail_url' => $img,
            'photo_width' => 1200,
            'photo_height' => 630,
            'title' => $title,
            'description' => $desc,
            'caption' => $caption,
            'parse_mode' => 'HTML',
            'reply_markup' => ['inline_keyboard' => $keyboard],
        ];
    }

    /** Name limited to scripts the bundled Inter font can draw. */
    public static function displayName(string $name): string
    {
        $clean = trim((string)preg_replace('/[^\p{Latin}\p{Cyrillic}\p{Greek}\p{M}\p{N}\s\'‘’.\-]/u', '', $name));
        if ($clean === '') {
            return 'Do‘stingiz';
        }
        if (mb_strlen($clean) > 22) {
            $clean = rtrim(mb_substr($clean, 0, 21)) . '…';
        }
        return $clean;
    }

    public static function greetingUrl(int $tid, string $name): string
    {
        $base = rtrim(Env::get('APP_URL', 'https://tilakcha.vexa.uz'), '/');
        return "{$base}/og.php?t=greet&id={$tid}&n=" . self::nameKey($name);
    }

    /** Short stable key so a renamed user gets a fresh greeting card URL. */
    public static function nameKey(string $name): string
    {
        return substr(hash('crc32b', $name), 0, 8);
    }

    /**
     * Path of the cached JPEG, rendering it when missing.
     * $kind: 'invite' (owner name + wish count) or 'greet' (sender name).
     */
    public static function path(int $tid, string $name, int $count, string $kind = 'invite'): ?string
    {
        $dir = APP_ROOT . self::CACHE_DIR;
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return null;
        }
        $prefix = $kind === 'greet' ? "greet-{$tid}-" : "{$tid}-";
        $file = $dir . '/' . $prefix . ($kind === 'greet' ? self::nameKey($name) : (string)$count) . '.jpg';
        if (is_file($file)) {
            return $file;
        }
        $jpeg = self::render($name, $count, $kind);
        if ($jpeg === null) {
            return null;
        }
        foreach (glob("{$dir}/{$prefix}*.jpg") ?: [] as $old) {
            @unlink($old);
        }
        $tmp = $file . '.' . getmypid() . '.tmp';
        if (@file_put_contents($tmp, $jpeg) === false || !@rename($tmp, $file)) {
            @unlink($tmp);
            return null;
        }
        return $file;
    }

    public static function render(string $name, int $count, string $kind = 'invite'): ?string
    {
        $assets = APP_ROOT . '/src/assets';
        $fontBold = $assets . '/fonts/Inter-ExtraBold.otf';
        $fontSemi = $assets . '/fonts/Inter-SemiBold.otf';
        $im = @imagecreatefrompng($assets . ($kind === 'greet' ? '/og-greet-bg.png' : '/og-share-bg.png'));
        if ($im === false || !is_file($fontBold)) {
            return null;
        }
        imagealphablending($im, true);

        $white = imagecolorallocate($im, 248, 250, 252);
        $gold = imagecolorallocate($im, 253, 224, 138);
        $shadow = imagecolorallocatealpha($im, 0, 0, 0, 80);

        // Owner name, auto-fit into the left column (x 84..720).
        $title = self::displayName($name);
        $size = 78.0;
        while ($size > 34 && self::width($size, $fontBold, $title) > 636) {
            $size -= 2;
        }
        imagettftext($im, $size, 0, 86, 241, $shadow, $fontBold, $title);
        imagettftext($im, $size, 0, 84, 238, $gold, $fontBold, $title);

        if ($kind === 'greet') {
            return self::jpeg($im);
        }

        // Wish counter inside the pill (x 84..524, centre y 450).
        $parts = $count > 0
            ? [['Archada ', $white], [number_format($count, 0, '.', ' ') . ' ta tilak', $gold], [' bor', $white]]
            : [['Birinchi tilakni ', $white], ['siz', $gold], [' yozing!', $white]];
        $pill = 26.0;
        $total = 0;
        foreach ($parts as [$text]) {
            $total += self::width($pill, $fontSemi, $text);
        }
        $x = (int)(84 + (440 - $total) / 2);
        foreach ($parts as [$text, $color]) {
            imagettftext($im, $pill, 0, $x, 460, $color, $fontSemi, $text);
            $x += self::width($pill, $fontSemi, $text);
        }

        return self::jpeg($im);
    }

    private static function jpeg(\GdImage $im): ?string
    {
        ob_start();
        imagejpeg($im, null, 88);
        $jpeg = ob_get_clean();
        imagedestroy($im);

        return is_string($jpeg) && $jpeg !== '' ? $jpeg : null;
    }

    private static function width(float $size, string $font, string $text): int
    {
        $box = imagettfbbox($size, 0, $font, $text);
        return $box === false ? 0 : (int)abs($box[2] - $box[0]);
    }
}
