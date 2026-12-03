<?php
declare(strict_types=1);

/** Escapen voor HTML-uitvoer (tegen XSS). */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** JSON-antwoord voor de API. */
function json_response(mixed $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Taal uit ?lang=, alleen nl of en toegestaan. */
function current_lang(): string
{
    $lang = $_GET['lang'] ?? 'nl';
    return in_array($lang, ['nl', 'en'], true) ? $lang : 'nl';
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/** Eenmalige melding via de sessie. Type 'ok' (groen) of 'error' (rood). Zonder tekst: ophalen. */
function flash(?string $message = null, string $type = 'ok'): ?array
{
    if ($message !== null) {
        $_SESSION['flash'] = ['text' => $message, 'type' => $type];
        return null;
    }
    $msg = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($msg) ? $msg : null;
}

/** Validatiehulpjes – altijd op de server controleren. */
function valid_decimal(mixed $v, float $min, float $max): bool
{
    return is_numeric($v) && (float)$v >= $min && (float)$v <= $max;
}
