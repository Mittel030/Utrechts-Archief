<?php
// Vertalingen van één taal bekijken, nakijken en aanpassen. Links de Nederlandse tekst, rechts de vertaling.
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/translator.php';
require_once __DIR__ . '/_layout.php';

$user = requireLogin();

$code = (string)($_GET['lang'] ?? '');
$lang = null;
foreach (languages() as $l) {
    if ($l['code'] === $code && $code !== SOURCE_LANG) $lang = $l;
}
if (!$lang) redirect('talen.php');

$filter  = ($_GET['filter'] ?? '') === 'todo' ? 'todo' : 'all';
$sources = tr_sources();
$map     = tr_all($code);
$posted  = [];
$errors  = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $in = is_array($_POST['t'] ?? null) ? $_POST['t'] : [];
    $ok = is_array($_POST['ok'] ?? null) ? $_POST['ok'] : [];

    // Eerst alles controleren, dan pas opslaan
    foreach ($sources as $item) {
        $key = tr_key($item['entity'], $item['id'], $item['field']);
        if (!array_key_exists($key, $in)) continue; // niet op het formulier (filter)
        $value = trim(str_replace("\r\n", "\n", (string)$in[$key]));
        $posted[$key] = $value;
        if (mb_strlen($value) > $item['max']) {
            $errors[$key] = "{$item['group']} – {$item['label']}: maximaal {$item['max']} tekens.";
        }
    }

    if (!$errors) {
        $changed = 0;
        foreach ($sources as $item) {
            $key = tr_key($item['entity'], $item['id'], $item['field']);
            if (!array_key_exists($key, $posted)) continue;
            $old = $map[$key]['value'] ?? '';
            $value = $posted[$key];
            if ($value !== $old) {
                // Met de hand aangepast = nagekeken
                tr_save($item['entity'], $item['id'], $item['field'], $code, $value, $item['source'], false);
                $changed++;
            } elseif ($value !== '' && isset($ok[$key])) {
                // Ongewijzigd maar goedgekeurd: niet meer 'automatisch' of 'verouderd'
                tr_save($item['entity'], $item['id'], $item['field'], $code, $value, $item['source'], false);
                $changed++;
            }
        }
        flash($changed ? "$changed vertaling(en) opgeslagen." : 'Er was niets veranderd.');
        redirect('vertalingen.php?lang=' . urlencode($code) . ($filter === 'todo' ? '&filter=todo' : ''));
    }
}

$progress = tr_progress($sources, $code);

// Groeperen voor de weergave, met filter
$groups = [];
foreach ($sources as $item) {
    $item['key'] = tr_key($item['entity'], $item['id'], $item['field']);
    $item['status'] = tr_status($item, $map);
    if ($filter === 'todo' && $item['status'] === 'done') continue;
    $groups[$item['group']][] = $item;
}

$pills = [
    'missing' => ['Ontbreekt', 'bg-red-50 text-hua-red ring-1 ring-hua-red/30'],
    'stale'   => ['Verouderd: Nederlands is aangepast', 'bg-amber-50 text-amber-800 ring-1 ring-amber-300'],
    'auto'    => ['Automatisch, niet nagekeken', 'pill-draft'],
    'done'    => ['Nagekeken', 'pill-ok'],
];

