<?php
// Automatisch vertalen vanuit het Nederlands. De dienst kies je in config.php:
//   'translator' => ['provider' => 'deepl', 'deepl_key' => '...']                 DeepL (gratis account: 500.000 tekens/maand)
//   'translator' => ['provider' => 'libretranslate', 'libretranslate_url' => '...'] eigen LibreTranslate-server (open source)
//   'translator' => ['provider' => 'demo']   alleen om te testen: zet [DE] voor de tekst, vertaalt niet echt
//   geen of lege provider: automatisch vertalen staat uit, vertalen gaat met de hand.
// Machinevertalingen worden als 'automatisch' bewaard, zodat een redacteur ze kan nakijken.
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/i18n.php';

const TRANSLATOR_TIMEOUT = 30;   // seconden per verzoek
const TRANSLATOR_BATCH   = 40;   // teksten per verzoek

function translator_config(): array
{
    return (config()['translator'] ?? []) + ['provider' => ''];
}

function translator_available(): bool
{
    $c = translator_config();
    return match ($c['provider']) {
        'deepl'          => !empty($c['deepl_key']),
        'libretranslate' => !empty($c['libretranslate_url']),
        'demo'           => true,
        default          => false,
    };
}

function translator_name(): string
{
    return match (translator_config()['provider']) {
        'deepl' => 'DeepL', 'libretranslate' => 'LibreTranslate', 'demo' => 'demomodus (geen echte vertaling)', default => '',
    };
}

/**
 * Vertaal een lijst Nederlandse teksten naar $target. Geeft de vertalingen in dezelfde volgorde.
 * Witregels blijven behouden: alinea's worden los vertaald en weer samengevoegd.
 * Gooit RuntimeException met een Nederlandse foutmelding.
 */
function translate_texts(array $texts, string $target): array
{
    if (!translator_available()) throw new RuntimeException('Automatisch vertalen staat uit (zie config.php).');

    // Alle alinea's plat in één lijst, met onthouden waar ze vandaan komen
    $parts = [];
    $layout = [];
    foreach (array_values($texts) as $i => $text) {
        $paras = preg_split('/(\n\s*\n)/', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
        foreach ($paras as $j => $p) {
            if ($j % 2 === 1 || trim($p) === '') { $layout[$i][] = ['raw', $p]; continue; }
            $layout[$i][] = ['t', count($parts)];
            $parts[] = $p;
        }
    }

    $done = [];
    foreach (array_chunk($parts, TRANSLATOR_BATCH) as $chunk) {
        array_push($done, ...translator_call($chunk, $target));
    }

    $out = [];
    foreach ($layout as $i => $pieces) {
        $out[$i] = implode('', array_map(fn($p) => $p[0] === 'raw' ? $p[1] : $done[$p[1]], $pieces));
    }
    return $out;
}

function translator_call(array $texts, string $target): array
{
    $c = translator_config();
    switch ($c['provider']) {
        case 'demo':
            return array_map(fn($t) => '[' . strtoupper($target) . '] ' . $t, $texts);

        case 'deepl':
            $key = (string)$c['deepl_key'];
            $host = str_ends_with($key, ':fx') ? 'https://api-free.deepl.com' : 'https://api.deepl.com';
            $res = translator_post($host . '/v2/translate', [
                'text' => $texts, 'source_lang' => 'NL', 'target_lang' => deepl_target($target), 'preserve_formatting' => true,
            ], ['Authorization: DeepL-Auth-Key ' . $key]);
            $list = array_column($res['translations'] ?? [], 'text');
            break;

        case 'libretranslate':
            $res = translator_post(rtrim((string)$c['libretranslate_url'], '/') . '/translate', [
                'q' => $texts, 'source' => SOURCE_LANG, 'target' => $target, 'format' => 'text',
                'api_key' => (string)($c['libretranslate_key'] ?? ''),
            ]);
            $list = $res['translatedText'] ?? [];
            break;

        default:
            throw new RuntimeException('Onbekende vertaaldienst in config.php.');
    }
    if (!is_array($list) || count($list) !== count($texts)) {
        throw new RuntimeException('De vertaaldienst gaf een onverwacht antwoord.');
    }
    return array_map('strval', $list);
}

/** DeepL wil voor sommige talen een variant. */
function deepl_target(string $lang): string
{
    return match ($lang) { 'en' => 'EN-GB', 'pt' => 'PT-PT', 'zh' => 'ZH-HANS', default => strtoupper($lang) };
}

function translator_post(string $url, array $body, array $headers = []): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($body, JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER     => array_merge(['Content-Type: application/json'], $headers),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => TRANSLATOR_TIMEOUT,
        CURLOPT_CONNECTTIMEOUT => 10,
    ]);
    $raw = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($raw === false) {
        error_log("Vertaaldienst onbereikbaar: $err");
        throw new RuntimeException('De vertaaldienst is niet bereikbaar. Probeer het later opnieuw.');
    }
    if ($status !== 200) {
        error_log("Vertaaldienst HTTP $status: " . mb_substr((string)$raw, 0, 300));
        throw new RuntimeException(match (true) {
            $status === 403 || $status === 401 => 'De vertaaldienst weigert de sleutel. Controleer de API-sleutel in config.php.',
            $status === 456                    => 'Het maandtegoed van de vertaaldienst is op.',
            $status === 429                    => 'Te veel verzoeken achter elkaar. Wacht even en probeer het opnieuw.',
            $status === 400                    => 'De vertaaldienst kent deze taal waarschijnlijk niet.',
            default                            => "De vertaaldienst gaf een fout (code $status).",
        });
    }
    $data = json_decode((string)$raw, true);
    if (!is_array($data)) throw new RuntimeException('De vertaaldienst gaf een onleesbaar antwoord.');
    return $data;
}

