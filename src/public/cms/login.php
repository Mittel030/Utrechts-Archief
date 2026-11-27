<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/_layout.php';

start_session();
if (current_user()) {
    redirect('index.php');
}

$error = null;
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email    = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if (attempt_login($email, $password)) {
        redirect('index.php');
    }
    // Altijd dezelfde melding, ook bij blokkade of onbekend account
    $error = 'E-mail of wachtwoord onjuist.';
}

layout_start('Inloggen'); ?>
    <h1 class="mb-6 text-2xl font-bold">CMS – Inloggen</h1>
    <form method="post" class="space-y-4" novalidate>
      <?= csrf_field() ?>
      <?php if ($error): ?>
        <p role="alert" class="rounded bg-red-100 p-3 text-red-900"><?= e($error) ?></p>
      <?php endif; ?>
      <div>
        <label for="email" class="block font-medium">E-mail</label>
        <input id="email" name="email" type="email" required autocomplete="username"
               value="<?= e($email) ?>" class="w-full rounded border p-2">
      </div>
      <div>
        <label for="password" class="block font-medium">Wachtwoord</label>
        <input id="password" name="password" type="password" required autocomplete="current-password"
               class="w-full rounded border p-2">
      </div>
      <button class="w-full rounded bg-stone-900 p-3 font-bold text-white">Inloggen</button>
    </form>
<?php layout_end();
