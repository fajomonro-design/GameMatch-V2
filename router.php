<?php
// Routeur du serveur PHP local. À lancer depuis la racine du projet.
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$assets = [
    '/style.css' => 'text/css; charset=utf-8',
    '/app.js' => 'application/javascript; charset=utf-8',
    '/icon.svg' => 'image/svg+xml',
    '/manifest.webmanifest' => 'application/manifest+json',
];
if (isset($assets[$path])) {
    $file = __DIR__ . '/public' . $path;
    if (!is_file($file)) {
        http_response_code(404);
        exit('Fichier introuvable.');
    }
    header('Content-Type: ' . $assets[$path]);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-cache');
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') {
        readfile($file);
    }
    return true;
}
if ($path !== '/' && $path !== '/api/index.php') {
    http_response_code(404);
    exit('Page introuvable.');
}
require __DIR__ . '/api/index.php';
