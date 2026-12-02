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
