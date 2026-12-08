<?php
// GET api/locations.php?lang=nl → gepubliceerde locaties met hun beelden, in route-volgorde.
// Teksten in de gevraagde taal; ontbreekt een vertaling, dan de Nederlandse tekst.
declare(strict_types=1);
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/i18n.php';

try {
    $lang = current_lang();
    $tr = $lang === SOURCE_LANG ? [] : tr_all($lang);

    $locations = db()->query(
        'SELECT id, code, type, title_nl, body_nl, start_time, end_time, lat, lng
         FROM locations
         WHERE is_published = 1
         ORDER BY sort_order, start_time'
    )->fetchAll();

    $images = db()->query(
        'SELECT i.id, i.location_id, i.file_path, i.archive_url, i.alt_nl, i.caption_nl
         FROM images i
         JOIN locations l ON l.id = i.location_id AND l.is_published = 1
         ORDER BY i.sort_order, i.id'
    )->fetchAll();

    $byLocation = [];
    foreach ($images as $img) {
        $byLocation[$img['location_id']][] = [
            'src'        => config()['upload_url'] . '/' . $img['file_path'],
            'archiveUrl' => $img['archive_url'],
            'alt'        => tr($tr, 'image', $img['id'], 'alt', $img['alt_nl']),
            'caption'    => tr($tr, 'image', $img['id'], 'caption', $img['caption_nl']),
        ];
    }

    $out = [];
    foreach ($locations as $loc) {
        $out[] = [
            'id'         => (int)$loc['id'],
            'code'       => $loc['code'],
            'type'       => $loc['type'],
            'title'      => tr($tr, 'location', $loc['id'], 'title', $loc['title_nl']),
            'body'       => tr($tr, 'location', $loc['id'], 'body', $loc['body_nl']),
            'start_time' => (float)$loc['start_time'],
            'end_time'   => (float)$loc['end_time'],
            'lat'        => $loc['lat'] !== null ? (float)$loc['lat'] : null,
            'lng'        => $loc['lng'] !== null ? (float)$loc['lng'] : null,
            'images'     => $byLocation[$loc['id']] ?? [],
        ];
    }

    json_response($out);
} catch (Throwable $e) {
    error_log($e->getMessage());
    json_response(['error' => 'Kon locaties niet laden'], 500);
}
