<?php
// Dashboard: alle locaties in route-volgorde
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/_layout.php';

$user = requireLogin();

$locations = db()->query(
    'SELECT l.id, l.code, l.title_nl, l.is_published, COUNT(i.id) AS image_count
     FROM locations l
     LEFT JOIN images i ON i.location_id = l.id
     GROUP BY l.id
     ORDER BY l.sort_order, l.start_time'
)->fetchAll();

layout_start('Locaties', $user); ?>
      <p class="mb-4"><a href="location-edit.php" class="rounded bg-stone-900 px-4 py-2 text-white">+ Nieuwe locatie</a></p>
      <table class="w-full bg-white text-left">
        <thead class="bg-stone-200">
          <tr><th class="p-2">Code</th><th class="p-2">Titel</th><th class="p-2">Beelden</th><th class="p-2">Status</th><th class="p-2"><span class="sr-only">Acties</span></th></tr>
        </thead>
        <tbody>
        <?php foreach ($locations as $loc): ?>
          <tr class="border-t">
            <td class="p-2"><?= e($loc['code']) ?></td>
            <td class="p-2"><?= e($loc['title_nl']) ?></td>
            <td class="p-2"><?= (int)$loc['image_count'] ?></td>
            <td class="p-2"><?= $loc['is_published'] ? 'Gepubliceerd' : 'Concept' ?></td>
            <td class="p-2"><a class="underline" href="location-edit.php?id=<?= (int)$loc['id'] ?>">Bewerken</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
<?php layout_end($user);
