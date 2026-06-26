<?php
// Serve a valid JSON manifest with correct Content-Type so browsers can parse it
header('Content-Type: application/manifest+json; charset=utf-8');
// Cache for a day (adjust as needed)
header('Cache-Control: public, max-age=86400');

$manifest = [
    'name' => 'Happy Sports',
    'short_name' => 'Happy Sports',
    'description' => 'Happy Sports Management System',
    'start_url' => '/sport-management/',
    'display' => 'standalone',
    'background_color' => '#ffffff',
    'theme_color' => '#3498db',
    'icons' => [
        [
            'src' => 'https://i.ibb.co/qLTQ0V5y/image.png',
            'sizes' => '192x192',
            'type' => 'image/svg+xml',
        ],
        [
            'src' => 'https://i.ibb.co/qLTQ0V5y/image.png',
            'sizes' => '512x512',
            'type' => 'image/svg+xml',
        ],
    ],
];

echo json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
exit;

?>