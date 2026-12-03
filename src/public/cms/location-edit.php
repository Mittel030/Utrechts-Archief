<?php
// Locatie toevoegen/bewerken (TO §7/§8): formulier links, video + kaart rechts, beelden eronder.
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/upload.php';
require_once __DIR__ . '/_layout.php';

$user = requireLogin();
$id   = isset($_GET['id']) ? (int)$_GET['id'] : null;

$fields = ['code', 'type', 'title_nl', 'title_en', 'body_nl', 'body_en',
           'start_time', 'end_time', 'lat', 'lng', 'sort_order'];
$loc = array_fill_keys($fields, '') + ['is_published' => 0];
$loc['type'] = 'locatie';

if ($id) {
    $stmt = db()->prepare('SELECT * FROM locations WHERE id = ?');
    $stmt->execute([$id]);
    $loc = $stmt->fetch() ?: redirect('index.php');
} else {
    // Nieuwe locatie komt standaard achteraan de route
    $loc['sort_order'] = (int)db()->query('SELECT COALESCE(MAX(sort_order), 0) + 10 FROM locations')->fetchColumn();
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    // Verwijderen (tweede stap na het openklappen van 'Locatie verwijderen')
    if (($_POST['action'] ?? '') === 'delete' && $id) {
        $files = db()->prepare('SELECT file_path FROM images WHERE location_id = ?');
        $files->execute([$id]);
        db()->prepare('DELETE FROM locations WHERE id = ?')->execute([$id]); // beelden gaan mee (CASCADE)
        foreach ($files->fetchAll(PDO::FETCH_COLUMN) as $f) delete_upload($f);
        flash('Locatie verwijderd.');
        redirect('index.php');
    }

    foreach ($fields as $f) {
        $loc[$f] = trim((string)($_POST[$f] ?? ''));
    }
    $loc['is_published'] = isset($_POST['is_published']) ? 1 : 0;

    // Servervalidatie, met uitleg in gewone taal
    if (!preg_match('/^\d{1,2}[a-z]?$/', $loc['code'])) $errors['code'] = 'Nummer: gebruik een getal met eventueel één letter, zoals 1, 1a of 12.';
    if (!in_array($loc['type'], ['brug', 'locatie'], true)) $errors['type'] = 'Kies brug of plek.';
    if ($loc['title_nl'] === '' || mb_strlen($loc['title_nl']) > 150) $errors['title_nl'] = 'Titel (NL): vul een titel in van maximaal 150 tekens.';
    if (mb_strlen($loc['title_en']) > 150) $errors['title_en'] = 'Titel (EN): maximaal 150 tekens.';
    if (mb_strlen($loc['body_nl']) > 5000) $errors['body_nl'] = 'Tekst (NL): maximaal 5000 tekens.';
    if (mb_strlen($loc['body_en']) > 5000) $errors['body_en'] = 'Tekst (EN): maximaal 5000 tekens.';
    if (!valid_decimal($loc['start_time'], 0, 99999)) $errors['start_time'] = 'Start: vul een tijd in seconden in, of gebruik de knop bij de video.';
    if (!valid_decimal($loc['end_time'], 0, 99999) || (float)$loc['end_time'] <= (float)$loc['start_time'])
        $errors['end_time'] = 'Eind: de eindtijd moet na de starttijd liggen.';
    if (($loc['lat'] === '') !== ($loc['lng'] === '')) $errors['lat'] = 'Positie: vul beide coördinaten in, of klik op de kaart.';
    if ($loc['lat'] !== '' && !valid_decimal($loc['lat'], -90, 90)) $errors['lat'] = 'Positie: ongeldige breedtegraad.';
    if ($loc['lng'] !== '' && !valid_decimal($loc['lng'], -180, 180)) $errors['lng'] = 'Positie: ongeldige lengtegraad.';
    if (!ctype_digit((string)$loc['sort_order'])) $errors['sort_order'] = 'Volgorde: vul een heel getal in.';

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

// Beelden van deze locatie
$images = [];
if ($id) {
    $stmt = db()->prepare('SELECT * FROM images WHERE location_id = ? ORDER BY sort_order, id');
    $stmt->execute([$id]);
    $images = $stmt->fetchAll();
}
// Route en andere locaties als hulp op de kaart
$route  = db()->query('SELECT lat, lng FROM route_points ORDER BY time_sec')->fetchAll();
$others = db()->prepare('SELECT code, type, lat, lng FROM locations WHERE id <> ? AND lat IS NOT NULL');
$others->execute([$id ?? 0]);

$mapData = [
    'route'  => array_map(fn($p) => [(float)$p['lat'], (float)$p['lng']], $route),
    'others' => array_map(fn($o) => ['code' => $o['code'], 'type' => $o['type'], 'lat' => (float)$o['lat'], 'lng' => (float)$o['lng']], $others->fetchAll()),
];

layout_start($id ? 'Locatie bewerken: ' . $loc['code'] . '. ' . $loc['title_nl'] : 'Nieuwe locatie', $user, ['leaflet' => true]); ?>
      <p class="mb-6"><a href="index.php" class="font-medium text-hua-blue underline">&larr; Terug naar alle locaties</a></p>
      <?php error_summary($errors); ?>

      <form method="post" class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]" novalidate>
        <?= csrf_field() ?>

        <!-- Links: tekst -->
        <div class="card space-y-4 self-start">
          <div class="grid gap-4 sm:grid-cols-[8rem_1fr]">
            <?php field('code', 'Nummer', $loc, $errors, 'text', 'maxlength="5" placeholder="1a"'); ?>
            <fieldset>
              <legend class="mb-1 font-bold">Soort punt</legend>
              <div class="flex gap-2">
                <label class="choice"><input type="radio" name="type" value="brug" <?= $loc['type'] === 'brug' ? 'checked' : '' ?>> <span class="code-badge" data-type="brug">1</span> Brug</label>
                <label class="choice"><input type="radio" name="type" value="locatie" <?= $loc['type'] === 'locatie' ? 'checked' : '' ?>> <span class="code-badge" data-type="locatie">1a</span> Plek</label>
              </div>
            </fieldset>
          </div>
          <?php field('title_nl', 'Titel (Nederlands)', $loc, $errors, 'text', 'maxlength="150" required'); ?>
          <?php textarea_field('body_nl', 'Tekst (Nederlands)', $loc, $errors, 8); ?>
          <?php field('title_en', 'Titel (Engels)', $loc, $errors, 'text', 'maxlength="150"'); ?>
          <?php textarea_field('body_en', 'Tekst (Engels)', $loc, $errors, 8); ?>
          <p class="text-sm text-hua-muted">Laat je Engels leeg, dan toont de app de Nederlandse tekst.</p>
        </div>

        <!-- Rechts: moment in de video en plek op de kaart -->
        <div class="space-y-6">
          <section class="card space-y-4" aria-labelledby="h-video">
            <h2 id="h-video" class="text-xl font-bold">Moment in de film</h2>
            <video id="cms-video" class="aspect-video w-full rounded-lg bg-black" controls preload="metadata" playsinline>
              <source src="../assets/video/oudegracht-1929.mp4" type="video/mp4">
            </video>
            <p class="text-sm text-hua-muted">Speel de film af, zet hem op pauze waar het punt in beeld komt en klik op <strong>Gebruik huidige tijd</strong>.</p>
            <div class="grid gap-4 sm:grid-cols-2">
              <?php foreach (['start_time' => 'Start (seconden)', 'end_time' => 'Eind (seconden)'] as $name => $label): ?>
              <div>
                <?php field($name, $label, $loc, $errors, 'number', 'step="0.01" min="0"'); ?>
                <div class="mt-2 flex flex-wrap gap-2">
                  <button type="button" class="btn btn-red text-sm" data-use-time="<?= $name ?>">Gebruik huidige tijd</button>
                  <button type="button" class="btn text-sm" data-seek="<?= $name ?>">Bekijk</button>
                </div>
              </div>
              <?php endforeach; ?>
            </div>
          </section>

          <section class="card space-y-4" aria-labelledby="h-map">
            <h2 id="h-map" class="text-xl font-bold">Plek op de kaart</h2>
            <p class="text-sm text-hua-muted">Klik op de kaart of sleep de punaise naar de juiste plek. De groene stippellijn is de route van de boot.</p>
            <div id="cms-map" class="h-80 rounded-lg ring-1 ring-hua-line" role="region" aria-label="Kaart om de plek te kiezen"
                 data-map='<?= e(json_encode($mapData)) ?>'></div>
            <div class="grid gap-4 sm:grid-cols-2">
              <?php field('lat', 'Breedtegraad', $loc, $errors, 'number', 'step="0.000001"'); ?>
              <?php field('lng', 'Lengtegraad', $loc, $errors, 'number', 'step="0.000001"'); ?>
            </div>
          </section>

          <section class="card grid gap-4 sm:grid-cols-2" aria-label="Publiceren">
            <?php field('sort_order', 'Volgorde langs de route', $loc, $errors, 'number', 'min="0" step="1"'); ?>
            <label class="choice self-end">
              <input type="checkbox" name="is_published" <?= $loc['is_published'] ? 'checked' : '' ?>>
              Zichtbaar in de app (gepubliceerd)
            </label>
          </section>

          <div class="flex flex-wrap items-center gap-4">
            <button class="btn btn-lg btn-red px-8">Opslaan</button>
            <a href="index.php" class="font-medium underline">Annuleren</a>
          </div>
        </div>
      </form>

      <?php if ($id): ?>
      <!-- Beelden -->
      <section class="card mt-8" aria-labelledby="h-images">
        <h2 id="h-images" class="mb-4 text-xl font-bold">Archiefbeelden (<?= count($images) ?>)</h2>
        <?php if (!$images): ?>
          <p class="mb-6 text-hua-muted">Nog geen beelden. Voeg er hieronder één toe.</p>
        <?php endif; ?>

        <ol class="mb-8 space-y-4">
        <?php foreach ($images as $i => $img): ?>
          <li class="grid gap-4 rounded-xl border border-hua-line p-4 md:grid-cols-[10rem_1fr]">
            <img src="<?= e(upload_url($img['file_path'])) ?>" alt="<?= e($img['alt_nl']) ?>" class="aspect-[4/3] w-40 rounded-lg object-cover">
            <div>
              <form method="post" action="images.php" class="grid gap-3 lg:grid-cols-2">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" value="<?= (int)$img['id'] ?>">
                <label class="block text-sm font-bold">Beschrijving (alt-tekst) NL <span class="font-normal text-hua-muted">verplicht</span>
                  <input name="alt_nl" value="<?= e($img['alt_nl']) ?>" maxlength="255" required class="input mt-1 font-normal"></label>
                <label class="block text-sm font-bold">Beschrijving (alt-tekst) EN
                  <input name="alt_en" value="<?= e($img['alt_en']) ?>" maxlength="255" class="input mt-1 font-normal"></label>
                <label class="block text-sm font-bold">Onderschrift NL (maker, jaar, bron)
                  <input name="caption_nl" value="<?= e($img['caption_nl']) ?>" maxlength="255" class="input mt-1 font-normal"></label>
                <label class="block text-sm font-bold">Onderschrift EN
                  <input name="caption_en" value="<?= e($img['caption_en']) ?>" maxlength="255" class="input mt-1 font-normal"></label>
                <label class="block text-sm font-bold lg:col-span-2">Link naar het beeld op hetutrechtsarchief.nl
                  <input name="archive_url" type="url" value="<?= e($img['archive_url']) ?>" maxlength="255" class="input mt-1 font-normal"></label>
                <div class="flex flex-wrap gap-2 lg:col-span-2">
                  <button class="btn btn-red text-sm">Beeld opslaan</button>
                </div>
              </form>
              <div class="mt-3 flex flex-wrap gap-2">
                <?php foreach (['up' => ['Omhoog', $i === 0], 'down' => ['Omlaag', $i === count($images) - 1]] as $dir => [$label, $disabled]): ?>
                <form method="post" action="images.php">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="move">
                  <input type="hidden" name="dir" value="<?= $dir ?>">
                  <input type="hidden" name="id" value="<?= (int)$img['id'] ?>">
                  <button class="btn text-sm" <?= $disabled ? 'disabled' : '' ?>><?= $dir === 'up' ? '&uarr;' : '&darr;' ?> <?= $label ?></button>
                </form>
                <?php endforeach; ?>
                <details class="group">
                  <summary class="btn cursor-pointer list-none text-sm text-hua-red">Verwijderen…</summary>
                  <form method="post" action="images.php" class="mt-2 rounded-lg bg-red-50 p-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$img['id'] ?>">
                    <p class="mb-2 text-sm">Weet je het zeker? Dit kan niet ongedaan worden.</p>
                    <button class="btn btn-red text-sm">Ja, beeld verwijderen</button>
                  </form>
                </details>
              </div>
            </div>
          </li>
        <?php endforeach; ?>
        </ol>

        <h3 class="mb-3 text-lg font-bold">Beeld toevoegen</h3>
        <form method="post" action="images.php" enctype="multipart/form-data" class="grid gap-3 rounded-xl bg-hua-grey p-4 lg:grid-cols-2">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="upload">
          <input type="hidden" name="location_id" value="<?= (int)$id ?>">
          <input type="hidden" name="MAX_FILE_SIZE" value="<?= UPLOAD_MAX_BYTES ?>">
          <label class="block text-sm font-bold lg:col-span-2">Bestand (JPG, PNG of WebP, maximaal 5 MB)
            <input name="file" type="file" accept="image/jpeg,image/png,image/webp" required class="input mt-1 font-normal"></label>
          <label class="block text-sm font-bold">Beschrijving (alt-tekst) NL <span class="font-normal text-hua-muted">verplicht</span>
            <input name="alt_nl" maxlength="255" required class="input mt-1 font-normal" placeholder="Wat is er op het beeld te zien?"></label>
          <label class="block text-sm font-bold">Beschrijving (alt-tekst) EN
            <input name="alt_en" maxlength="255" class="input mt-1 font-normal"></label>
          <label class="block text-sm font-bold">Onderschrift NL (maker, jaar, bron)
            <input name="caption_nl" maxlength="255" class="input mt-1 font-normal"></label>
          <label class="block text-sm font-bold">Onderschrift EN
            <input name="caption_en" maxlength="255" class="input mt-1 font-normal"></label>
          <label class="block text-sm font-bold lg:col-span-2">Link naar het beeld op hetutrechtsarchief.nl
            <input name="archive_url" type="url" maxlength="255" class="input mt-1 font-normal" placeholder="https://hetutrechtsarchief.nl/beeld/..."></label>
          <div><button class="btn btn-red">Beeld uploaden</button></div>
        </form>
      </section>

      <!-- Locatie verwijderen: twee stappen, zonder pop-up -->
      <details class="card mt-8">
        <summary class="cursor-pointer font-bold text-hua-red">Locatie verwijderen…</summary>
        <form method="post" class="mt-4">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="delete">
          <p class="mb-3">De locatie en al haar beelden worden verwijderd. Dit kan niet ongedaan worden. Wil je hem alleen verbergen? Zet dan het vinkje bij <em>Zichtbaar in de app</em> uit.</p>
          <button class="btn btn-red">Ja, locatie <?= e($loc['code']) ?> verwijderen</button>
        </form>
      </details>
      <?php endif; ?>
<?php layout_end($user, ['scripts' => ['../assets/js/cms/location-edit.js']]);
