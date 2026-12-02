<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

$tid = !empty($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
$cacheKey = "story_png:{$tid}";
$cachedB64 = Cache::get($cacheKey);

if (is_string($cachedB64) && $cachedB64 !== '') {
    header('Content-Type: image/png');
    header('Cache-Control: public, max-age=300');
    echo base64_decode($cachedB64);
    exit;
}

$name = 'Tilakcha';
$count = 0;
if ($tid > 0) {
    $pdo = Database::pdo();
    $stmt = $pdo->prepare("SELECT first_name FROM users WHERE telegram_id = :tid LIMIT 1");
    $stmt->execute([':tid' => $tid]);
    $row = $stmt->fetch();
    if ($row) {
        $name = $row['first_name'];
    }
    $cStmt = $pdo->prepare("SELECT COUNT(*) FROM ornaments WHERE owner_telegram_id = :tid");
    $cStmt->execute([':tid' => $tid]);
    $count = (int)$cStmt->fetchColumn();
}

$w = 720;
$h = 1280;
$im = imagecreatetruecolor($w, $h);
imagealphablending($im, true);

// Night gradient background
for ($y = 0; $y < $h; $y++) {
    $ratio = $y / $h;
    $r = (int)(7 + $ratio * 10);
    $g = (int)(18 + $ratio * 26);
    $b = (int)(36 + $ratio * 42);
    $col = imagecolorallocate($im, $r, $g, $b);
    imageline($im, 0, $y, $w, $y, $col);
}

$white = imagecolorallocate($im, 248, 250, 252);
$gold = imagecolorallocate($im, 250, 204, 21);
$green1 = imagecolorallocate($im, 34, 197, 94);
$green2 = imagecolorallocate($im, 22, 163, 74);
$green3 = imagecolorallocate($im, 21, 128, 61);
$brown = imagecolorallocate($im, 120, 53, 15);
$red = imagecolorallocate($im, 239, 68, 68);
$snow = imagecolorallocatealpha($im, 255, 255, 255, 65);

// Snowflakes
for ($i = 0; $i < 90; $i++) {
    $sx = ($i * 97 + 43) % $w;
    $sy = ($i * 173 + 29) % $h;
    $sr = 3 + ($i % 6);
    imagefilledellipse($im, $sx, $sy, $sr, $sr, $snow);
}

// Trunk & Pine Tree
imagefilledrectangle($im, 325, 860, 395, 960, $brown);
imagefilledpolygon($im, [360, 520, 120, 870, 600, 870], 3, $green3);
imagefilledpolygon($im, [360, 390, 165, 700, 555, 700], 3, $green2);
imagefilledpolygon($im, [360, 270, 215, 530, 505, 530], 3, $green1);

// Star & Ornaments
imagefilledellipse($im, 360, 255, 56, 56, $gold);
$balls = [[320, 440, $red], [405, 470, $gold], [285, 610, $gold], [430, 630, $red], [250, 790, $red], [365, 760, $gold], [470, 810, $red]];
foreach ($balls as [$bx, $by, $bc]) {
    imagefilledellipse($im, $bx, $by, 34, 34, $bc);
}

// Text labels (built-in font or TTF if available)
$fontPath = '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf';
$asciiName = preg_replace('/[^\x20-\x7E]/u', '', $name) ?: 'Dost';
if (is_file($fontPath)) {
    imagettftext($im, 34, 0, 110, 130, $gold, $fontPath, 'TILAKCHA · 2027');
    imagettftext($im, 28, 0, 110, 185, $white, $fontPath, mb_substr($name, 0, 20) . 'ning Archasi');
    imagettftext($im, 24, 0, 145, 1055, $gold, $fontPath, "Archada {$count} ta o'yinchoq bor!");
    imagettftext($im, 22, 0, 135, 1120, $white, $fontPath, "@TilakchaBot ga kirib tilak yoz!");
} else {
    imagestring($im, 5, 260, 120, 'TILAKCHA 2027', $gold);
    imagestring($im, 5, 220, 160, $asciiName . ' Archasi', $white);
    imagestring($im, 5, 220, 1050, "Ornaments: {$count}", $gold);
    imagestring($im, 5, 220, 1100, '@TilakchaBot', $white);
}

ob_start();
imagepng($im);
$png = ob_get_clean();
imagedestroy($im);

if ($png !== false && $png !== '') {
    Cache::set($cacheKey, base64_encode($png), 300);
}

header('Content-Type: image/png');
header('Cache-Control: public, max-age=300');
echo $png;
