<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/csrf.php';

const SESSION_TIMEOUT = 30 * 60; // 30 min zonder activiteit
const MAX_ATTEMPTS    = 5;       // binnen
const ATTEMPT_WINDOW  = 15;      // minuten

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_set_cookie_params([
        'httponly' => true,
        'secure'   => !empty($_SERVER['HTTPS']),
        'samesite' => 'Lax',
    ]);
    session_start();

    if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > SESSION_TIMEOUT) {
        session_unset();
        session_destroy();
        session_start();
    }
    $_SESSION['last_activity'] = time();
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/** Bovenaan elke CMS-pagina. */
function requireLogin(?string $role = null): array
{
    start_session();
    $user = current_user();
    if ($user === null) {
        redirect('login.php');
    }
    // Elke keer vers uit de database: een verwijderde of gedegradeerde gebruiker verliest meteen zijn rechten
    $stmt = db()->prepare('SELECT id, name, email, role FROM users WHERE id = ?');
    $stmt->execute([$user['id']]);
    $user = $stmt->fetch();
    if (!$user) {
        logout();
        redirect('login.php');
    }
    $_SESSION['user'] = $user;
    if ($role !== null && $user['role'] !== $role) {
        http_response_code(403);
        exit('Geen toegang.');
    }
    return $user;
}

function is_blocked(string $email, string $ip): bool
{
    $stmt = db()->prepare(
        'SELECT COUNT(*) FROM login_attempts
         WHERE (email = ? OR ip_address = ?)
           AND attempted_at > (NOW() - INTERVAL ' . ATTEMPT_WINDOW . ' MINUTE)'
    );
    $stmt->execute([$email, $ip]);
    return (int)$stmt->fetchColumn() >= MAX_ATTEMPTS;
}

/** Geeft true bij succes. Altijd dezelfde foutmelding naar buiten. */
function attempt_login(string $email, string $password): bool
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    if (is_blocked($email, $ip)) {
        return false;
    }

    $stmt = db()->prepare('SELECT id, name, email, role, password_hash FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        db()->prepare('INSERT INTO login_attempts (email, ip_address) VALUES (?, ?)')->execute([$email, $ip]);
        return false;
    }

    db()->prepare('DELETE FROM login_attempts WHERE email = ? OR ip_address = ?')->execute([$email, $ip]);
    db()->prepare('UPDATE users SET last_login = NOW() WHERE id = ?')->execute([$user['id']]);

    session_regenerate_id(true);
    unset($user['password_hash']);
    $_SESSION['user'] = $user;
    return true;
}

function logout(): void
{
    start_session();
    $_SESSION = [];
    session_destroy();
}
