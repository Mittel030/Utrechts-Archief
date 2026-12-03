<?php
// Talen die je in het CMS kunt toevoegen: code => [naam in de taal zelf, naam in het Nederlands].
// Dit zijn de talen die DeepL kan vertalen (LibreTranslate kent ze vrijwel allemaal ook).
// Een taal erbij die hier niet staat? Voeg hem toe met zijn ISO 639-1-code.
declare(strict_types=1);

const LANGUAGE_LIST = [
    'ar' => ['العربية', 'Arabisch'],
    'bg' => ['Български', 'Bulgaars'],
    'cs' => ['Čeština', 'Tsjechisch'],
    'da' => ['Dansk', 'Deens'],
    'de' => ['Deutsch', 'Duits'],
    'el' => ['Ελληνικά', 'Grieks'],
    'en' => ['English', 'Engels'],
    'es' => ['Español', 'Spaans'],
    'et' => ['Eesti', 'Ests'],
    'fi' => ['Suomi', 'Fins'],
    'fr' => ['Français', 'Frans'],
    'hu' => ['Magyar', 'Hongaars'],
    'id' => ['Bahasa Indonesia', 'Indonesisch'],
    'it' => ['Italiano', 'Italiaans'],
    'ja' => ['日本語', 'Japans'],
    'ko' => ['한국어', 'Koreaans'],
    'lt' => ['Lietuvių', 'Litouws'],
    'lv' => ['Latviešu', 'Lets'],
    'nb' => ['Norsk', 'Noors'],
    'pl' => ['Polski', 'Pools'],
    'pt' => ['Português', 'Portugees'],
    'ro' => ['Română', 'Roemeens'],
    'ru' => ['Русский', 'Russisch'],
    'sk' => ['Slovenčina', 'Slowaaks'],
    'sl' => ['Slovenščina', 'Sloveens'],
    'sv' => ['Svenska', 'Zweeds'],
    'tr' => ['Türkçe', 'Turks'],
    'uk' => ['Українська', 'Oekraïens'],
    'zh' => ['中文', 'Chinees'],
];
