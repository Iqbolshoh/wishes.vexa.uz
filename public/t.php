<?php
declare(strict_types=1);

/*
 * Public invite page /t/{id}. Telegram (and other) link previews read its
 * OpenGraph tags and show the personal invite card; people are forwarded
 * straight to the bot deep link that opens this tree.
 */
require_once dirname(__DIR__) . '/src/bootstrap.php';

$tid = !empty($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
$owner = ShareCard::owner($tid);
$bot = Env::get('BOT_USERNAME', 'TilakchaBot');
$base = rtrim(Env::get('APP_URL', 'https://tilakcha.vexa.uz'), '/');
$e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

if ($owner) {
    $name = ShareCard::displayName($owner['name']);
    $deepLink = "https://t.me/{$bot}?start=tree_{$tid}";
    $title = "{$name} sizni Yangi yil archasiga taklif qilmoqda!";
    $desc = $owner['count'] > 0
        ? "Archada {$owner['count']} ta tilak bor. O‘yinchoq osib, 2027-yil uchun tilagingizni yozib keting."
        : 'Birinchi bo‘lib o‘yinchoq osib, 2027-yil uchun tilagingizni yozib keting.';
    $image = ShareCard::imageUrl($tid, $owner['count']);
    $url = ShareCard::inviteUrl($tid, $owner['count']);
} else {
    $deepLink = "https://t.me/{$bot}";
    $title = 'Tilakcha — Yangi Yil Archasi';
    $desc = 'Archangizni bezating, do‘stlaringizdan 2027-yil uchun samimiy tilaklar yig‘ing.';
    $image = "{$base}/assets/og-cover.png";
    $url = "{$base}/";
}
header('Cache-Control: public, max-age=300');
?><!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= $e($title) ?></title>
    <meta name="description" content="<?= $e($desc) ?>">
    <meta name="theme-color" content="#071a31">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Tilakcha">
    <meta property="og:locale" content="uz_UZ">
    <meta property="og:title" content="<?= $e($title) ?>">
    <meta property="og:description" content="<?= $e($desc) ?>">
    <meta property="og:url" content="<?= $e($url) ?>">
    <meta property="og:image" content="<?= $e($image) ?>">
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="<?= $e($title) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= $e($title) ?>">
    <meta name="twitter:description" content="<?= $e($desc) ?>">
    <meta name="twitter:image" content="<?= $e($image) ?>">
    <link rel="icon" href="/favicon.ico" sizes="48x48">
    <link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
    <style>
        html, body { margin: 0; min-height: 100%; }
        body {
            display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 24px; box-sizing: border-box;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; color: #f1f5f9; text-align: center;
            background: radial-gradient(120% 60% at 50% -10%, rgba(56,189,248,.18), transparent 60%), linear-gradient(180deg, #0c2a4a, #071a31 45%, #040d1a);
        }
        .card { max-width: 420px; width: 100%; }
        img.cover { width: 100%; border-radius: 18px; box-shadow: 0 18px 40px rgba(0,0,0,.45); }
        h1 { font-size: 20px; line-height: 1.3; margin: 20px 0 8px; }
        p { color: #94a3b8; margin: 0 0 20px; line-height: 1.5; }
        a.btn {
            display: inline-flex; align-items: center; justify-content: center; min-height: 50px; padding: 0 26px; border-radius: 16px;
            color: #fff; font-weight: 800; text-decoration: none; background: linear-gradient(135deg, #f87171, #ef4444 40%, #b91c1c);
            box-shadow: 0 8px 22px rgba(239,68,68,.38);
        }
    </style>
</head>
<body>
    <div class="card">
        <img class="cover" src="<?= $e($image) ?>" alt="" width="1200" height="630">
        <h1><?= $e($title) ?></h1>
        <p><?= $e($desc) ?></p>
        <a class="btn" href="<?= $e($deepLink) ?>">Telegram’da ochish</a>
    </div>
    <script>setTimeout(function () { location.replace(<?= json_encode($deepLink) ?>); }, 600);</script>
</body>
</html>
