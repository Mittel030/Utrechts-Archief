<?php
// Geluidseffecten vervangen of uitzetten (TO §7: korte effecten, geen muziek).
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/upload.php';
require_once __DIR__ . '/_layout.php';

$user = requireLogin();

const SOUND_INFO = [
    'tap'    => ['Tik', 'Klinkt als de bezoeker op een punt op de kaart of in de balk tikt.'],
    'point'  => ['Nieuwe plek', 'Klinkt als de boot bij een nieuwe plek langs de gracht komt.'],
    'bridge' => ['Brug', 'Klinkt als de boot bij een brug komt.'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash('Het bestand is te groot (maximaal 5 MB). Er is niets opgeslagen.', 'error');
        redirect('sounds.php');
    }
    csrf_check();
    $key = (string)($_POST['sound_key'] ?? '');
    if (!isset(SOUND_INFO[$key])) redirect('sounds.php');

    $stmt = db()->prepare('SELECT file_path FROM sounds WHERE sound_key = ?');
    $stmt->execute([$key]);
    $old = $stmt->fetchColumn() ?: null;
    $label = SOUND_INFO[$key][0];

    switch ($_POST['action'] ?? '') {
        case 'upload':
            [$name, $err] = handle_upload($_FILES['file'] ?? null, 'sound');
            if ($err) {
                flash("Geluid '$label' niet vervangen: $err", 'error');
                redirect('sounds.php');
            }
            db()->prepare(
                'INSERT INTO sounds (sound_key, file_path, is_active) VALUES (?, ?, 1)
                 ON DUPLICATE KEY UPDATE file_path = VALUES(file_path), is_active = 1'
            )->execute([$key, $name]);
            delete_upload($old);
            flash("Geluid '$label' vervangen en aangezet.");
            break;

        case 'toggle':
            db()->prepare('UPDATE sounds SET is_active = 1 - is_active WHERE sound_key = ?')->execute([$key]);
            flash("Geluid '$label' aangepast.");
            break;

        case 'remove':
            db()->prepare('UPDATE sounds SET file_path = NULL WHERE sound_key = ?')->execute([$key]);
            delete_upload($old);
            flash("Bestand van geluid '$label' verwijderd.");
            break;
    }
    redirect('sounds.php');
}

$sounds = [];
foreach (db()->query('SELECT sound_key, file_path, is_active FROM sounds') as $s) {
    $sounds[$s['sound_key']] = $s;
}

layout_start('Geluiden', $user); ?>
      <p class="mb-6 max-w-3xl text-hua-muted">Korte geluidseffecten maken de app levendiger. Gebruik korte geluiden (MP3 of OGG, maximaal 5 MB), geen muziek. Bezoekers kunnen het geluid altijd uitzetten met de knop in de app.</p>

      <div class="grid max-w-5xl gap-6 lg:grid-cols-3">
      <?php foreach (SOUND_INFO as $key => [$label, $help]):
          $s = $sounds[$key] ?? ['file_path' => null, 'is_active' => 0];
          $on = $s['is_active'] && $s['file_path']; ?>
        <section class="card flex flex-col gap-4" aria-labelledby="h-<?= $key ?>">
          <div class="flex items-center justify-between gap-2">
            <h2 id="h-<?= $key ?>" class="text-xl font-bold"><?= e($label) ?></h2>
            <span class="pill <?= $on ? 'pill-ok' : 'pill-draft' ?>"><?= $on ? 'Aan' : 'Uit' ?></span>
          </div>
          <p class="text-sm text-hua-muted"><?= e($help) ?></p>

          <?php if ($s['file_path']): ?>
            <audio controls preload="none" class="w-full" src="<?= e(upload_url($s['file_path'])) ?>"></audio>
            <div class="flex flex-wrap gap-2">
              <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="sound_key" value="<?= $key ?>">
                <input type="hidden" name="action" value="toggle">
                <button class="btn text-sm"><?= $s['is_active'] ? 'Uitzetten' : 'Aanzetten' ?></button>
              </form>
              <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="sound_key" value="<?= $key ?>">
                <input type="hidden" name="action" value="remove">
                <button class="btn text-sm text-hua-red">Bestand verwijderen</button>
              </form>
            </div>
          <?php else: ?>
            <p class="rounded-lg bg-hua-grey p-3 text-sm">Nog geen geluid. Zonder bestand blijft dit geluid stil.</p>
          <?php endif; ?>

          <form method="post" enctype="multipart/form-data" class="mt-auto space-y-2 border-t border-hua-line pt-4">
            <?= csrf_field() ?>
            <input type="hidden" name="sound_key" value="<?= $key ?>">
            <input type="hidden" name="action" value="upload">
            <input type="hidden" name="MAX_FILE_SIZE" value="<?= UPLOAD_MAX_BYTES ?>">
            <label class="block text-sm font-bold"><?= $s['file_path'] ? 'Vervangen door' : 'Geluid uploaden' ?>
              <input name="file" type="file" accept="audio/mpeg,audio/ogg,.mp3,.ogg" required class="input mt-1 font-normal"></label>
            <button class="btn btn-red text-sm">Uploaden</button>
          </form>
        </section>
      <?php endforeach; ?>
      </div>
<?php layout_end($user);
