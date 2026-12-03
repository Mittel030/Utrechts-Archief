<?php
// Talen: overzicht met voortgang, taal toevoegen, aan/uit zetten, automatisch vertalen, verwijderen.
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/translator.php';
require_once __DIR__ . '/../../includes/language_list.php';
require_once __DIR__ . '/_layout.php';

$user = requireLogin();

function language_by_code(string $code): ?array
{
    $stmt = db()->prepare('SELECT * FROM languages WHERE code = ?');
    $stmt->execute([$code]);
    return $stmt->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'add') {
        $code = (string)($_POST['code'] ?? '');
        if (!isset(LANGUAGE_LIST[$code])) {
            flash('Kies een taal uit de lijst.', 'error');
            redirect('talen.php');
        }
        if (language_by_code($code)) {
            flash('Deze taal staat er al.', 'error');
            redirect('talen.php');
        }
        [$name, $nameNl] = LANGUAGE_LIST[$code];
        $next = (int)db()->query('SELECT COALESCE(MAX(sort_order), 0) + 10 FROM languages')->fetchColumn();
        // Nieuwe taal staat eerst uit: bezoekers zien hem pas als de vertalingen klaar zijn
        db()->prepare('INSERT INTO languages (code, name, name_nl, is_active, sort_order) VALUES (?, ?, ?, 0, ?)')
            ->execute([$code, $name, $nameNl, $next]);

        $msg = "$nameNl toegevoegd.";
        $type = 'ok';
        if (translator_available()) {
            set_time_limit(180);
            try {
                $n = tr_auto_translate(tr_sources(), $code, 'missing');
                $msg .= " $n teksten automatisch vertaald. Kijk ze na en zet de taal daarna aan.";
            } catch (RuntimeException $e) {
                $msg .= ' Automatisch vertalen lukte niet: ' . $e->getMessage();
                $type = 'error';
            }
        } else {
            $msg .= ' Vul de vertalingen in en zet de taal daarna aan.';
        }
        flash($msg, $type);
        redirect('vertalingen.php?lang=' . urlencode($code));
    }

    $lang = language_by_code((string)($_POST['code'] ?? ''));
    if (!$lang || $lang['code'] === SOURCE_LANG) redirect('talen.php');

    if ($action === 'toggle') {
        $on = $lang['is_active'] ? 0 : 1;
        db()->prepare('UPDATE languages SET is_active = ? WHERE code = ?')->execute([$on, $lang['code']]);
        flash($lang['name_nl'] . ($on ? ' staat nu aan in de app.' : ' staat nu uit; bezoekers zien hem niet meer.'));
    } elseif ($action === 'auto') {
        $which = ($_POST['which'] ?? '') === 'stale' ? 'stale' : 'missing';
        set_time_limit(180);
        try {
            $n = tr_auto_translate(tr_sources(), $lang['code'], $which);
            flash($n ? "$n teksten automatisch vertaald naar het {$lang['name_nl']}. Kijk ze even na." : 'Er was niets te vertalen.');
        } catch (RuntimeException $e) {
            flash('Automatisch vertalen lukte niet: ' . $e->getMessage(), 'error');
        }
        if (isset($_POST['back'])) redirect('vertalingen.php?lang=' . urlencode($lang['code']));
    } elseif ($action === 'delete') {
        if ($user['role'] !== 'admin') {
            flash('Alleen een admin kan een taal verwijderen.', 'error');
        } else {
            db()->prepare('DELETE FROM languages WHERE code = ?')->execute([$lang['code']]); // vertalingen gaan mee (CASCADE)
            flash("{$lang['name_nl']} en alle vertalingen zijn verwijderd.");
        }
    }
    redirect('talen.php');
}

$languages = languages();
$sources = tr_sources();
$available = array_diff_key(LANGUAGE_LIST, array_flip(array_column($languages, 'code')));
uasort($available, fn($a, $b) => strcmp($a[1], $b[1]));

