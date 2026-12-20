<?php
// Port of src/lib/strings.mjs + src/lib/privacy.mjs: interface strings and legal texts, from content/<lang>/{strings,legal}.json.
// In JS, `{n}` placeholders were turned into functions; here the templates are kept in the array and filled by the helpers below.
declare(strict_types=1);

namespace Italtherm\Render;

final class Strings
{
    /** `tpl.replace('{n}', n)` (first occurrence). */
    public static function fill(string $tpl, int|string $n): string
    {
        return Html::replaceFirst($tpl, '{n}', (string) $n);
    }

    /** t.cat.found(n): singular for exactly 1. */
    public static function found(array $t, int $n): string
    {
        $c = $t['cat'] ?? [];
        return self::fill(Html::str($n === 1 ? ($c['found_one'] ?? null) : ($c['found_many'] ?? null)), $n);
    }

    public static function allSystems(array $t, int $n): string
    {
        return self::fill(Html::str($t['allSystems'] ?? null), $n);
    }

    public static function imageN(array $t, int $n): string
    {
        return self::fill(Html::str($t['imageN'] ?? null), $n);
    }

    /** Legal document (`privacy` or `cookies`) with `updated($year)` resolved. */
    public static function updated(array $doc, int|string $year): string
    {
        return Html::replaceFirst(Html::str($doc['updated'] ?? null), '{y}', (string) $year);
    }
}
