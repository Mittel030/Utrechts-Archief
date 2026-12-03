<?php
// Route van de boot (TO §7/§8): video afspelen, pauzeren, op de kaart tikken waar de boot is.
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/_layout.php';

$user = requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string)($_POST['action'] ?? '');
    $t = $_POST['time_sec'] ?? '';

    switch ($action) {
        case 'add':
            $lat = $_POST['lat'] ?? '';
            $lng = $_POST['lng'] ?? '';
            if (!valid_decimal($t, 0, 99999) || !valid_decimal($lat, -90, 90) || !valid_decimal($lng, -180, 180)) {
                flash('Routepunt niet opgeslagen: tijd of plek is ongeldig.', 'error');
                redirect('route.php');
            }
            // Bestaat er al een punt binnen een halve seconde, dan vervangen we dat
            db()->prepare('DELETE FROM route_points WHERE ABS(time_sec - ?) < 0.5')->execute([$t]);
            db()->prepare('INSERT INTO route_points (time_sec, lat, lng) VALUES (?, ?, ?)')->execute([$t, $lat, $lng]);
            flash('Routepunt op ' . number_format((float)$t, 2, ',', '') . ' s opgeslagen.');
            redirect('route.php?t=' . rawurlencode((string)(float)$t));

        case 'delete':
            $stmt = db()->prepare('SELECT time_sec FROM route_points WHERE id = ?');
            $stmt->execute([(int)($_POST['id'] ?? 0)]);
            $time = $stmt->fetchColumn();
            db()->prepare('DELETE FROM route_points WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
            flash('Routepunt verwijderd.');
            redirect('route.php' . ($time !== false ? '?t=' . rawurlencode((string)(float)$time) : ''));

        case 'clear':
            db()->exec('DELETE FROM route_points');
            flash('Alle routepunten zijn verwijderd. Zet nu de nieuwe route uit.');
            redirect('route.php');

        case 'scale':
            // Alle tijden (route + locaties) omrekenen naar een nieuwe videolengte
            $from = $_POST['from'] ?? '';
            $to   = $_POST['to'] ?? '';
            if (!valid_decimal($from, 1, 99999) || !valid_decimal($to, 1, 99999)) {
                flash('Tijden niet aangepast: vul twee lengtes in seconden in.', 'error');
                redirect('route.php');
            }
            $f = (float)$to / (float)$from;
            $pdo = db();
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE route_points SET time_sec = ROUND(time_sec * ?, 2)')->execute([$f]);
            $pdo->prepare('UPDATE locations SET start_time = ROUND(start_time * ?, 2), end_time = ROUND(end_time * ?, 2), updated_by = ?')
                ->execute([$f, $f, $user['id']]);
            $pdo->commit();
            flash('Alle tijden van de route en de locaties zijn omgerekend naar ' . number_format((float)$to, 2, ',', '') . ' s.');
            redirect('route.php');
    }
    redirect('route.php');
}

$points = db()->query('SELECT id, time_sec, lat, lng FROM route_points ORDER BY time_sec')->fetchAll();
$locs   = db()->query('SELECT code, type, title_nl, start_time, lat, lng FROM locations WHERE lat IS NOT NULL ORDER BY sort_order')->fetchAll();
$maxEnd = (float)db()->query('SELECT GREATEST(COALESCE(MAX(end_time), 0), (SELECT COALESCE(MAX(time_sec), 0) FROM route_points)) FROM locations')->fetchColumn();

$data = [
    'points' => array_map(fn($p) => ['id' => (int)$p['id'], 't' => (float)$p['time_sec'], 'lat' => (float)$p['lat'], 'lng' => (float)$p['lng']], $points),
    'locations' => array_map(fn($l) => ['code' => $l['code'], 'type' => $l['type'], 'title' => $l['title_nl'], 't' => (float)$l['start_time'], 'lat' => (float)$l['lat'], 'lng' => (float)$l['lng']], $locs),
];