layout_start('Talen', $user); ?>
      <p class="mb-6 max-w-3xl text-hua-muted">
        Nederlands is de brontaal: die teksten pas je aan bij Locaties en bij Teksten en instellingen.
        Elke andere taal is een vertaling daarvan. Ontbreekt een vertaling, dan ziet de bezoeker de Nederlandse tekst.
      </p>

      <?php if (translator_available()): ?>
        <p class="mb-6 max-w-3xl rounded-lg border-l-4 border-hua-green bg-hua-green-light p-4">
          <strong>Automatisch vertalen staat aan</strong> (<?= e(translator_name()) ?>).
          Nieuwe en gewijzigde Nederlandse teksten worden meteen vertaald. Machinevertalingen krijgen het label
          <span class="pill pill-draft">Automatisch</span> tot iemand ze heeft nagekeken.
        </p>
      <?php else: ?>
        <p class="mb-6 max-w-3xl rounded-lg border-l-4 border-hua-line bg-white p-4">
          <strong>Automatisch vertalen staat uit.</strong> Je kunt alles met de hand vertalen.
          Wil je het aanzetten? Vul in <code>src/includes/config.php</code> bij <code>translator</code> een vertaaldienst in (zie README).
        </p>
      <?php endif; ?>

      <div class="grid gap-6 2xl:grid-cols-[2fr_1fr]">
        <section class="card overflow-x-auto" aria-labelledby="h-langs">
          <h2 id="h-langs" class="mb-4 text-xl font-bold">Talen in de app</h2>
          <table class="table">
            <thead><tr><th scope="col">Taal</th><th scope="col">Vertaald</th><th scope="col">In de app</th><th scope="col"><span class="sr-only">Acties</span></th></tr></thead>
            <tbody>
            <?php foreach ($languages as $l):
                $isSource = $l['code'] === SOURCE_LANG;
                $p = $isSource ? null : tr_progress($sources, $l['code']);
                $pct = $p && $p['total'] ? (int)floor(($p['total'] - $p['missing']) / $p['total'] * 100) : 100; ?>
              <tr>
                <td>
                  <p class="font-bold"><?= e($l['name_nl']) ?></p>
                  <p class="text-sm text-hua-muted" lang="<?= e($l['code']) ?>"><?= e($l['name']) ?> · <?= e($l['code']) ?></p>
                </td>
                <td class="min-w-48">
                  <?php if ($isSource): ?>
                    <span class="text-sm text-hua-muted">Brontaal</span>
                  <?php else: ?>
                    <div class="h-2 overflow-hidden rounded-full bg-hua-grey" role="img" aria-label="<?= $pct ?>% vertaald">
                      <div class="h-full rounded-full bg-hua-green" style="width: <?= $pct ?>%"></div>
                    </div>
                    <p class="mt-1 text-sm"><?= $p['total'] - $p['missing'] ?> van <?= $p['total'] ?> teksten</p>
                    <p class="text-sm text-hua-muted">
                      <?php
                      $bits = [];
                      if ($p['missing']) $bits[] = $p['missing'] . ' ontbreekt';
                      if ($p['stale']) $bits[] = $p['stale'] . ' verouderd';
                      if ($p['auto']) $bits[] = $p['auto'] . ' niet nagekeken';
                      echo e($bits ? implode(' · ', $bits) : 'Alles nagekeken');
                      ?>
                    </p>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ($isSource): ?>
                    <span class="pill pill-ok">Altijd aan</span>
                  <?php else: ?>
                    <form method="post">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="toggle">
                      <input type="hidden" name="code" value="<?= e($l['code']) ?>">
                      <button class="pill <?= $l['is_active'] ? 'pill-ok' : 'pill-draft' ?> cursor-pointer" aria-label="<?= e($l['name_nl']) ?> <?= $l['is_active'] ? 'uitzetten' : 'aanzetten' ?>">
                        <?= $l['is_active'] ? 'Aan' : 'Uit' ?>
                      </button>
                    </form>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if (!$isSource): ?>
                  <div class="flex flex-wrap items-start gap-2">
                    <a class="btn text-sm" href="vertalingen.php?lang=<?= e(urlencode($l['code'])) ?>">Vertalingen</a>
                    <?php if (translator_available() && $p['missing']): ?>
                      <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="auto">
                        <input type="hidden" name="which" value="missing">
                        <input type="hidden" name="code" value="<?= e($l['code']) ?>">
                        <button class="btn text-sm">Ontbrekende vertalen</button>
                      </form>
                    <?php endif; ?>
                    <?php if ($user['role'] === 'admin'): ?>
                    <details>
                      <summary class="btn cursor-pointer list-none text-sm text-hua-red">Verwijderen…</summary>
                      <form method="post" class="mt-2 max-w-xs rounded-lg bg-red-50 p-3">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="code" value="<?= e($l['code']) ?>">
                        <p class="mb-2 text-sm">Alle vertalingen in het <?= e($l['name_nl']) ?> worden verwijderd. Dit kan niet ongedaan worden. Alleen verbergen? Zet de taal dan uit.</p>
                        <button class="btn btn-red text-sm">Ja, verwijderen</button>
                      </form>
                    </details>
                    <?php endif; ?>
                  </div>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </section>

        <section class="card self-start" aria-labelledby="h-add">
          <h2 id="h-add" class="mb-4 text-xl font-bold">Taal toevoegen</h2>
          <form method="post" class="space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <div>
              <label for="code" class="mb-1 block font-bold">Taal</label>
              <select id="code" name="code" class="input" required>
                <option value="">Kies een taal…</option>
                <?php foreach ($available as $code => [$name, $nameNl]): ?>
                  <option value="<?= e($code) ?>"><?= e($nameNl) ?> (<?= e($name) ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
            <p class="text-sm text-hua-muted">
              De taal staat eerst <strong>uit</strong>, zodat bezoekers hem pas zien als alles klaar is.
              <?= translator_available() ? 'Alle teksten worden meteen automatisch vertaald; dat kan even duren.' : 'Daarna vul je de vertalingen in.' ?>
            </p>
            <button class="btn btn-red">Toevoegen</button>
          </form>
        </section>
      </div>
<?php layout_end($user);