layout_start('Vertalingen: ' . $lang['name_nl'], $user); ?>
      <p class="mb-6"><a href="talen.php" class="font-medium text-hua-blue underline">&larr; Terug naar alle talen</a></p>

      <div class="mb-6 flex flex-wrap items-center gap-3">
        <span class="pill <?= $lang['is_active'] ? 'pill-ok' : 'pill-draft' ?>"><?= $lang['is_active'] ? 'Staat aan in de app' : 'Staat uit: bezoekers zien deze taal nog niet' ?></span>
        <span class="text-hua-muted"><?= $progress['total'] - $progress['missing'] ?> van <?= $progress['total'] ?> vertaald
          · <?= $progress['stale'] ?> verouderd · <?= $progress['auto'] ?> niet nagekeken</span>
      </div>

      <div class="mb-6 flex flex-wrap items-center gap-2">
        <a class="btn text-sm" href="?lang=<?= e(urlencode($code)) ?>" <?= $filter === 'all' ? 'aria-current="page"' : '' ?>>Alles tonen</a>
        <a class="btn text-sm" href="?lang=<?= e(urlencode($code)) ?>&amp;filter=todo" <?= $filter === 'todo' ? 'aria-current="page"' : '' ?>>Alleen wat nog moet</a>
        <?php if (translator_available()): ?>
          <?php foreach (['missing' => [$progress['missing'], 'Ontbrekende automatisch vertalen'], 'stale' => [$progress['stale'], 'Verouderde opnieuw vertalen']] as $which => [$count, $label]):
              if (!$count) continue; ?>
          <form method="post" action="talen.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="auto">
            <input type="hidden" name="which" value="<?= $which ?>">
            <input type="hidden" name="code" value="<?= e($code) ?>">
            <input type="hidden" name="back" value="1">
            <button class="btn text-sm"><?= e($label) ?> (<?= $count ?>)</button>
          </form>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <?php error_summary($errors); ?>

      <?php if (!$groups): ?>
        <p class="card text-hua-muted">Alles is vertaald en nagekeken.</p>
      <?php else: ?>
      <form method="post" class="space-y-6" novalidate>
        <?= csrf_field() ?>
        <?php foreach ($groups as $group => $items): ?>
        <section class="card" aria-label="<?= e($group) ?>">
          <h2 class="mb-4 text-xl font-bold"><?= e($group) ?></h2>
          <div class="space-y-5">
          <?php foreach ($items as $item):
              $key = $item['key'];
              $id = 'f-' . md5($key);
              $value = $posted[$key] ?? ($map[$key]['value'] ?? '');
              $err = $errors[$key] ?? null;
              [$pillText, $pillClass] = $pills[$item['status']]; ?>
            <div class="grid gap-3 border-t border-hua-line pt-4 first:border-0 first:pt-0 lg:grid-cols-2" id="<?= e($item['entity'] . '-' . $item['id'] . '-' . $item['field']) ?>">
              <div>
                <p class="mb-1 text-sm font-bold text-hua-muted"><?= e($item['label']) ?> · Nederlands</p>
                <p class="rounded-lg bg-hua-grey p-3 whitespace-pre-line" lang="nl"><?= e($item['source']) ?></p>
              </div>
              <div>
                <div class="mb-1 flex flex-wrap items-center justify-between gap-2">
                  <label for="<?= $id ?>" class="text-sm font-bold"><?= e($item['label']) ?> · <?= e($lang['name_nl']) ?></label>
                  <span class="pill text-xs <?= $pillClass ?>"><?= e($pillText) ?></span>
                </div>
                <?php if ($item['multiline']): ?>
                  <textarea id="<?= $id ?>" name="t[<?= e($key) ?>]" rows="<?= min(12, max(3, (int)ceil(mb_strlen($item['source']) / 70))) ?>"
                            lang="<?= e($code) ?>" dir="<?= is_rtl($code) ? 'rtl' : 'ltr' ?>"
                            class="input <?= $err ? 'border-hua-red' : '' ?>" <?= $err ? 'aria-invalid="true"' : '' ?>><?= e($value) ?></textarea>
                <?php else: ?>
                  <input id="<?= $id ?>" name="t[<?= e($key) ?>]" value="<?= e($value) ?>" maxlength="<?= (int)$item['max'] ?>"
                         lang="<?= e($code) ?>" dir="<?= is_rtl($code) ? 'rtl' : 'ltr' ?>"
                         class="input <?= $err ? 'border-hua-red' : '' ?>" <?= $err ? 'aria-invalid="true"' : '' ?>>
                <?php endif; ?>
                <?php if ($err): ?><p class="mt-1 text-sm font-medium text-hua-red"><?= e($err) ?></p><?php endif; ?>
                <?php if (in_array($item['status'], ['auto', 'stale'], true)): ?>
                  <label class="mt-2 inline-flex items-center gap-2 text-sm">
                    <input type="checkbox" name="ok[<?= e($key) ?>]" value="1" class="size-5 accent-hua-green"> Nagekeken, klopt
                  </label>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
          </div>
        </section>
        <?php endforeach; ?>

        <div class="sticky bottom-0 -mx-4 flex flex-wrap items-center gap-4 border-t border-hua-line bg-hua-grey/95 px-4 py-4 md:-mx-8 md:px-8">
          <button class="btn btn-lg btn-red px-8">Vertalingen opslaan</button>
          <p class="text-sm text-hua-muted">Een aangepaste tekst telt als nagekeken. Maak je een veld leeg, dan toont de app daar de Nederlandse tekst.</p>
        </div>
      </form>
      <?php endif; ?>
<?php layout_end($user);
