<?php
declare(strict_types=1);

/*
 * Telegram Story card (720x1280).
 * The illustrated background is pre-rendered from design/story-bg.html
 * (bin/render_brand.sh); here we only draw the dynamic text on top of it:
 * the owner's name and the number of wishes on the tree.
 */

require_once dirname(__DIR__) . '/src/bootstrap.php';

$tid = !empty($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
$cacheKey = "story_png:{$tid}";
$cachedB64 = Cache::get($cacheKey);

if (is_string($cachedB64) && $cachedB64 !== '') {
    header('Content-Type: image/jpeg');
    header('Cache-Control: public, max-age=300');
    echo base64_decode($cachedB64);
    exit;
}

$name = '';
$count = 0;
if ($tid > 0) {
    $pdo = Database::pdo();
    $stmt = $pdo->prepare("SELECT first_name FROM users WHERE telegram_id = :tid LIMIT 1");
    $stmt->execute([':tid' => $tid]);
    $row = $stmt->fetch();
    if ($row && trim((string)$row['first_name']) !== '') {
        $name = trim((string)$row['first_name']);
    }
    $cStmt = $pdo->prepare("SELECT COUNT(*) FROM ornaments WHERE owner_telegram_id = :tid");
    $cStmt->execute([':tid' => $tid]);
    $count = (int)$cStmt->fetchColumn();
}

$assets = APP_ROOT . '/src/assets';
$fontBold = $assets . '/fonts/Inter-ExtraBold.otf';
$fontSemi = $assets . '/fonts/Inter-SemiBold.otf';
if (!is_file($fontBold)) {
    $fontBold = APP_ROOT . '/src/DejaVuSans-Bold.ttf';
}
if (!is_file($fontSemi)) {
    $fontSemi = $fontBold;
}

$im = @imagecreatefrompng($assets . '/story-bg.png');
if ($im === false) {
    $im = imagecreatetruecolor(720, 1280);
    imagefill($im, 0, 0, imagecolorallocate($im, 8, 32, 59));
}
imagealphablending($im, true);
imagesavealpha($im, false);
$w = imagesx($im);

$white = imagecolorallocate($im, 248, 250, 252);
$gold = imagecolorallocate($im, 253, 224, 138);
$shadow = imagecolorallocatealpha($im, 0, 0, 0, 80);

/** Width of a TTF string in pixels. */
$textWidth = static function (float $size, string $font, string $text): int {
    $box = imagettfbbox($size, 0, $font, $text);
    return $box === false ? 0 : (int)abs($box[2] - $box[0]);
};

// Emoji and other symbols the font cannot draw would render as boxes.
$cleanName = trim((string)preg_replace('/[^\p{Latin}\p{Cyrillic}\p{Greek}\p{M}\p{N}\s\'‘’.\-]/u', '', $name));
if ($cleanName === '') {
    $cleanName = 'Mening';
}
if (mb_strlen($cleanName) > 22) {
    $cleanName = rtrim(mb_substr($cleanName, 0, 21)) . '…';
}
$title = $cleanName === 'Mening' ? $cleanName : $cleanName . 'ning';

// Owner name: auto-fit inside the frame (max 600px wide).
$size = 56.0;
while ($size > 26 && $textWidth($size, $fontBold, $title) > 600) {
    $size -= 2;
}
$tw = $textWidth($size, $fontBold, $title);
$x = (int)(($w - $tw) / 2);
imagettftext($im, $size, 0, $x + 2, 262 + 3, $shadow, $fontBold, $title);
imagettftext($im, $size, 0, $x, 262, $gold, $fontBold, $title);

// Wish counter inside the pre-drawn pill (centre y ≈ 1014).
$parts = [
    ['Archada ', $white],
    [number_format($count, 0, '.', ' ') . ' ta tilak', $gold],
    [' bor', $white],
];
$pillSize = 28.0;
$total = 0;
foreach ($parts as [$text]) {
    $total += $textWidth($pillSize, $fontSemi, $text);
}
$x = (int)(($w - $total) / 2);
foreach ($parts as [$text, $color]) {
    imagettftext($im, $pillSize, 0, $x, 1025, $color, $fontSemi, $text);
    $x += $textWidth($pillSize, $fontSemi, $text);
}

ob_start();
imagejpeg($im, null, 90);
$img = ob_get_clean();
imagedestroy($im);

if ($img !== false && $img !== '') {
    Cache::set($cacheKey, base64_encode($img), 300);
}

header('Content-Type: image/jpeg');
header('Cache-Control: public, max-age=300');
echo $img;