layout_start('Route van de boot', $user, ['leaflet' => true]); ?>
      <p class="mb-6 max-w-3xl text-hua-muted">
        De kaart in de app volgt de boot met deze routepunten. Elk punt is een moment in de film met een plek op de kaart; daartussen schuift de boot vanzelf.
        <strong class="text-hua-ink">Zo zet je een punt:</strong> speel de film, zet hem op pauze en klik op de kaart waar de boot op dat moment vaart.
        Eén punt per 2 tot 5 seconden is genoeg.
      </p>

      <div class="grid gap-6 xl:grid-cols-2">
        <section class="card space-y-3" aria-labelledby="h-film">
          <h2 id="h-film" class="text-xl font-bold">Film</h2>
          <video id="route-video" class="aspect-video w-full rounded-lg bg-black" controls preload="metadata" playsinline>
            <source src="../assets/video/oudegracht-1929.mp4" type="video/mp4">
          </video>
          <p class="text-lg">Huidige tijd: <strong id="route-time" class="tabular-nums">0,00</strong> s</p>
        </section>

        <section class="card space-y-3" aria-labelledby="h-kaart">
          <h2 id="h-kaart" class="text-xl font-bold">Kaart</h2>
          <div id="route-map" class="aspect-video w-full rounded-lg ring-1 ring-hua-line" role="region" aria-label="Kaart: klik om een routepunt te zetten"
               data-route='<?= e(json_encode($data)) ?>'></div>
          <p class="text-sm text-hua-muted">Rode boot = waar de boot nu volgens de route is. Groene stippen = routepunten (klik om erheen te spoelen).</p>
          <form id="route-add" method="post" class="hidden">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="time_sec">
            <input type="hidden" name="lat">
            <input type="hidden" name="lng">
          </form>
        </section>
      </div>

      <div class="mt-6 grid gap-6 xl:grid-cols-[2fr_1fr]">
        <section class="card" aria-labelledby="h-points">
          <h2 id="h-points" class="mb-4 text-xl font-bold">Routepunten (<?= count($points) ?>)</h2>
          <div class="max-h-[28rem] overflow-y-auto">
            <table class="table">
              <thead><tr><th scope="col">Tijd (s)</th><th scope="col">Breedtegraad</th><th scope="col">Lengtegraad</th><th scope="col"><span class="sr-only">Acties</span></th></tr></thead>
              <tbody>
              <?php foreach ($points as $p): ?>
                <tr>
                  <td class="tabular-nums"><button type="button" class="font-bold text-hua-blue underline" data-seek="<?= e((string)(float)$p['time_sec']) ?>"><?= number_format((float)$p['time_sec'], 2, ',', '') ?></button></td>
                  <td class="tabular-nums"><?= e($p['lat']) ?></td>
                  <td class="tabular-nums"><?= e($p['lng']) ?></td>
                  <td>
                    <form method="post">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                      <button class="btn text-sm" aria-label="Routepunt op <?= e((string)(float)$p['time_sec']) ?> seconden verwijderen">Verwijderen</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$points): ?>
                <tr><td colspan="4" class="p-6 text-center text-hua-muted">Nog geen routepunten.</td></tr>
              <?php endif; ?>
              </tbody>
            </table>
          </div>
        </section>

        <div class="space-y-6">
          <section class="card space-y-3" aria-labelledby="h-scale">
            <h2 id="h-scale" class="text-xl font-bold">Tijden aanpassen aan de film</h2>
            <p class="text-sm text-hua-muted">Is de film langer of korter dan de tijden in het CMS (bijvoorbeeld na een nieuwe versie van de video)? Dan rekent dit alle tijden van de route én de locaties in één keer om.</p>
            <form method="post" class="space-y-3">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="scale">
              <?php field('from', 'Huidige lengte in het CMS (s)', ['from' => number_format($maxEnd, 2, '.', '')], [], 'number', 'step="0.01" min="1" required'); ?>
              <?php field('to', 'Echte lengte van de film (s)', ['to' => ''], [], 'number', 'step="0.01" min="1" required'); ?>
              <button class="btn btn-red">Tijden omrekenen</button>
            </form>
          </section>

          <details class="card">
            <summary class="cursor-pointer font-bold text-hua-red">Alle routepunten verwijderen…</summary>
            <form method="post" class="mt-3">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="clear">
              <p class="mb-3 text-sm">Handig als je de route helemaal opnieuw wilt uitzetten. Dit kan niet ongedaan worden.</p>
              <button class="btn btn-red">Ja, alle <?= count($points) ?> punten verwijderen</button>
            </form>
          </details>
        </div>
      </div>
<?php layout_end($user, ['scripts' => ['../assets/js/cms/route-editor.js']]);
