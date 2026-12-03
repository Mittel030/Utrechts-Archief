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
    <div class="mt-[10vh] overflow-hidden rounded-2xl bg-white shadow-lg ring-1 ring-hua-line">
      <div class="flex items-center gap-4 bg-hua-red p-5 text-white">
        <img src="../assets/img/logo-hua.svg" alt="Het Utrechts Archief" class="size-14">
        <p class="font-bold leading-tight">Ontmoet de Oudegracht<br><span class="font-normal">Beheer</span></p>
      </div>
      <form method="post" class="space-y-4 p-6" novalidate>
        <h1 class="text-2xl font-bold">Inloggen</h1>
        <?= csrf_field() ?>
        <?php if ($error): ?>
          <p role="alert" class="rounded-lg border-l-4 border-hua-red bg-red-50 p-3 font-medium text-hua-red"><?= e($error) ?></p>
        <?php endif; ?>
        <div>
          <label for="email" class="mb-1 block font-bold">E-mail</label>
          <input id="email" name="email" type="email" required autocomplete="username"
                 value="<?= e($email) ?>" class="input">
        </div>
        <div>
          <label for="password" class="mb-1 block font-bold">Wachtwoord</label>
          <input id="password" name="password" type="password" required autocomplete="current-password" class="input">
        </div>
        <button class="btn btn-lg btn-red w-full">Inloggen</button>
      </form>
    </div>
<?php layout_end();
