<?php
// Gedeelde CMS-layout. Gebruik: layout_start('Titel', $user); ... layout_end();
declare(strict_types=1);

function layout_start(string $title, ?array $user = null): void
{
    $flash = $user ? flash() : null; ?>
<!doctype html>
<html lang="nl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> – CMS Ontmoet de Oudegracht</title>
  <link rel="stylesheet" href="../assets/css/output.css">
</head>
<body class="min-h-screen bg-stone-100 text-stone-900">
<?php if ($user): ?>
  <div class="flex min-h-screen">
    <nav class="w-56 shrink-0 bg-stone-900 p-4 text-stone-100" aria-label="CMS-menu">
      <p class="mb-6 font-bold">Oudegracht CMS</p>
      <ul class="space-y-2">
        <li><a class="hover:underline" href="index.php">Locaties</a></li>
        <li><a class="hover:underline" href="route.php">Route</a></li>
        <li><a class="hover:underline" href="settings.php">Instellingen</a></li>
        <li><a class="hover:underline" href="sounds.php">Geluiden</a></li>
        <?php if ($user['role'] === 'admin'): ?>
          <li><a class="hover:underline" href="users.php">Gebruikers</a></li>
        <?php endif; ?>
        <li class="pt-4"><a class="hover:underline" href="logout.php">Uitloggen (<?= e($user['name']) ?>)</a></li>
      </ul>
    </nav>
    <main class="flex-1 p-8">
      <h1 class="mb-6 text-2xl font-bold"><?= e($title) ?></h1>
      <?php if ($flash): ?>
        <p role="status" class="mb-4 rounded bg-green-100 p-3 text-green-900"><?= e($flash) ?></p>
      <?php endif; ?>
<?php else: ?>
  <main class="mx-auto max-w-sm p-8">
<?php endif;
}

function layout_end(?array $user = null): void
{
    echo $user ? "    </main>\n  </div>\n" : "  </main>\n";
    echo "</body>\n</html>\n";
}
