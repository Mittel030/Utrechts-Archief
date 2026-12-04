<?php
// Acties op archiefbeelden: uploaden, bewerken, volgorde, verwijderen. Alleen POST; stuurt terug naar de locatie.
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/upload.php';
require_once __DIR__ . '/../../includes/translator.php';

$user = requireLogin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}
// Bestand groter dan post_max_size: PHP gooit het hele formulier weg (ook het CSRF-token)
if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    flash('Het bestand is te groot (maximaal 5 MB). Er is niets opgeslagen.', 'error');
    redirect('index.php');
}
csrf_check();

$action = (string)($_POST['action'] ?? '');

/** Tekstvelden van een beeld lezen en controleren. Geeft [velden, fout|null]. */
function image_fields(): array
{
    $f = [];
    foreach (['alt_nl', 'caption_nl', 'archive_url'] as $k) {
        $f[$k] = trim((string)($_POST[$k] ?? ''));
        if (mb_strlen($f[$k]) > 255) return [$f, 'Een van de velden is te lang (maximaal 255 tekens).'];
    }
    if ($f['alt_nl'] === '') {
        return [$f, 'Vul een beschrijving (alt-tekst) in het Nederlands in. Die is nodig voor bezoekers die het beeld niet kunnen zien.'];
    }
    if ($f['archive_url'] !== '' && (!filter_var($f['archive_url'], FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $f['archive_url']))) {
        return [$f, 'De link naar het archief is geen geldige webadres (begin met https://).'];
    }
    foreach (['caption_nl', 'archive_url'] as $k) {
        $f[$k] = $f[$k] === '' ? null : $f[$k];
    }
    return [$f, null];
}

function image_by_id(int $id): array
{
    $stmt = db()->prepare('SELECT * FROM images WHERE id = ?');
    $stmt->execute([$id]);
    $img = $stmt->fetch();
    if (!$img) {
        flash('Dit beeld bestaat niet meer.', 'error');
        redirect('index.php');
    }
    return $img;
}

function touch_location(int $locationId, int $userId): void
{
    db()->prepare('UPDATE locations SET updated_by = ? WHERE id = ?')->execute([$userId, $locationId]);
}

/** Na opslaan: vertalingen van dit beeld bijwerken; geeft [melding, type]. */
function sync_image(int $imageId, string $message): array
{
    return save_message($message, tr_sync_after_save(fn($i) => $i['entity'] === 'image' && (int)$i['id'] === $imageId));
}

function back(int $locationId, string $message, string $type = 'ok'): never
{
    flash($message, $type);
    redirect('location-edit.php?id=' . $locationId . '#h-images');
}

switch ($action) {
    case 'upload':
        $locationId = (int)($_POST['location_id'] ?? 0);
        $exists = db()->prepare('SELECT COUNT(*) FROM locations WHERE id = ?');
        $exists->execute([$locationId]);
        if (!$exists->fetchColumn()) redirect('index.php');

        [$f, $err] = image_fields();
        if ($err) back($locationId, 'Beeld niet toegevoegd: ' . $err, 'error');

        [$name, $err] = handle_upload($_FILES['file'] ?? null, 'image');
        if ($err) back($locationId, 'Beeld niet toegevoegd: ' . $err, 'error');

        $next = db()->prepare('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM images WHERE location_id = ?');
        $next->execute([$locationId]);
        db()->prepare(
            'INSERT INTO images (location_id, file_path, archive_url, alt_nl, caption_nl, sort_order)
             VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([$locationId, $name, $f['archive_url'], $f['alt_nl'], $f['caption_nl'], (int)$next->fetchColumn()]);
        $imageId = (int)db()->lastInsertId();
        touch_location($locationId, $user['id']);
        back($locationId, ...sync_image($imageId, 'Beeld toegevoegd.'));

    case 'update':
        $img = image_by_id((int)($_POST['id'] ?? 0));
        [$f, $err] = image_fields();
        if ($err) back((int)$img['location_id'], 'Beeld niet opgeslagen: ' . $err, 'error');
        db()->prepare(
            'UPDATE images SET alt_nl = ?, caption_nl = ?, archive_url = ? WHERE id = ?'
        )->execute([$f['alt_nl'], $f['caption_nl'], $f['archive_url'], $img['id']]);
        touch_location((int)$img['location_id'], $user['id']);
        back((int)$img['location_id'], ...sync_image((int)$img['id'], 'Beeld opgeslagen.'));

    case 'move':
        $img = image_by_id((int)($_POST['id'] ?? 0));
        $stmt = db()->prepare('SELECT id FROM images WHERE location_id = ? ORDER BY sort_order, id');
        $stmt->execute([$img['location_id']]);
        $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        $pos = array_search((int)$img['id'], $ids, true);
        $swap = ($_POST['dir'] ?? '') === 'up' ? $pos - 1 : $pos + 1;
        if (isset($ids[$swap])) {
            [$ids[$pos], $ids[$swap]] = [$ids[$swap], $ids[$pos]];
            $upd = db()->prepare('UPDATE images SET sort_order = ? WHERE id = ?');
            foreach ($ids as $i => $imgId) $upd->execute([$i + 1, $imgId]);
        }
        back((int)$img['location_id'], 'Volgorde aangepast.');

    case 'delete':
        $img = image_by_id((int)($_POST['id'] ?? 0));
        db()->prepare('DELETE FROM images WHERE id = ?')->execute([$img['id']]);
        delete_upload($img['file_path']);
        tr_delete('image', [$img['id']]);
        touch_location((int)$img['location_id'], $user['id']);
        back((int)$img['location_id'], 'Beeld verwijderd.');

    default:
        redirect('index.php');
}
