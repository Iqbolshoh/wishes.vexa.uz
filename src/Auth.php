<?php
declare(strict_types=1);

final class Auth
{
    public static function verifyInitData(string $initData): ?array
    {
        if ($initData === '') {
            return null;
        }

        parse_str($initData, $data);
        if (!is_array($data) || empty($data['hash'])) {
            return null;
        }

        $hash = (string)$data['hash'];
        unset($data['hash']);

        $authDate = isset($data['auth_date']) ? (int)$data['auth_date'] : 0;
        if ($authDate <= 0 || (time() - $authDate) > 86400) {
            return null;
        }

        ksort($data);
        $pairs = [];
        foreach ($data as $key => $val) {
            $pairs[] = $key . '=' . $val;
        }
        $dataCheckString = implode("\n", $pairs);

        $botToken = Env::get('BOT_TOKEN');
        $secretKey = hash_hmac('sha256', $botToken, 'WebAppData', true);
        $expectedHash = hash_hmac('sha256', $dataCheckString, $secretKey);

        if (!hash_equals($expectedHash, $hash)) {
            return null;
        }

        $user = null;
        if (!empty($data['user'])) {
            $decoded = json_decode((string)$data['user'], true);
            if (is_array($decoded) && !empty($decoded['id'])) {
                $user = $decoded;
            }
        }

        if ($user === null) {
            return null;
        }

        return [
            'user' => $user,
            'start_param' => isset($data['start_param']) ? (string)$data['start_param'] : '',
        ];
    }

    public static function upsertUser(PDO $pdo, array $tgUser, ?int $referredBy = null, bool $fromBotStart = false): array
    {
        $tid = (int)$tgUser['id'];
        $username = isset($tgUser['username']) && $tgUser['username'] !== '' ? mb_substr((string)$tgUser['username'], 0, 64) : null;
        $firstName = trim((string)($tgUser['first_name'] ?? 'Do‘st'));
        if ($firstName === '') {
            $firstName = 'Do‘st';
        }
        $firstName = mb_substr($firstName, 0, 128);
        $lastName = mb_substr(trim((string)($tgUser['last_name'] ?? '')), 0, 128);

        // Fast path: if cached recently and not from /start, avoid unnecessary DB write
        if (!$fromBotStart) {
            $cached = Cache::get("user:{$tid}");
            if (is_array($cached) && ($cached['first_name'] ?? '') === $firstName && ($cached['username'] ?? null) === $username) {
                return $cached;
            }
        }

        if ($referredBy === $tid) {
            $referredBy = null;
        }

        $now = date('Y-m-d H:i:s');
        $canMsg = $fromBotStart ? 1 : 0;

        $sql = "
            INSERT INTO users (telegram_id, username, first_name, last_name, referred_by, can_message, is_blocked, last_seen_at, created_at)
            VALUES (:tid, :username, :first_name, :last_name, :referred_by, :can_message, 0, :now1, :now2)
            ON DUPLICATE KEY UPDATE
                username = VALUES(username),
                first_name = VALUES(first_name),
                last_name = VALUES(last_name),
                can_message = IF(:from_start_1 = 1, 1, can_message),
                is_blocked = IF(:from_start_2 = 1, 0, is_blocked),
                last_seen_at = VALUES(last_seen_at)
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':tid' => $tid,
            ':username' => $username,
            ':first_name' => $firstName,
            ':last_name' => $lastName,
            ':referred_by' => $referredBy,
            ':can_message' => $canMsg,
            ':now1' => $now,
            ':now2' => $now,
            ':from_start_1' => $fromBotStart ? 1 : 0,
            ':from_start_2' => $fromBotStart ? 1 : 0,
        ]);

        $sel = $pdo->prepare("SELECT * FROM users WHERE telegram_id = :tid LIMIT 1");
        $sel->execute([':tid' => $tid]);
        $row = $sel->fetch();

        if ($row) {
            Cache::set("user:{$tid}", $row, 120);
        }
        return $row;
    }

    public static function invalidateUser(int $tid): void
    {
        Cache::del("user:{$tid}");
    }

    public static function requireApiUser(PDO $pdo): array
    {
        $initData = $_SERVER['HTTP_X_TELEGRAM_INIT_DATA'] ?? ($_POST['initData'] ?? '');
        $verified = self::verifyInitData((string)$initData);
        if ($verified === null) {
            jsonResponse(['ok' => false, 'error' => 'Telegram orqali qayta kiring (initData yaroqsiz).'], 401);
        }

        $user = self::upsertUser($pdo, $verified['user']);
        return [
            'user' => $user,
            'start_param' => $verified['start_param'],
        ];
    }

    public static function requireAdmin(PDO $pdo): array
    {
        $ctx = self::requireApiUser($pdo);
        if (!Env::isAdmin((int)$ctx['user']['telegram_id'])) {
            jsonResponse(['ok' => false, 'error' => 'Ruxsat yo‘q'], 403);
        }
        return $ctx;
    }
}

function jsonResponse(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}
