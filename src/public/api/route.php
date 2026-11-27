<?php
// GET api/route.php → routepunten [{t, lat, lng}] gesorteerd op tijd
declare(strict_types=1);
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

try {
    $rows = db()->query('SELECT time_sec, lat, lng FROM route_points ORDER BY time_sec')->fetchAll();
    json_response(array_map(fn($r) => [
        't'   => (float)$r['time_sec'],
        'lat' => (float)$r['lat'],
        'lng' => (float)$r['lng'],
    ], $rows));
} catch (Throwable $e) {
    error_log($e->getMessage());
    json_response(['error' => 'Kon route niet laden'], 500);
}
