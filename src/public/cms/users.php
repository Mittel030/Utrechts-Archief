<?php
// Gebruikersbeheer (alleen admin): toevoegen, rol wijzigen, wachtwoord resetten, verwijderen.
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/_layout.php';

$user = requireLogin('admin');

const MIN_PASSWORD = 12;

function admin_count(): int
{
    return (int)db()->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
}

function user_by_id(int $id): ?array
{
    $stmt = db()->prepare('SELECT id, name, email, role FROM users WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

$new = ['name' => '', 'email' => '', 'role' => 'editor'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'create') {
        $new['name']  = trim((string)($_POST['name'] ?? ''));
        $new['email'] = mb_strtolower(trim((string)($_POST['email'] ?? '')));
        $new['role']  = (string)($_POST['role'] ?? 'editor');
        $pass  = (string)($_POST['password'] ?? '');
        $pass2 = (string)($_POST['password2'] ?? '');

        if ($new['name'] === '' || mb_strlen($new['name']) > 100) $errors['name'] = 'Naam: vul een naam in (maximaal 100 tekens).';
        if (!filter_var($new['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($new['email']) > 255) $errors['email'] = 'E-mail: vul een geldig e-mailadres in.';
        if (!in_array($new['role'], ['admin', 'editor'], true)) $errors['role'] = 'Kies een rol.';
        if (mb_strlen($pass) < MIN_PASSWORD) $errors['password'] = 'Wachtwoord: gebruik minimaal ' . MIN_PASSWORD . ' tekens.';
        elseif ($pass !== $pass2) $errors['password2'] = 'De twee wachtwoorden zijn niet hetzelfde.';

        if (!$errors) {
            $exists = db()->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
            $exists->execute([$new['email']]);
            if ($exists->fetchColumn()) $errors['email'] = 'E-mail: er is al een gebruiker met dit e-mailadres.';
        }
        if (!$errors) {
            db()->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)')
                ->execute([$new['name'], $new['email'], password_hash($pass, PASSWORD_DEFAULT), $new['role']]);
            flash("Gebruiker {$new['name']} toegevoegd.");
            redirect('users.php');
        }
    } else {
        $target = user_by_id((int)($_POST['id'] ?? 0));
        if (!$target) redirect('users.php');

        if ($action === 'role') {
            $role = (string)($_POST['role'] ?? '');
            if (!in_array($role, ['admin', 'editor'], true)) redirect('users.php');
            if ($target['role'] === 'admin' && $role !== 'admin' && admin_count() <= 1) {
                flash('Er moet minstens één admin overblijven.', 'error');
            } elseif ((int)$target['id'] === (int)$user['id'] && $role !== 'admin') {
                flash('Je kunt je eigen adminrechten niet afnemen. Vraag een andere admin.', 'error');
            } else {
                db()->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$role, $target['id']]);
                flash("Rol van {$target['name']} aangepast.");
            }
        } elseif ($action === 'password') {
            $pass = (string)($_POST['password'] ?? '');
            if (mb_strlen($pass) < MIN_PASSWORD) {
                flash('Wachtwoord niet gewijzigd: gebruik minimaal ' . MIN_PASSWORD . ' tekens.', 'error');
            } else {
                db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                    ->execute([password_hash($pass, PASSWORD_DEFAULT), $target['id']]);
                flash("Nieuw wachtwoord ingesteld voor {$target['name']}.");
            }
        } elseif ($action === 'delete') {
            if ((int)$target['id'] === (int)$user['id']) {
                flash('Je kunt jezelf niet verwijderen.', 'error');
            } elseif ($target['role'] === 'admin' && admin_count() <= 1) {
                flash('Er moet minstens één admin overblijven.', 'error');
            } else {
                db()->prepare('DELETE FROM users WHERE id = ?')->execute([$target['id']]); // locaties houden hun inhoud (SET NULL)
                flash("Gebruiker {$target['name']} verwijderd.");
            }
        }
        redirect('users.php');
    }
}

$users = db()->query('SELECT id, name, email, role, last_login, created_at FROM users ORDER BY name')->fetchAll();

layout_start('Gebruikers', $user); ?>
      <p class="mb-6 max-w-3xl text-hua-muted"><strong class="text-hua-ink">Redacteur</strong>: beheert locaties, beelden, route, teksten en geluiden. <strong class="text-hua-ink">Admin</strong>: kan daarnaast gebruikers beheren.</p>

      <div class="grid gap-6 2xl:grid-cols-[2fr_1fr]">
        <section class="card overflow-x-auto" aria-labelledby="h-users">
          <h2 id="h-users" class="mb-4 text-xl font-bold">Alle gebruikers (<?= count($users) ?>)</h2>
          <table class="table">
            <thead><tr><th scope="col">Naam</th><th scope="col">Rol</th><th scope="col">Laatst ingelogd</th><th scope="col"><span class="sr-only">Acties</span></th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): $self = (int)$u['id'] === (int)$user['id']; ?>
              <tr>
                <td>
                  <p class="font-bold"><?= e($u['name']) ?><?= $self ? ' <span class="font-normal text-hua-muted">(jij)</span>' : '' ?></p>
                  <p class="text-sm text-hua-muted"><?= e($u['email']) ?></p>
                </td>
                <td>
                  <form method="post" class="flex items-center gap-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="role">
                    <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                    <label class="sr-only" for="role-<?= (int)$u['id'] ?>">Rol van <?= e($u['name']) ?></label>
                    <select id="role-<?= (int)$u['id'] ?>" name="role" class="input w-auto py-1" <?= $self ? 'disabled' : '' ?>>
                      <option value="editor" <?= $u['role'] === 'editor' ? 'selected' : '' ?>>Redacteur</option>
                      <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                    </select>
                    <?php if (!$self): ?><button class="btn text-sm">Wijzig</button><?php endif; ?>
                  </form>
                </td>
                <td class="text-sm"><?= $u['last_login'] ? e(date('d-m-Y H:i', strtotime($u['last_login']))) : 'Nog nooit' ?></td>
                <td>
                  <details>
                    <summary class="btn cursor-pointer list-none text-sm">Meer…</summary>
                    <div class="mt-2 space-y-3 rounded-lg bg-hua-grey p-3">
                      <form method="post" class="space-y-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="password">
                        <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                        <label class="block text-sm font-bold">Nieuw wachtwoord (min. <?= MIN_PASSWORD ?> tekens)
                          <input name="password" type="password" minlength="<?= MIN_PASSWORD ?>" autocomplete="new-password" required class="input mt-1 font-normal"></label>
                        <button class="btn text-sm">Wachtwoord instellen</button>
                      </form>
                      <?php if (!$self): ?>
                      <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                        <button class="btn btn-red text-sm">Gebruiker verwijderen</button>
                      </form>
                      <?php endif; ?>
                    </div>
                  </details>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </section>

        <section class="card" aria-labelledby="h-new">
          <h2 id="h-new" class="mb-4 text-xl font-bold">Gebruiker toevoegen</h2>
          <?php error_summary($errors); ?>
          <form method="post" class="space-y-4" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <?php field('name', 'Naam', $new, $errors, 'text', 'maxlength="100" autocomplete="off"'); ?>
            <?php field('email', 'E-mail', $new, $errors, 'email', 'maxlength="255" autocomplete="off"'); ?>
            <fieldset>
              <legend class="mb-1 font-bold">Rol</legend>
              <div class="flex flex-wrap gap-2">
                <label class="choice"><input type="radio" name="role" value="editor" <?= $new['role'] !== 'admin' ? 'checked' : '' ?>> Redacteur</label>
                <label class="choice"><input type="radio" name="role" value="admin" <?= $new['role'] === 'admin' ? 'checked' : '' ?>> Admin</label>
              </div>
            </fieldset>
            <?php field('password', 'Wachtwoord (min. ' . MIN_PASSWORD . ' tekens)', [], $errors, 'password', 'minlength="' . MIN_PASSWORD . '" autocomplete="new-password"'); ?>
            <?php field('password2', 'Wachtwoord herhalen', [], $errors, 'password', 'autocomplete="new-password"'); ?>
            <button class="btn btn-red">Toevoegen</button>
          </form>
        </section>
      </div>
<?php layout_end($user);
