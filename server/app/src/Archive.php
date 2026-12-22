<?php
declare(strict_types=1);

namespace Italtherm\App;

/** Best-effort helpers used by the public endpoints (contact form archive, page-view counter). Never throw. */
final class Archive
{
    private static function db(): ?Db
    {
        try {
            $c = app_config();
            return $c ? Db::fromConfig($c['db']) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** @return array<string,?string> */
    public static function settings(array $keys): array
    {
        $out = array_fill_keys($keys, null);
        $db = self::db();
        if ($db) {
            try {
                foreach ($keys as $k) {
                    $v = $db->val('SELECT v FROM settings WHERE k=?', [$k]);
                    $out[$k] = ($v === false || $v === '') ? null : (string) $v;
                }
            } catch (\Throwable) {
            }
        }
        return $out;
    }

    /** Products (slug => code), their names and services (slug => [lang => title]) of the back office, for the contact form. @return array{products:array<string,string>,names:array<string,array<string,string>>,services:array<string,array<string,string>>} */
    public static function catalogue(): array
    {
        $out = ['products' => [], 'names' => [], 'services' => []];
        $db = self::db();
        if ($db) {
            try {
                foreach ($db->all('SELECT slug, code FROM products') as $r) {
                    $out['products'][(string) $r['slug']] = self::line($r['code']);
                }
                foreach ($db->all('SELECT slug, lang, title, table_title FROM product_i18n') as $r) {
                    $out['names'][(string) $r['slug']][(string) $r['lang']] = self::line($r['table_title'] ?: $r['title']);
                }
                foreach ($db->all('SELECT slug, lang, title FROM service_i18n') as $r) {
                    $out['services'][(string) $r['slug']][(string) $r['lang']] = self::line($r['title']);
                }
            } catch (\Throwable) {
            }
        }
        return $out;
    }

    /** One clean line: these values end up in the subject of an email. */
    private static function line(mixed $v): string
    {
        return mb_substr(trim((string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', (string) $v)), 0, 120);
    }

    /** $service: title of the service the request comes from (already validated), shown next to the product. */
    public static function request(array $post, ?string $service, string $ip, string $secret): void
    {
        $db = self::db();
        if (!$db) {
            return;
        }
        try {
            $s = static fn (string $k, int $max) => mb_substr(trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) ($post[$k] ?? ''))), 0, $max);
            $about = mb_substr(implode(' · ', array_filter([$s('product', 80), $service])), 0, 120);
            $name = trim($s('first_name', 100) . ' ' . $s('last_name', 100));
            $db->run('INSERT INTO requests (created_at, lang, name, company, email, phone, product, message, ip_hash, status) VALUES (?,?,?,?,?,?,?,?,?,?)', [
                gmdate('Y-m-d H:i:s'), $s('lang', 2), $name, $s('company', 200), $s('email', 200), $s('phone', 60), $about, $s('message', 5000),
                hash_hmac('sha256', $ip, $secret), 'new',
            ]);
        } catch (\Throwable) {
            // the email is the primary channel: never fail the visitor because of the archive
        }
    }

    public static function hit(string $path): void
    {
        $db = self::db();
        if (!$db) {
            return;
        }
        try {
            // only when the counter is enabled and only for pages that really exist (no table flooding with random paths)
            if ($db->val("SELECT v FROM settings WHERE k='stats_enabled'") !== '1') {
                return;
            }
            $pub = json_decode((string) $db->val("SELECT v FROM settings WHERE k='published_files'"), true) ?: [];
            if (!in_array(ltrim(rtrim($path, '/') . '/index.html', '/'), $pub, true)) {
                return;
            }
            $day = gmdate('Y-m-d');
            $st = $db->pdo->prepare($db->sqlite
                ? 'INSERT INTO page_hits (day, path, hits) VALUES (?,?,1) ON CONFLICT(day, path) DO UPDATE SET hits=hits+1'
                : 'INSERT INTO page_hits (day, path, hits) VALUES (?,?,1) ON DUPLICATE KEY UPDATE hits=hits+1');
            $st->execute([$day, $path]);
        } catch (\Throwable) {
        }
    }
}
