<?php
declare(strict_types=1);

// Personal card images: invite (og:image of /t/{id}) and New Year greeting (?t=greet).
require_once dirname(__DIR__) . '/src/bootstrap.php';

$tid = !empty($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
$owner = ShareCard::owner($tid);
$kind = ($_GET['t'] ?? '') === 'greet' ? 'greet' : 'invite';
$file = $owner ? ShareCard::path($tid, $owner['name'], $owner['count'], $kind) : null;

if ($file === null) {
    header('Location: /assets/og-cover.png', true, 302);
    exit;
}

header('Content-Type: image/jpeg');
header('Content-Length: ' . filesize($file));
header('Cache-Control: public, max-age=86400');
readfile($file);
