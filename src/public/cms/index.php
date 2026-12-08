<?php
// Dashboard: alle locaties in route-volgorde, met wat er nog ontbreekt
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/upload.php';
require_once __DIR__ . '/../../includes/i18n.php';
require_once __DIR__ . '/_layout.php';

$user = requireLogin();

$locations = db()->query(
    'SELECT l.id, l.code, l.type, l.title_nl, l.start_time, l.end_time, l.lat,
            l.is_published, l.updated_at, u.name AS updated_by_name,
            (SELECT COUNT(*) FROM images i WHERE i.location_id = l.id) AS image_count,
            (SELECT i.file_path FROM images i WHERE i.location_id = l.id ORDER BY i.sort_order, i.id LIMIT 1) AS thumb
     FROM locations l
     LEFT JOIN users u ON u.id = l.updated_by
     ORDER BY l.sort_order, l.start_time'
)->fetchAll();

// Per locatie: in welke actieve talen titel of tekst nog ontbreekt
$sources = array_filter(tr_sources(), fn($i) => $i['entity'] === 'location');
$missingLangs = [];
foreach (languages(true) as $l) {
    if ($l['code'] === SOURCE_LANG) continue;
    $map = tr_all($l['code']);
    foreach ($sources as $item) {
        if (tr_status($item, $map) === 'missing') $missingLangs[$item['id']][$l['code']] = $l['name_nl'];
    }
}

/** Seconden als m:ss, zoals in een videospeler. */
function mmss(float $s): string
{
    return sprintf('%d:%05.2f', intdiv((int)$s, 60), fmod($s, 60));
}

layout_start('Locaties', $user); ?>
      <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <p class="max-w-2xl text-hua-muted">Alle punten langs de route, in de volgorde van de film. Klik op een punt om de tekst, het moment in de film, de plek op de kaart en de beelden aan te passen.</p>
        <a href="location-edit.php" class="btn btn-red">+ Nieuwe locatie</a>
      </div>

      <div class="card overflow-x-auto p-0 md:p-0">
        <table class="table">
          <thead>
            <tr>
              <th scope="col">Nr.</th>
              <th scope="col"><span class="sr-only">Beeld</span></th>
              <th scope="col">Titel</th>
              <th scope="col">In de film</th>
              <th scope="col">Beelden</th>
              <th scope="col">Status</th>
              <th scope="col"><span class="sr-only">Acties</span></th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($locations as $loc):
              $todo = [];
              if (!$loc['image_count']) $todo[] = 'geen beelden';
              if (!empty($missingLangs[$loc['id']])) $todo[] = 'vertaling ontbreekt (' . implode(', ', $missingLangs[$loc['id']]) . ')';
              if ($loc['lat'] === null) $todo[] = 'geen plek op de kaart'; ?>
            <tr>
              <td><span class="code-badge" data-type="<?= e($loc['type']) ?>"><?= e($loc['code']) ?></span></td>
              <td class="w-24">
                <?php if ($loc['thumb']): ?>
                  <img src="<?= e(upload_url($loc['thumb'])) ?>" alt="" class="aspect-[4/3] w-20 rounded object-cover">
                <?php endif; ?>
              </td>
              <td>
                <a class="font-bold text-hua-ink underline decoration-hua-line underline-offset-4 hover:decoration-hua-red" href="location-edit.php?id=<?= (int)$loc['id'] ?>"><?= e($loc['title_nl']) ?></a>
                <?php if ($todo): ?><p class="text-sm text-hua-red"><?= e(ucfirst(implode(', ', $todo))) ?></p><?php endif; ?>
                <p class="text-xs text-hua-muted">Gewijzigd <?= e(date('d-m-Y H:i', strtotime($loc['updated_at']))) ?><?= $loc['updated_by_name'] ? ' door ' . e($loc['updated_by_name']) : '' ?></p>
              </td>
              <td class="whitespace-nowrap tabular-nums"><?= mmss((float)$loc['start_time']) ?> – <?= mmss((float)$loc['end_time']) ?></td>
              <td class="tabular-nums"><?= (int)$loc['image_count'] ?></td>
              <td><span class="pill <?= $loc['is_published'] ? 'pill-ok' : 'pill-draft' ?>"><?= $loc['is_published'] ? 'Gepubliceerd' : 'Concept' ?></span></td>
              <td><a class="btn text-sm" href="location-edit.php?id=<?= (int)$loc['id'] ?>">Bewerken</a></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$locations): ?>
            <tr><td colspan="7" class="p-6 text-center text-hua-muted">Nog geen locaties. Maak de eerste aan met <em>Nieuwe locatie</em>.</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
<?php layout_end($user);
