<?php
declare(strict_types=1);

final class TreeService
{
    public const ORNAMENTS = [
        'star'      => ['emoji' => '⭐', 'label' => 'Oltin yulduz'],
        'ball_red'  => ['emoji' => '🔴', 'label' => 'Qizil shar'],
        'ball_gold' => ['emoji' => '🟡', 'label' => 'Oltin shar'],
        'ball_blue' => ['emoji' => '🔵', 'label' => 'Moviy shar'],
        'bell'      => ['emoji' => '🔔', 'label' => 'Qo‘ng‘iroqcha'],
        'gift'      => ['emoji' => '🎁', 'label' => 'Sovg‘a'],
        'santa'     => ['emoji' => '🎅', 'label' => 'Qorbobo'],
        'snowman'   => ['emoji' => '⛄', 'label' => 'Qorboboy'],
        'candy'     => ['emoji' => '🍭', 'label' => 'Shirinlik'],
        'mandarin'  => ['emoji' => '🍊', 'label' => 'Mandarin'],
        'snowflake' => ['emoji' => '❄️', 'label' => 'Qor parchasi'],
        'angel'     => ['emoji' => '🎀', 'label' => 'Bayram tasmasi'],
    ];

    public static function levelInfo(int $count): array
    {
        if ($count >= 30) {
            return ['level' => 4, 'title' => 'Afsonaviy Qirollik Archasi', 'next_at' => null];
        }
        if ($count >= 15) {
            return ['level' => 3, 'title' => 'Yorqin Bayram Archasi', 'next_at' => 30];
        }
        if ($count >= 5) {
            return ['level' => 2, 'title' => 'Bezatilgan Archa', 'next_at' => 15];
        }
        return ['level' => 1, 'title' => 'Yangi Archa', 'next_at' => 5];
    }

    public static function emojiFor(string $type): string
    {
        return self::ORNAMENTS[$type]['emoji'] ?? '🎄';
    }

    public static function getTreePayload(PDO $pdo, int $ownerTelegramId, int $viewerTelegramId): ?array
    {
        $stmt = $pdo->prepare("SELECT telegram_id, username, first_name, best_score, created_at FROM users WHERE telegram_id = :tid LIMIT 1");
        $stmt->execute([':tid' => $ownerTelegramId]);
        $owner = $stmt->fetch();
        if (!$owner) {
            return null;
        }

        $oStmt = $pdo->prepare("
            SELECT id, owner_telegram_id, author_telegram_id, author_name, is_anonymous, ornament_type, pos_x, pos_y, message, created_at
            FROM ornaments
            WHERE owner_telegram_id = :tid
            ORDER BY id DESC
            LIMIT 80
        ");
        $oStmt->execute([':tid' => $ownerTelegramId]);
        $rows = $oStmt->fetchAll();

        $isOwner = ($ownerTelegramId === $viewerTelegramId);
        $items = [];
        foreach ($rows as $r) {
            $isAnon = (int)$r['is_anonymous'] === 1;
            $displayAuthor = $isAnon ? 'Sirli do‘st 🎭' : $r['author_name'];
            $items[] = [
                'id' => (int)$r['id'],
                'author_name' => $displayAuthor,
                'is_anonymous' => $isAnon,
                'is_mine' => ((int)$r['author_telegram_id'] === $viewerTelegramId),
                'ornament_type' => $r['ornament_type'],
                'emoji' => self::emojiFor($r['ornament_type']),
                'pos_x' => (float)$r['pos_x'],
                'pos_y' => (float)$r['pos_y'],
                'message' => $r['message'],
                'created_at' => $r['created_at'],
            ];
        }

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM ornaments WHERE owner_telegram_id = :tid");
        $countStmt->execute([':tid' => $ownerTelegramId]);
        $totalCount = (int)$countStmt->fetchColumn();

        return [
            'owner' => [
                'telegram_id' => (int)$owner['telegram_id'],
                'first_name' => $owner['first_name'],
                'username' => $owner['username'],
                'is_self' => $isOwner,
            ],
            'total_ornaments' => $totalCount,
            'level' => self::levelInfo($totalCount),
            'ornaments' => $items,
            'share_url' => 'https://t.me/' . Env::get('BOT_USERNAME', 'TilakchaBot') . '?start=tree_' . $owner['telegram_id'],
        ];
    }
}
