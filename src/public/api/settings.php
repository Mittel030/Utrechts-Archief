<?php
// GET api/settings.php?lang=nl → { intro_text, colofon_text, idle_timeout, sounds: {tap: url|null, ...} }
declare(strict_types=1);
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

$lang = current_lang();

try {
    $settings = [];
    foreach (db()->query("SELECT setting_key, COALESCE(value_$lang, value_nl) AS v FROM settings") as $row) {
        $settings[$row['setting_key']] = $row['v'];
    }
    $settings['idle_timeout'] = (int)($settings['idle_timeout'] ?? 60);

    $settings['sounds'] = [];
    foreach (db()->query('SELECT sound_key, file_path, is_active FROM sounds') as $s) {
        $settings['sounds'][$s['sound_key']] = ($s['is_active'] && $s['file_path'])
            ? config()['upload_url'] . '/' . $s['file_path']
            : null;
    }

    json_response($settings);
} catch (Throwable $e) {
    error_log($e->getMessage());
    json_response(['error' => 'Kon instellingen niet laden'], 500);
}
