<?php
require_once 'config.php';

$new_password = 'admin123';
$hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

try {
    $s = db()->prepare("UPDATE users SET password_hash = ? WHERE username = 'admin'");
    $s->execute([$hashed_password]);
    
    echo "<h1>Success!</h1>";
    echo "Ang bagong hash ay: <code>" . $hashed_password . "</code><br><br>";
    echo "Na-update na ang database. <a href='login.php'>Subukan mo na mag-login dito.</a>";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>