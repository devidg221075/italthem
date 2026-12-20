<?php
// Port of src/lib/html.mjs plus the small JS-semantics helpers every other class relies on
// (JS whitespace, truthiness, String(), trim, encodeURIComponent, JSON.stringify).
declare(strict_types=1);

namespace Italtherm\Render;

final class Html
{
    /** Characters matched by JS `\s` (to be placed inside a regex character class, /u mode). PCRE's own \s differs (e.g. U+FEFF). */
    public const WS = '\t\n\x{0B}\f\r \x{a0}\x{1680}\x{2000}-\x{200a}\x{2028}\x{2029}\x{202f}\x{205f}\x{3000}\x{feff}';

    private const SMALL = ['of', 'and', 'for', 'the', 'a', 'an', 'in', 'on', 'to', 'with', 'di', 'del', 'della', 'e', 'per', 'con', 'il', 'la', 'lo', 'le', 'i', 'un', 'una', 'da', 'a', 'ad', 'dei', 'degli', 'delle', 'nel', 'nella', 'sul', 'su'];

    /** JS String(v ?? ''): null -> '', bool -> 'true'/'false', whole floats without ".0". */
    public static function str(mixed $v): string
    {
        if ($v === null) {
            return '';
        }
        if (is_string($v)) {
            return $v;
        }
        if (is_bool($v)) {
            return $v ? 'true' : 'false';
        }
        if (is_int($v)) {
            return (string) $v;
        }
        if (is_float($v)) {
            if (is_nan($v)) {
                return 'NaN';
            }
            if (floor($v) === $v && abs($v) < 1e21) {
                return number_format($v, 0, '', '');
            }
            return (string) $v;
        }
        if (is_array($v)) {
            return implode(',', array_map(static fn ($x) => self::str($x), $v));
        }
        return (string) $v;
    }

    /** Escape any value for use in HTML text or attribute context. */
    public static function esc(mixed $v): string
    {
        return strtr(self::str($v), ['&' => '&amp;', '<' => '&lt;', '>' => '&gt;', '"' => '&quot;', "'" => '&#39;']);
    }

    /** JS truthiness (note: "0" and [] are truthy in JS). */
    public static function truthy(mixed $v): bool
    {
        if ($v === null || $v === false || $v === '' || $v === 0 || $v === 0.0) {
            return false;
        }
        if (is_float($v) && is_nan($v)) {
            return false;
        }
        return true;
    }

    /** JS String.prototype.trim(). */
    public static function trim(string $s): string
    {
        return (string) preg_replace('/^[' . self::WS . ']+|[' . self::WS . ']+\z/u', '', $s);
    }

    /** `String(s ?? '').replace(/\s+/g, ' ').trim()` */
    public static function clean(mixed $s): string
    {
        return self::trim((string) preg_replace('/[' . self::WS . ']+/u', ' ', self::str($s)));
    }

    /** JS `str.length` (UTF-16 code units). */
    public static function len(string $s): int
    {
        $n = mb_strlen($s, 'UTF-8');
        // astral characters count twice in UTF-16
        return $n + (int) preg_match_all('/[\x{10000}-\x{10FFFF}]/u', $s);
    }

    /** JS `str.slice(from, to)` on code points (identical to UTF-16 for the BMP, which all site content is in). */
    public static function slice(string $s, int $from, ?int $to = null): string
    {
        $len = mb_strlen($s, 'UTF-8');
        $to ??= $len;
        if ($from < 0) {
            $from = max(0, $len + $from);
        }
        if ($to < 0) {
            $to = max(0, $len + $to);
        }
        $to = min($to, $len);
        return $from >= $to ? '' : mb_substr($s, $from, $to - $from, 'UTF-8');
    }

    /** JS `str.replace('literal', repl)`: first occurrence only, replacement taken literally (callers pass no `$` patterns). */
    public static function replaceFirst(string $s, string $search, string $repl): string
    {
        $i = strpos($s, $search);
        return $i === false ? $s : substr_replace($s, $repl, $i, strlen($search));
    }

    /** JS encodeURIComponent. */
    public static function encodeURIComponent(string $s): string
    {
        return strtr(rawurlencode($s), ['%21' => '!', '%2A' => '*', '%27' => "'", '%28' => '(', '%29' => ')']);
    }

    /** JS JSON.stringify for the data used on the site (no `/` escaping, raw unicode, raw U+2028/2029). */
    public static function json(mixed $v): string
    {
        $out = json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_LINE_TERMINATORS | JSON_THROW_ON_ERROR);
        return $out;
    }

    /** UPPERCASE content title -> display Title Case; keeps model codes (IT.CC) and small words lower-case. */
    public static function displayTitle(mixed $title): string
    {
        $ws = '[' . self::WS . ']';
        $toks = preg_split('/(' . $ws . '+)/u', self::str($title), -1, PREG_SPLIT_DELIM_CAPTURE);
        $out = '';
        $allBlank = true; // every previous token is whitespace/empty
        foreach ($toks as $tok) {
            if (preg_match('/^' . $ws . '*\z/u', $tok)) {
                $out .= $tok;
                continue;
            }
            $first = $allBlank;
            $allBlank = false;
            $parts = explode('-', $tok);
            foreach ($parts as $i => $part) {
                if (preg_match('/[.0-9]/', $part)) {
                    $parts[$i] = $part; // model codes such as IT.GT, IT.CC, M2
                    continue;
                }
                $low = mb_strtolower($part, 'UTF-8');
                if (in_array($low, self::SMALL, true) && !($first && $i === 0)) {
                    $parts[$i] = $low;
                    continue;
                }
                $parts[$i] = mb_strtoupper(mb_substr($low, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($low, 1, null, 'UTF-8');
            }
            $out .= implode('-', $parts);
        }
        return $out;
    }
}

/** Short alias used throughout the templates: escape a value for HTML. */
function e(mixed $v): string
{
    return Html::esc($v);
}

/** JS truthiness shortcut. */
function ok(mixed $v): bool
{
    return Html::truthy($v);
}
