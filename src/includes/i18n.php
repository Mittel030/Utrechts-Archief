<?php
// Meertaligheid: talen, bronteksten en vertalingen.
// Nederlands is de brontaal en staat in de gewone tabellen. Elke andere taal staat in `translations`,
// per tekst: (entity, entity_id, field, lang). source_hash (sha256) onthoudt welke NL-tekst er vertaald is,
// zodat het CMS ziet wanneer een vertaling verouderd is.
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/ui_strings.php';

const SOURCE_LANG = 'nl';

/** Alle talen (ook inactieve), brontaal eerst. */
function languages(bool $activeOnly = false): array
{
    $sql = 'SELECT code, name, name_nl, is_active, sort_order FROM languages'
         . ($activeOnly ? ' WHERE is_active = 1' : '')
         . " ORDER BY code = '" . SOURCE_LANG . "' DESC, sort_order, name_nl";
    return db()->query($sql)->fetchAll();
}

/** Taal uit ?lang=, alleen een actieve taal; anders de brontaal. */
function current_lang(): string
{
    $lang = (string)($_GET['lang'] ?? SOURCE_LANG);
    $codes = array_column(languages(true), 'code');
    return in_array($lang, $codes, true) ? $lang : SOURCE_LANG;
}

/** Talen die van rechts naar links geschreven worden. */
function is_rtl(string $lang): bool
{
    return in_array(explode('-', $lang)[0], ['ar', 'he', 'fa', 'ur'], true);
}

/** Vingerafdruk van de Nederlandse tekst; zelfde als SHA2(tekst, 256) in MySQL. */
function source_hash(string $text): string
{
    return hash('sha256', $text);
}

function tr_key(string $entity, string|int $id, string $field): string
{
    return "$entity|$id|$field";
}

/** Alle vertalingen van één taal: [sleutel => ['value', 'source_hash', 'is_auto']]. */
function tr_all(string $lang): array
{
    $stmt = db()->prepare('SELECT entity, entity_id, field, value, source_hash, is_auto FROM translations WHERE lang = ?');
    $stmt->execute([$lang]);
    $out = [];
    foreach ($stmt as $r) {
        $out[tr_key($r['entity'], $r['entity_id'], $r['field'])] = $r;
    }
    return $out;
}

/** Vertaalde tekst, of de Nederlandse als er (nog) geen vertaling is. */
function tr(array $map, string $entity, string|int $id, string $field, ?string $source): ?string
{
    $t = $map[tr_key($entity, $id, $field)]['value'] ?? null;
    return ($t !== null && $t !== '') ? $t : $source;
}

/**
 * Alle teksten die vertaald kunnen worden, in de volgorde van het CMS.
 * Elk item: entity, id, field, source (NL), label, group, max (tekens), multiline.
 */
function tr_sources(): array
{
    $items = [];
    $add = function (string $entity, string|int $id, string $field, ?string $source, string $label, string $group, int $max, bool $multi = false) use (&$items) {
        if ($source === null || trim($source) === '') return; // niets te vertalen
        $items[] = compact('entity', 'id', 'field', 'source', 'label', 'group', 'max') + ['multiline' => $multi];
    };

    foreach (UI_STRINGS as $key => $text) {
        $add('ui', $key, 'text', $text, $text, 'Knoppen en labels in de app', 255);
    }
    $settings = db()->query("SELECT setting_key, value FROM settings WHERE setting_key IN ('intro_text', 'colofon_text')")
                    ->fetchAll(PDO::FETCH_KEY_PAIR);
    $add('setting', 'intro_text', 'value', $settings['intro_text'] ?? null, 'Welkomstscherm', 'Welkomstscherm en colofon', 3000, true);
    $add('setting', 'colofon_text', 'value', $settings['colofon_text'] ?? null, 'Colofon', 'Welkomstscherm en colofon', 3000, true);

    $images = [];
    foreach (db()->query('SELECT id, location_id, alt_nl, caption_nl FROM images ORDER BY sort_order, id') as $img) {
        $images[$img['location_id']][] = $img;
    }
    foreach (db()->query('SELECT id, code, title_nl, body_nl FROM locations ORDER BY sort_order, start_time') as $loc) {
        $group = $loc['code'] . '. ' . $loc['title_nl'];
        $add('location', $loc['id'], 'title', $loc['title_nl'], 'Titel', $group, 150);
        $add('location', $loc['id'], 'body', $loc['body_nl'], 'Tekst', $group, 5000, true);
        foreach ($images[$loc['id']] ?? [] as $n => $img) {
            $add('image', $img['id'], 'alt', $img['alt_nl'], 'Beeld ' . ($n + 1) . ': beschrijving (alt-tekst)', $group, 255);
            $add('image', $img['id'], 'caption', $img['caption_nl'], 'Beeld ' . ($n + 1) . ': onderschrift', $group, 255);
        }
    }
    return $items;
}

/** Status van één tekst in een taal: missing | auto | done | stale. */
function tr_status(array $item, array $map): string
{
    $t = $map[tr_key($item['entity'], $item['id'], $item['field'])] ?? null;
    if (!$t || $t['value'] === '') return 'missing';
    if ($t['source_hash'] !== source_hash($item['source'])) return 'stale';
    return $t['is_auto'] ? 'auto' : 'done';
}

/** Vertaling opslaan; lege tekst = verwijderen (de app valt dan terug op Nederlands). */
function tr_save(string $entity, string|int $id, string $field, string $lang, string $value, string $source, bool $isAuto): void
{
    if (trim($value) === '') {
        db()->prepare('DELETE FROM translations WHERE entity = ? AND entity_id = ? AND field = ? AND lang = ?')
            ->execute([$entity, (string)$id, $field, $lang]);
        return;
    }
    db()->prepare(
        'INSERT INTO translations (entity, entity_id, field, lang, value, source_hash, is_auto) VALUES (?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE value = VALUES(value), source_hash = VALUES(source_hash), is_auto = VALUES(is_auto)'
    )->execute([$entity, (string)$id, $field, $lang, $value, source_hash($source), $isAuto ? 1 : 0]);
}

/** Vertalingen weggooien van iets dat verwijderd is (locatie, beeld). */
function tr_delete(string $entity, array $ids): void
{
    if (!$ids) return;
    $in = implode(',', array_fill(0, count($ids), '?'));
    db()->prepare("DELETE FROM translations WHERE entity = ? AND entity_id IN ($in)")
        ->execute([$entity, ...array_map('strval', $ids)]);
}

/** Per taal: hoeveel teksten er zijn en hoeveel ontbreken/verouderd/automatisch. */
function tr_progress(array $sources, string $lang): array
{
    $map = tr_all($lang);
    $count = ['total' => count($sources), 'missing' => 0, 'stale' => 0, 'auto' => 0, 'done' => 0];
    foreach ($sources as $item) $count[tr_status($item, $map)]++;
    return $count;
}
