<?php
// Kopieer dit bestand naar config.php en vul je eigen gegevens in.
// config.php staat in .gitignore en komt NOOIT in Git.

return [
    'db' => [
        // In de school-Docker (C:\Docker) heet de MySQL-host 'mysql_db'.
        // Met XAMPP/Laragon zonder Docker: '127.0.0.1'.
        'host'    => 'mysql_db',
        'name'    => 'oudegracht',
        'user'    => 'root',
        'pass'    => 'root',
        'charset' => 'utf8mb4',
    ],
    // Pad naar de webroot-uploads (voor het CMS)
    'upload_dir' => __DIR__ . '/../public/uploads',
    'upload_url' => 'uploads',
    'debug'      => true, // op productie: false
];
