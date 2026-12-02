<?php
declare(strict_types=1);

final class Cache
{
    private static ?Redis $redis = null;
    private static bool $attempted = false;

    public static function client(): ?Redis
    {
        if (self::$attempted) {
            return self::$redis;
        }
        self::$attempted = true;

        if (!class_exists('Redis')) {
            return null;
        }

        try {
            $r = new Redis();
            $host = Env::get('REDIS_HOST', '127.0.0.1');
            $port = (int)Env::get('REDIS_PORT', '6379');
            if (!$r->connect($host, $port, 1.5)) {
                return null;
            }
            $user = Env::get('REDIS_USER', '');
            $pass = Env::get('REDIS_PASS', '');
            if ($pass !== '') {
                $ok = $user !== '' ? $r->auth([$user, $pass]) : $r->auth($pass);
                if (!$ok) {
                    return null;
                }
            }
            $db = (int)Env::get('REDIS_DB', '15');
            $r->select($db);
            self::$redis = $r;
        } catch (Throwable) {
            self::$redis = null;
        }

        return self::$redis;
    }

    private static function k(string $key): string
    {
        return Env::get('REDIS_PREFIX', 'tilakcha:') . $key;
    }

    public static function get(string $key): mixed
    {
        $r = self::client();
        if ($r === null) {
            return null;
        }
        try {
            $raw = $r->get(self::k($key));
            if ($raw === false) {
                return null;
            }
            $decoded = json_decode((string)$raw, true);
            return json_last_error() === JSON_ERROR_NONE ? $decoded : $raw;
        } catch (Throwable) {
            return null;
        }
    }

    public static function set(string $key, mixed $value, int $ttlSeconds = 60): void
    {
        $r = self::client();
        if ($r === null) {
            return;
        }
        try {
            $payload = is_string($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE);
            if ($ttlSeconds > 0) {
                $r->setex(self::k($key), $ttlSeconds, (string)$payload);
            } else {
                $r->set(self::k($key), (string)$payload);
            }
        } catch (Throwable) {
        }
    }

    public static function del(string ...$keys): void
    {
        $r = self::client();
        if ($r === null || empty($keys)) {
            return;
        }
        try {
            $prefixed = array_map(fn($k) => self::k($k), $keys);
            $r->del($prefixed);
        } catch (Throwable) {
        }
    }

    public static function remember(string $key, int $ttlSeconds, callable $resolver): mixed
    {
        $cached = self::get($key);
        if ($cached !== null) {
            return $cached;
        }
        $fresh = $resolver();
        if ($fresh !== null) {
            self::set($key, $fresh, $ttlSeconds);
        }
        return $fresh;
    }

    public static function hitRateLimit(string $bucket, int $limit, int $windowSeconds): bool
    {
        $r = self::client();
        if ($r === null) {
            return false; // fail open if cache unavailable
        }
        try {
            $key = self::k('rl:' . $bucket);
            $count = $r->incr($key);
            if ($count === 1) {
                $r->expire($key, $windowSeconds);
            }
            return $count > $limit;
        } catch (Throwable) {
            return false;
        }
    }
}
