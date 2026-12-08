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

    // Automatisch vertalen (CMS > Talen). Kies één dienst; leeg = uit (dan vertaal je met de hand).
    //   'deepl'          gratis account op deepl.com/pro-api, sleutel eindigt op ':fx' (500.000 tekens/maand)
    //   'libretranslate' open source, zelf te draaien in Docker; vul de url in (en eventueel een sleutel)
    //   'demo'           alleen om te testen: zet [DE] voor de Nederlandse tekst, vertaalt niet echt
    'translator' => [
        'provider'           => '',
        'deepl_key'          => '',
        'libretranslate_url' => '',
        'libretranslate_key' => '',
    ],
];
