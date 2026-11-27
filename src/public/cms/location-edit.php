<?php
// Locatie toevoegen/bewerken. Basis: tekstvelden + opslaan.
// TODO (zie TO §7/§8): video + 'Gebruik huidige tijd'-knop, Leaflet-kaart om positie te kiezen, beelden-sectie.
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/_layout.php';

$user = requireLogin();
$id   = isset($_GET['id']) ? (int)$_GET['id'] : null;

$fields = ['code', 'type', 'title_nl', 'title_en', 'body_nl', 'body_en',
           'start_time', 'end_time', 'lat', 'lng', 'sort_order'];
$loc = array_fill_keys($fields, '') + ['is_published' => 0, 'type' => 'locatie'];

if ($id) {
    $stmt = db()->prepare('SELECT * FROM locations WHERE id = ?');
    $stmt->execute([$id]);
    $loc = $stmt->fetch() ?: redirect('index.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($fields as $f) {
        $loc[$f] = trim((string)($_POST[$f] ?? ''));
    }
    $loc['is_published'] = isset($_POST['is_published']) ? 1 : 0;

    // Servervalidatie
    if (!preg_match('/^\d{1,2}[a-z]?$/', $loc['code'])) $errors['code'] = 'Gebruik een nummer zoals 1, 1a of 12.';
    if (!in_array($loc['type'], ['brug', 'locatie'], true)) $errors['type'] = 'Kies brug of locatie.';
    if ($loc['title_nl'] === '' || mb_strlen($loc['title_nl']) > 150) $errors['title_nl'] = 'Vul een titel in (max. 150 tekens).';
    if (mb_strlen($loc['title_en']) > 150) $errors['title_en'] = 'Maximaal 150 tekens.';
    if (!valid_decimal($loc['start_time'], 0, 99999)) $errors['start_time'] = 'Vul een tijd in seconden in.';
    if (!valid_decimal($loc['end_time'], 0, 99999) || (float)$loc['end_time'] <= (float)$loc['start_time'])
        $errors['end_time'] = 'Eindtijd moet na de starttijd liggen.';
    if ($loc['lat'] !== '' && !valid_decimal($loc['lat'], -90, 90)) $errors['lat'] = 'Ongeldige breedtegraad.';
    if ($loc['lng'] !== '' && !valid_decimal($loc['lng'], -180, 180)) $errors['lng'] = 'Ongeldige lengtegraad.';
    if (!ctype_digit((string)$loc['sort_order'])) $errors['sort_order'] = 'Vul een heel getal in.';

    if (!$errors) {
        $params = [
            $loc['code'], $loc['type'], $loc['title_nl'], $loc['title_en'] ?: null,
            $loc['body_nl'] ?: null, $loc['body_en'] ?: null,
            $loc['start_time'], $loc['end_time'],
            $loc['lat'] !== '' ? $loc['lat'] : null, $loc['lng'] !== '' ? $loc['lng'] : null,
            (int)$loc['sort_order'], $loc['is_published'], $user['id'],
        ];
        if ($id) {
            $params[] = $id;
            db()->prepare(
                'UPDATE locations SET code=?, type=?, title_nl=?, title_en=?, body_nl=?, body_en=?,
                 start_time=?, end_time=?, lat=?, lng=?, sort_order=?, is_published=?, updated_by=?
                 WHERE id=?'
            )->execute($params);
        } else {
            db()->prepare(
                'INSERT INTO locations (code, type, title_nl, title_en, body_nl, body_en,
                 start_time, end_time, lat, lng, sort_order, is_published, updated_by)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)'
            )->execute($params);
            $id = (int)db()->lastInsertId();
        }
        flash('Opgeslagen');
        redirect('location-edit.php?id=' . $id);
    }
}

/** Klein hulpje voor een tekstveld met foutmelding. */
function field(string $name, string $label, array $loc, array $errors, string $type = 'text', string $extra = ''): void
{
    $err = $errors[$name] ?? null; ?>
      <div>
        <label for="<?= $name ?>" class="block font-medium"><?= e($label) ?></label>
        <input id="<?= $name ?>" name="<?= $name ?>" type="<?= $type ?>" value="<?= e((string)$loc[$name]) ?>" <?= $extra ?>
               class="w-full rounded border p-2 <?= $err ? 'border-red-600' : '' ?>"
               <?= $err ? 'aria-invalid="true" aria-describedby="' . $name . '-err"' : '' ?>>
        <?php if ($err): ?><p id="<?= $name ?>-err" class="text-sm text-red-700"><?= e($err) ?></p><?php endif; ?>
      </div>
<?php }

layout_start($id ? 'Locatie bewerken' : 'Nieuwe locatie', $user); ?>
      <form method="post" class="grid max-w-3xl gap-4 md:grid-cols-2" novalidate>
        <?= csrf_field() ?>
        <?php field('code', 'Code (bijv. 1a)', $loc, $errors); ?>
        <div>
          <label for="type" class="block font-medium">Type</label>
          <select id="type" name="type" class="w-full rounded border p-2">
            <option value="brug" <?= $loc['type'] === 'brug' ? 'selected' : '' ?>>Brug</option>
            <option value="locatie" <?= $loc['type'] === 'locatie' ? 'selected' : '' ?>>Locatie</option>
          </select>
        </div>
        <?php field('title_nl', 'Titel (NL)', $loc, $errors); ?>
        <?php field('title_en', 'Titel (EN)', $loc, $errors); ?>
        <div class="md:col-span-2">
          <label for="body_nl" class="block font-medium">Tekst (NL)</label>
          <textarea id="body_nl" name="body_nl" rows="5" class="w-full rounded border p-2"><?= e((string)$loc['body_nl']) ?></textarea>
        </div>
        <div class="md:col-span-2">
          <label for="body_en" class="block font-medium">Tekst (EN)</label>
          <textarea id="body_en" name="body_en" rows="5" class="w-full rounded border p-2"><?= e((string)$loc['body_en']) ?></textarea>
        </div>
        <?php field('start_time', 'Start (seconden)', $loc, $errors, 'number', 'step="0.01" min="0"'); ?>
        <?php field('end_time', 'Eind (seconden)', $loc, $errors, 'number', 'step="0.01" min="0"'); ?>
        <?php field('lat', 'Breedtegraad (lat)', $loc, $errors, 'number', 'step="0.000001"'); ?>
        <?php field('lng', 'Lengtegraad (lng)', $loc, $errors, 'number', 'step="0.000001"'); ?>
        <?php field('sort_order', 'Volgorde', $loc, $errors, 'number', 'min="0"'); ?>
        <label class="flex items-center gap-2 self-end">
          <input type="checkbox" name="is_published" <?= $loc['is_published'] ? 'checked' : '' ?>> Gepubliceerd
        </label>
        <div class="md:col-span-2">
          <button class="rounded bg-stone-900 px-6 py-3 font-bold text-white">Opslaan</button>
          <a href="index.php" class="ml-4 underline">Terug</a>
        </div>
      </form>
<?php layout_end($user);
