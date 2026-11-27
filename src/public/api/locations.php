<?php
// GET api/locations.php?lang=nl → gepubliceerde locaties met hun beelden, in route-volgorde
declare(strict_types=1);
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

$lang = current_lang();

try {
    // Kolomnamen kunnen niet als parameter; $lang is hierboven gewhitelist (nl/en).
    $locations = db()->query(
        "SELECT id, code, type,
                COALESCE(title_$lang, title_nl) AS title,
                COALESCE(body_$lang, body_nl)   AS body,
                start_time, end_time, lat, lng
         FROM locations
         WHERE is_published = 1
         ORDER BY sort_order, start_time"
    )->fetchAll();

    $images = db()->query(
        "SELECT i.location_id, i.file_path, i.archive_url,
                COALESCE(i.alt_$lang, i.alt_nl)         AS alt,
                COALESCE(i.caption_$lang, i.caption_nl) AS caption
         FROM images i
         JOIN locations l ON l.id = i.location_id AND l.is_published = 1
         ORDER BY i.sort_order, i.id"
    )->fetchAll();

    $byLocation = [];
    foreach ($images as $img) {
        $byLocation[$img['location_id']][] = [
            'src'        => config()['upload_url'] . '/' . $img['file_path'],
            'archiveUrl' => $img['archive_url'],
            'alt'        => $img['alt'],
            'caption'    => $img['caption'],
        ];
    }

    foreach ($locations as &$loc) {
        $loc['start_time'] = (float)$loc['start_time'];
        $loc['end_time']   = (float)$loc['end_time'];
        $loc['lat']        = $loc['lat'] !== null ? (float)$loc['lat'] : null;
        $loc['lng']        = $loc['lng'] !== null ? (float)$loc['lng'] : null;
        $loc['images']     = $byLocation[$loc['id']] ?? [];
    }

    json_response($locations);
} catch (Throwable $e) {
    error_log($e->getMessage());
    json_response(['error' => 'Kon locaties niet laden'], 500);
}
