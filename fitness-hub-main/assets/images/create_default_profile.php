<?php
// Create a 200x200 image
$image = imagecreatetruecolor(200, 200);

// Set background color (light gray)
$bg_color = imagecolorallocate($image, 240, 240, 240);
imagefill($image, 0, 0, $bg_color);

// Set text color (dark gray)
$text_color = imagecolorallocate($image, 120, 120, 120);

// Add text
$text = "PFH";
$font = 5; // Use built-in font
$text_width = imagefontwidth($font) * strlen($text);
$text_height = imagefontheight($font);
$x = (200 - $text_width) / 2;
$y = (200 - $text_height) / 2;
imagestring($image, $font, $x, $y, $text, $text_color);

// Save the image
imagepng($image, 'default-profile.png');

// Free up memory
imagedestroy($image);

echo "Default profile image created successfully!";
?> 