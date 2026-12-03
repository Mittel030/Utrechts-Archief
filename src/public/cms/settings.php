<?php
// Teksten en instellingen: intro, colofon, demomodus (TO §7).
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/translator.php';
require_once __DIR__ . '/_layout.php';

$user = requireLogin();

$keys = ['intro_text' => 'Welkomstscherm', 'colofon_text' => 'Colofon'];
$values = [];
foreach (db()->query('SELECT setting_key, value FROM settings') as $row) {
    $values[$row['setting_key']] = $row['value'];
}
$values['idle_timeout'] ??= '60';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($keys as $k => $label) {
        $values[$k] = trim((string)($_POST[$k] ?? ''));
        if ($values[$k] === '') $errors[$k] = "$label: vul de tekst in.";
        elseif (mb_strlen($values[$k]) > 3000) $errors[$k] = "$label: maximaal 3000 tekens.";
    }
    $values['idle_timeout'] = trim((string)($_POST['idle_timeout'] ?? ''));
    if (!ctype_digit($values['idle_timeout']) || (int)$values['idle_timeout'] < 15 || (int)$values['idle_timeout'] > 3600) {
        $errors['idle_timeout'] = 'Demomodus: vul een aantal seconden in tussen 15 en 3600.';
    }

    if (!$errors) {
        $stmt = db()->prepare(
            'INSERT INTO settings (setting_key, value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE value = VALUES(value)'
        );
        foreach (array_keys($keys) as $k) {
            $stmt->execute([$k, $values[$k]]);
        }
        $stmt->execute(['idle_timeout', (string)(int)$values['idle_timeout']]);
        flash(...save_message('Opgeslagen.', tr_sync_after_save(fn($i) => $i['entity'] === 'setting')));
        redirect('settings.php');
    }
}

layout_start('Teksten en instellingen', $user); ?>
      <?php error_summary($errors); ?>
      <p class="mb-6 max-w-4xl text-hua-muted">Hier staan de Nederlandse teksten. Engels en andere talen beheer je onder <a class="font-bold text-hua-blue underline" href="talen.php">Talen</a>.</p>
      <form method="post" class="max-w-4xl space-y-6" novalidate>
        <?= csrf_field() ?>

        <section class="card space-y-4" aria-labelledby="h-intro">
          <h2 id="h-intro" class="text-xl font-bold">Welkomstscherm</h2>
          <p class="text-sm text-hua-muted">Deze tekst ziet de bezoeker als eerste. Leg kort uit wat de app is en hoe je hem gebruikt.</p>
          <?php textarea_field('intro_text', 'Tekst', $values, $errors, 4); ?>
        </section>

        <section class="card space-y-4" aria-labelledby="h-colofon">
          <h2 id="h-colofon" class="text-xl font-bold">Colofon</h2>
          <p class="text-sm text-hua-muted">Informatie over Het Utrechts Archief, de app en de makers. Witregels blijven behouden.</p>
          <?php textarea_field('colofon_text', 'Tekst', $values, $errors, 6); ?>
        </section>

        <section class="card space-y-4" aria-labelledby="h-demo">
          <h2 id="h-demo" class="text-xl font-bold">Demomodus</h2>
          <p class="text-sm text-hua-muted">Raakt niemand het scherm aan, dan speelt de film na deze tijd vanzelf af (zonder geluid). Elke aanraking stopt de demomodus.</p>
          <div class="max-w-xs"><?php field('idle_timeout', 'Wachttijd in seconden', $values, $errors, 'number', 'min="15" max="3600" step="1"'); ?></div>
        </section>

        <button class="btn btn-lg btn-red px-8">Opslaan</button>
      </form>
<?php layout_end($user);
