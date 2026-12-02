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
        $username = isset($tgUser['username']) && $tgUser['username'] !== '' ? (string)$tgUser['username'] : null;
        $firstName = trim((string)($tgUser['first_name'] ?? 'Do‘st'));
        if ($firstName === '') {
            $firstName = 'Do‘st';
        }
        $lastName = trim((string)($tgUser['last_name'] ?? ''));
        $now = date('Y-m-d H:i:s');

        $stmt = $pdo->prepare("SELECT * FROM users WHERE telegram_id = :tid LIMIT 1");
        $stmt->execute([':tid' => $tid]);
        $existing = $stmt->fetch();

        if ($existing) {
            $canMsg = $fromBotStart ? 1 : (int)$existing['can_message'];
            $isBlocked = $fromBotStart ? 0 : (int)$existing['is_blocked'];
            $upd = $pdo->prepare("
                UPDATE users
                SET username = :username,
                    first_name = :first_name,
                    last_name = :last_name,
                    can_message = :can_message,
                    is_blocked = :is_blocked,
                    last_seen_at = :now
                WHERE telegram_id = :tid
            ");
            $upd->execute([
                ':username' => $username,
                ':first_name' => $firstName,
                ':last_name' => $lastName,
                ':can_message' => $canMsg,
                ':is_blocked' => $isBlocked,
                ':now' => $now,
                ':tid' => $tid,
            ]);
        } else {
            if ($referredBy === $tid) {
                $referredBy = null;
            }
            $ins = $pdo->prepare("
                INSERT INTO users (telegram_id, username, first_name, last_name, referred_by, can_message, is_blocked, last_seen_at, created_at)
                VALUES (:tid, :username, :first_name, :last_name, :referred_by, :can_message, 0, :now, :created_at)
            ");
            $ins->execute([
                ':tid' => $tid,
                ':username' => $username,
                ':first_name' => $firstName,
                ':last_name' => $lastName,
                ':referred_by' => $referredBy,
                ':can_message' => $fromBotStart ? 1 : 0,
                ':now' => $now,
                ':created_at' => $now,
            ]);
        }

        $stmt->execute([':tid' => $tid]);
        return $stmt->fetch();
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
