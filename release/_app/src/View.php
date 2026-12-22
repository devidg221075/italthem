<?php
declare(strict_types=1);

namespace Italtherm\App;

/** HTML helpers for the admin screens. */
final class View
{
    public static function h(mixed $v): string
    {
        return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** UTC "Y-m-d H:i:s" -> "20/12/2026 14:05" in Europe/Rome. */
    public static function dt(?string $utc): string
    {
        if (!$utc) {
            return '—';
        }
        try {
            return (new \DateTimeImmutable($utc, new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone('Europe/Rome'))->format('d/m/Y H:i');
        } catch (\Throwable) {
            return $utc;
        }
    }

    public static function json(mixed $v): string
    {
        return self::h(json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG));
    }

    public static function pill(string $status): string
    {
        $m = ['ready' => ['Pronta', 'ok'], 'review' => ['Da rivedere', 'warn'], 'draft' => ['Bozza', 'bad'], 'missing' => ['Mancante', 'bad']];
        [$t, $c] = $m[$status] ?? [$status, ''];
        return '<span class="pill ' . $c . '">' . self::h($t) . '</span>';
    }

    private const ICONS = [
        'dash' => 'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',
        'products' => 'M12 2l10 5v10l-10 5-10-5V7z M2 7l10 5 10-5 M12 12v10',
        'pages' => 'M5 2h10l4 4v16H5z M9 11h6 M9 15h6 M14 2v5h5',
        'services' => 'M14 7l3-3 3 3-3 3 M4 20l9-9 M3 21l3-1 M10 4a5 5 0 0 0 6 6',
        'media' => 'M3 4h18v16H3z M3 17l6-6 4 4 3-3 5 5 M16 8h1',
        'texts' => 'M4 6h16 M4 12h16 M4 18h10',
        'translations' => 'M12 2a10 10 0 1 0 .01 0 M2 12h20 M12 2q-9 10 0 20 9-10 0-20',
        'requests' => 'M2 5h20v14H2z M2 5l10 8L22 5',
        'stats' => 'M4 20v-6 M12 20V4 M20 20V9',
        'history' => 'M3 12a9 9 0 1 0 3-6.7 M3 4v5h5 M12 7v5l3 2',
        'redirects' => 'M5 12h14 M13 6l6 6-6 6',
        'users' => 'M16 19v-1a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v1 M10 10a3 3 0 1 0 0-6 3 3 0 0 0 0 6 M20 19v-1a3 3 0 0 0-2-2.8',
        'tools' => 'M12 3v12 M7 10l5 5 5-5 M4 21h16',
    ];

    public static function icon(string $k): string
    {
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" stroke-linecap="round"><path d="' . (self::ICONS[$k] ?? '') . '"/></svg>';
    }
}
