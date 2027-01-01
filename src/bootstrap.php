<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
date_default_timezone_set('Asia/Tashkent');

require_once APP_ROOT . '/src/Env.php';
Env::load(APP_ROOT . '/.env');

require_once APP_ROOT . '/src/Cache.php';
require_once APP_ROOT . '/src/Database.php';
require_once APP_ROOT . '/src/Telegram.php';
require_once APP_ROOT . '/src/Auth.php';
require_once APP_ROOT . '/src/TreeService.php';
require_once APP_ROOT . '/src/Predictions.php';
require_once APP_ROOT . '/src/ShareCard.php';

// Never show PHP errors or stack traces to users; log them and answer with a
// short generic message instead (JSON for the API, plain text elsewhere).
ini_set('display_errors', '0');
set_exception_handler(static function (Throwable $e): void {
    error_log('[tilakcha] ' . $e::class . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $e->getMessage() . PHP_EOL);
        exit(1);
    }
    if (!headers_sent()) {
        http_response_code(500);
        header('Cache-Control: no-store');
    }
    $uri = (string)($_SERVER['REQUEST_URI'] ?? '');
    if (str_starts_with($uri, '/api/')) {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode(['ok' => false, 'error' => 'Serverda xatolik yuz berdi, birozdan keyin qayta urinib köring.'], JSON_UNESCAPED_UNICODE);
        return;
    }
    echo 'Server error';
});
