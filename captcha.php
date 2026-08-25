<?php
session_start();
header('Content-Type: image/png');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

$captcha = $_SESSION['captcha'] ?? 'ABCD';
$width = 120;
$height = 40;

$image = imagecreatetruecolor($width, $height);

// Background
$bg = imagecolorallocate($image, 240, 243, 248);
imagefill($image, 0, 0, $bg);

// Noise lines
for ($i = 0; $i < 5; $i++) {
    $line_color = imagecolorallocate($image, mt_rand(150, 200), mt_rand(150, 200), mt_rand(150, 200));
    imageline($image, mt_rand(0, $width), mt_rand(0, $height), mt_rand(0, $width), mt_rand(0, $height), $line_color);
}

// Noise dots
for ($i = 0; $i < 60; $i++) {
    $dot_color = imagecolorallocate($image, mt_rand(150, 220), mt_rand(150, 220), mt_rand(150, 220));
    imagesetpixel($image, mt_rand(0, $width), mt_rand(0, $height), $dot_color);
}

// Text
$text_color = imagecolorallocate($image, mt_rand(50, 100), mt_rand(50, 100), mt_rand(50, 100));
$font_size = 5;
$x = 12;
for ($i = 0; $i < strlen($captcha); $i++) {
    $char = $captcha[$i];
    $y = mt_rand($height / 2 - 6, $height / 2 + 6);
    imagestring($image, $font_size, $x, $y, $char, $text_color);
    $x += 22;
}

imagepng($image);
imagedestroy($image);
