<?php
// Veilig uploaden (TO §6): echte bestandstype via finfo, max. 5 MB, willekeurige nieuwe naam.
declare(strict_types=1);

require_once __DIR__ . '/db.php';

const UPLOAD_MAX_BYTES = 5 * 1024 * 1024;

const UPLOAD_TYPES = [
    'image' => ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'],
    'sound' => ['audio/mpeg' => 'mp3', 'audio/ogg' => 'ogg', 'application/ogg' => 'ogg'],
];

/**
 * Slaat een geüpload bestand op in uploads/.
 * Geeft [bestandsnaam, null] bij succes of [null, foutmelding in gewone taal].
 */
function handle_upload(?array $file, string $kind): array
{
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [null, 'Kies een bestand.'];
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE
        || $file['size'] > UPLOAD_MAX_BYTES) {
        return [null, 'Het bestand is te groot (maximaal 5 MB).'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return [null, 'Uploaden is mislukt. Probeer het opnieuw.'];
    }

    // Het echte type uit de inhoud, niet uit de bestandsnaam of de browser
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $allowed = UPLOAD_TYPES[$kind];
    if (!isset($allowed[$mime])) {
        $names = $kind === 'image' ? 'JPG, PNG of WebP' : 'MP3 of OGG';
        return [null, "Dit bestandstype is niet toegestaan. Gebruik $names."];
    }

    $name = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    $dir  = config()['upload_dir'];
    if (!is_dir($dir) || !move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return [null, 'Het bestand kon niet worden opgeslagen.'];
    }
    return [$name, null];
}

/** Verwijdert een bestand uit uploads/ (alleen een kale bestandsnaam, geen pad). */
function delete_upload(?string $name): void
{
    if (!$name || basename($name) !== $name) {
        return;
    }
    $path = config()['upload_dir'] . '/' . $name;
    if (is_file($path)) {
        unlink($path);
    }
}

function upload_url(string $name): string
{
    return '../' . config()['upload_url'] . '/' . rawurlencode($name);
}
