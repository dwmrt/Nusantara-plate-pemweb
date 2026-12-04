<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

init_session();

// Hindari karakter ambigu (0, O, 1, I, L) agar kode mudah dibaca manusia.
$alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
$maxIndex = strlen($alphabet) - 1;
$code = '';

for ($i = 0; $i < 5; $i++) {
    $code .= $alphabet[random_int(0, $maxIndex)];
}

$_SESSION['register_captcha'] = $code;

header('Content-Type: image/svg+xml; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$width = 188;
$height = 56;

$lines = '';
for ($i = 0; $i < 4; $i++) {
    $x1 = random_int(4, 30);
    $y1 = random_int(8, $height - 8);
    $cx = random_int(60, 128);
    $cy = random_int(6, $height - 6);
    $x2 = random_int($width - 30, $width - 4);
    $y2 = random_int(8, $height - 8);
    $lines .= sprintf(
        '<path d="M%d %d Q%d %d %d %d" stroke="#B85D3B" stroke-opacity="0.28" stroke-width="1.4" fill="none"/>',
        $x1,
        $y1,
        $cx,
        $cy,
        $x2,
        $y2
    );
}

$chars = '';
$startX = 24;
$stepX = 31;
for ($i = 0; $i < strlen($code); $i++) {
    $x = $startX + ($i * $stepX) + random_int(-3, 3);
    $y = random_int(36, 42);
    $rotate = random_int(-14, 14);
    $char = htmlspecialchars($code[$i], ENT_QUOTES, 'UTF-8');
    $chars .= sprintf(
        '<text x="%d" y="%d" transform="rotate(%d %d %d)" font-family="Georgia, serif" font-size="27" font-weight="700" fill="#1C2536">%s</text>',
        $x,
        $y,
        $rotate,
        $x,
        $y,
        $char
    );
}

echo '<?xml version="1.0" encoding="UTF-8"?>';
echo sprintf(
    '<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d" viewBox="0 0 %d %d">'
    . '<rect width="100%%" height="100%%" rx="6" fill="#F1EDE5"/>'
    . '%s%s'
    . '</svg>',
    $width,
    $height,
    $width,
    $height,
    $lines,
    $chars
);
