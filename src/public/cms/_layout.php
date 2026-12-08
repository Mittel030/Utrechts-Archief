<?php
// Gedeelde CMS-layout en formulierhulpjes.
// Gebruik: layout_start('Titel', $user, ['leaflet' => true]); ... layout_end($user, ['scripts' => ['x.js']]);
declare(strict_types=1);

function nav_link(string $href, string $label): void
{
    $current = basename($_SERVER['SCRIPT_NAME']);
    $active  = $current === $href
            || ($href === 'index.php' && $current === 'location-edit.php')
            || ($href === 'talen.php' && $current === 'vertalingen.php'); ?>
        <li><a href="<?= e($href) ?>" <?= $active ? 'aria-current="page"' : '' ?>
               class="block rounded-lg px-3 py-2 font-medium hover:bg-white/10 aria-[current=page]:bg-white aria-[current=page]:text-hua-red"><?= e($label) ?></a></li>
<?php }

function layout_start(string $title, ?array $user = null, array $opts = []): void
{
    $flash = $user ? flash() : null; ?>
<!doctype html>
<html lang="nl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> – CMS Ontmoet de Oudegracht</title>
  <link rel="icon" href="../assets/img/boot.svg" type="image/svg+xml">
  <?php if (!empty($opts['leaflet'])): ?>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" defer></script>
  <?php endif; ?>
  <link rel="stylesheet" href="../assets/css/output.css">
</head>
<body class="min-h-screen bg-hua-grey font-sans text-hua-ink">
<?php if ($user): ?>
  <div class="flex min-h-screen flex-col md:flex-row">
    <nav class="shrink-0 bg-hua-red p-4 text-white md:w-60" aria-label="CMS-menu">
      <a href="index.php" class="mb-6 flex items-center gap-3">
        <img src="../assets/img/logo-hua.svg" alt="" class="size-12">
        <span class="font-bold leading-tight">Ontmoet de<br>Oudegracht</span>
      </a>
      <ul class="flex flex-wrap gap-1 md:flex-col">
        <?php
        nav_link('index.php', 'Locaties');
        nav_link('route.php', 'Route');
        nav_link('settings.php', 'Teksten en instellingen');
        nav_link('talen.php', 'Talen');
        nav_link('sounds.php', 'Geluiden');
        if ($user['role'] === 'admin') nav_link('users.php', 'Gebruikers');
        ?>
      </ul>
      <div class="mt-8 border-t border-white/30 pt-4 text-sm">
        <p>Ingelogd als <strong><?= e($user['name']) ?></strong></p>
        <p class="mt-2 flex gap-4">
          <a class="underline" href="../" target="_blank" rel="noopener">Bekijk de app</a>
          <a class="underline" href="logout.php">Uitloggen</a>
        </p>
      </div>
    </nav>
    <main class="min-w-0 flex-1 p-4 md:p-8">
      <h1 class="mb-6 text-3xl font-bold"><?= e($title) ?></h1>
      <?php if ($flash && $flash['type'] === 'error'): ?>
        <p role="alert" class="mb-6 rounded-lg border-l-4 border-hua-red bg-red-50 p-4 font-medium text-hua-red"><?= e($flash['text']) ?></p>
      <?php elseif ($flash): ?>
        <p role="status" class="mb-6 rounded-lg border-l-4 border-hua-green bg-hua-green-light p-4 font-medium text-hua-green"><?= e($flash['text']) ?></p>
      <?php endif; ?>
<?php else: ?>
  <main class="mx-auto max-w-sm p-8">
<?php endif;
}

function layout_end(?array $user = null, array $opts = []): void
{
    echo $user ? "    </main>\n  </div>\n" : "  </main>\n";
    foreach ($opts['scripts'] ?? [] as $src) {
        echo '  <script type="module" src="' . e($src) . '"></script>' . "\n";
    }
    echo "</body>\n</html>\n";
}

/** Tekstveld met label en foutmelding bij het veld (TO §8). */
function field(string $name, string $label, array $values, array $errors, string $type = 'text', string $extra = ''): void
{
    $err = $errors[$name] ?? null; ?>
      <div>
        <label for="<?= e($name) ?>" class="mb-1 block font-bold"><?= e($label) ?></label>
        <input id="<?= e($name) ?>" name="<?= e($name) ?>" type="<?= e($type) ?>" value="<?= e((string)($values[$name] ?? '')) ?>" <?= $extra ?>
               class="input <?= $err ? 'border-hua-red' : '' ?>"
               <?= $err ? 'aria-invalid="true" aria-describedby="' . e($name) . '-err"' : '' ?>>
        <?php if ($err): ?><p id="<?= e($name) ?>-err" class="mt-1 text-sm font-medium text-hua-red"><?= e($err) ?></p><?php endif; ?>
      </div>
<?php }

/** Tekstvak (textarea) met label en foutmelding. */
function textarea_field(string $name, string $label, array $values, array $errors, int $rows = 5): void
{
    $err = $errors[$name] ?? null; ?>
      <div>
        <label for="<?= e($name) ?>" class="mb-1 block font-bold"><?= e($label) ?></label>
        <textarea id="<?= e($name) ?>" name="<?= e($name) ?>" rows="<?= $rows ?>"
                  class="input <?= $err ? 'border-hua-red' : '' ?>"
                  <?= $err ? 'aria-invalid="true" aria-describedby="' . e($name) . '-err"' : '' ?>><?= e((string)($values[$name] ?? '')) ?></textarea>
        <?php if ($err): ?><p id="<?= e($name) ?>-err" class="mt-1 text-sm font-medium text-hua-red"><?= e($err) ?></p><?php endif; ?>
      </div>
<?php }

/** Samenvatting van fouten bovenaan een formulier. */
function error_summary(array $errors): void
{
    if (!$errors) return; ?>
      <div role="alert" class="mb-6 rounded-lg border-l-4 border-hua-red bg-red-50 p-4 text-hua-red">
        <p class="font-bold">Niet opgeslagen. Controleer de velden hieronder:</p>
        <ul class="mt-1 list-disc pl-5">
          <?php foreach ($errors as $msg): ?><li><?= e($msg) ?></li><?php endforeach; ?>
        </ul>
      </div>
<?php }
