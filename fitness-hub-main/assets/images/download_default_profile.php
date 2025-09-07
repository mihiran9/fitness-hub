<?php
$url = 'https://via.placeholder.com/200x200.png?text=PFH';
$image = file_get_contents($url);
file_put_contents('default-profile.png', $image);
echo "Default profile image downloaded successfully!";
?> 