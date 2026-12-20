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

    public static function request(array $post, string $ip, string $secret): void
    {
        $db = self::db();
        if (!$db) {
            return;
        }
        try {
            $s = static fn (string $k, int $max) => mb_substr(trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) ($post[$k] ?? ''))), 0, $max);
            $name = trim($s('first_name', 100) . ' ' . $s('last_name', 100));
            $db->run('INSERT INTO requests (created_at, lang, name, company, email, phone, product, message, ip_hash, status) VALUES (?,?,?,?,?,?,?,?,?,?)', [
                gmdate('Y-m-d H:i:s'), $s('lang', 2), $name, $s('company', 200), $s('email', 200), $s('phone', 60), $s('product', 120), $s('message', 5000),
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
