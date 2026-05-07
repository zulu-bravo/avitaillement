<?php
// Routeur pour le serveur intégré PHP (php -S).
// Sert les fichiers statiques tels quels et passe le reste à index.php.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = __DIR__ . $path;
if ($path !== '/' && is_file($file)) {
    return false;
}
require __DIR__ . '/index.php';