/**
 * Vertaal bronteksten automatisch naar $lang en sla ze op als 'automatisch'.
 * $which: 'missing' = alleen wat ontbreekt
 *         'sync'    = ontbreekt + verouderde machinevertalingen (nagekeken teksten blijven staan, die worden 'verouderd')
 *         'stale'   = alles wat verouderd is, ook nagekeken teksten
 * Geeft het aantal vertaalde teksten.
 */
function tr_auto_translate(array $sources, string $lang, string $which = 'missing'): int
{
    if ($lang === SOURCE_LANG) return 0;
    $map = tr_all($lang);
    $todo = array_values(array_filter($sources, function ($item) use ($map, $which) {
        $status = tr_status($item, $map);
        return match ($which) {
            'missing' => $status === 'missing',
            'sync'    => $status === 'missing' || ($status === 'stale' && $map[tr_key($item['entity'], $item['id'], $item['field'])]['is_auto']),
            'stale'   => $status === 'stale',
            default   => false,
        };
    }));
    if (!$todo) return 0;

    $result = translate_texts(array_column($todo, 'source'), $lang);
    foreach ($todo as $i => $item) {
        tr_save($item['entity'], $item['id'], $item['field'], $lang, mb_substr($result[$i], 0, $item['max']), $item['source'], true);
    }
    return count($todo);
}

/**
 * Na het opslaan van Nederlandse tekst: vertalingen in alle talen bijwerken (modus 'sync').
 * $filter kiest welke bronteksten (bijv. alleen die van één locatie).
 * Geeft [melding, 'ok'|'error'] of null als er niets te melden is.
 */
function tr_sync_after_save(callable $filter): ?array
{
    if (!translator_available()) return null;
    $sources = array_values(array_filter(tr_sources(), $filter));
    $n = 0;
    try {
        foreach (languages() as $l) { // ook talen die nog uit staan (in voorbereiding)
            $n += tr_auto_translate($sources, $l['code'], 'sync');
        }
    } catch (RuntimeException $e) {
        return ['Automatisch vertalen lukte niet: ' . $e->getMessage(), 'error'];
    }
    return $n ? ["$n vertaling(en) automatisch bijgewerkt.", 'ok'] : null;
}

/** Melding na opslaan plus eventuele vertaalmelding, als [tekst, type] voor flash(). */
function save_message(string $message, ?array $sync): array
{
    return $sync ? [$message . ' ' . $sync[0], $sync[1]] : [$message, 'ok'];
}
