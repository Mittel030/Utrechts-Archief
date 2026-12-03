<?php
// GET api/ui.php?lang=nl → { lang, dir, languages: [{code, name}], strings: {sleutel: tekst} }
// De actieve talen (voor de taalkeuze) en de vaste knopteksten in de gevraagde taal.
declare(strict_types=1);
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/i18n.php';

try {
    $lang = current_lang();
    $tr = $lang === SOURCE_LANG ? [] : tr_all($lang);

    $strings = [];
    foreach (UI_STRINGS as $key => $nl) {
        $strings[$key] = tr($tr, 'ui', $key, 'text', $nl);
    }

    json_response([
        'lang'      => $lang,
        'dir'       => is_rtl($lang) ? 'rtl' : 'ltr',
        'languages' => array_map(fn($l) => ['code' => $l['code'], 'name' => $l['name']], languages(true)),
        'strings'   => $strings,
    ]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    json_response(['error' => 'Kon de taal niet laden'], 500);
}
