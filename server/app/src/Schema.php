<?php
declare(strict_types=1);

namespace Italtherm\App;

/** Database schema (created by the install wizard; `migrate()` is idempotent and applies later versions). */
final class Schema
{
    public const VERSION = 2;

    /** @return list<string> */
    public static function statements(bool $sqlite): array
    {
        $ai = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
        $txt = $sqlite ? 'TEXT' : 'LONGTEXT';
        $dt = $sqlite ? 'TEXT' : 'DATETIME';
        $tail = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $v = static fn (int $n) => "VARCHAR($n)";
        return [
            "CREATE TABLE IF NOT EXISTS settings (k {$v(80)} NOT NULL PRIMARY KEY, v $txt NULL)$tail",
            "CREATE TABLE IF NOT EXISTS users (id $ai, email {$v(190)} NOT NULL UNIQUE, name {$v(120)} NOT NULL, pass_hash {$v(255)} NOT NULL,
               role {$v(20)} NOT NULL DEFAULT 'editor', active TINYINT NOT NULL DEFAULT 1, created_at $dt NOT NULL, last_login $dt NULL)$tail",
            "CREATE TABLE IF NOT EXISTS login_attempts (id $ai, ip_hash {$v(64)} NOT NULL, email_hash {$v(64)} NULL, at $dt NOT NULL)$tail",
            // Generic documents: site (company data), strings (UI texts), legal (privacy+cookies), featured, benefits.
            "CREATE TABLE IF NOT EXISTS docs (doc_key {$v(40)} NOT NULL, lang {$v(2)} NOT NULL DEFAULT '', data $txt NOT NULL,
               status {$v(12)} NOT NULL DEFAULT 'ready', updated_by INT NULL, updated_at $dt NOT NULL, PRIMARY KEY (doc_key, lang))$tail",
            "CREATE TABLE IF NOT EXISTS products (slug {$v(80)} NOT NULL PRIMARY KEY, code {$v(40)} NOT NULL UNIQUE, grp {$v(12)} NOT NULL, sort_order INT NOT NULL DEFAULT 0,
               published TINYINT NOT NULL DEFAULT 1, images $txt NOT NULL, pdf {$v(500)} NULL, updated_by INT NULL, updated_at $dt NOT NULL)$tail",
            "CREATE TABLE IF NOT EXISTS product_i18n (slug {$v(80)} NOT NULL, lang {$v(2)} NOT NULL, title {$v(300)} NOT NULL, short $txt NOT NULL, table_title {$v(300)} NULL,
               download_label {$v(200)} NULL, meta $txt NULL, old_path {$v(300)} NULL, specs $txt NOT NULL, status {$v(12)} NOT NULL DEFAULT 'ready', updated_by INT NULL, updated_at $dt NOT NULL, PRIMARY KEY (slug, lang))$tail",
            "CREATE TABLE IF NOT EXISTS services (slug {$v(120)} NOT NULL PRIMARY KEY, sort_order INT NOT NULL DEFAULT 0, published TINYINT NOT NULL DEFAULT 1, updated_at $dt NOT NULL)$tail",
            "CREATE TABLE IF NOT EXISTS service_i18n (slug {$v(120)} NOT NULL, lang {$v(2)} NOT NULL, title {$v(300)} NOT NULL, body $txt NOT NULL, blocks $txt NOT NULL, old_path {$v(300)} NULL,
               status {$v(12)} NOT NULL DEFAULT 'ready', updated_by INT NULL, updated_at $dt NOT NULL, PRIMARY KEY (slug, lang))$tail",
            "CREATE TABLE IF NOT EXISTS pages (slug {$v(80)} NOT NULL PRIMARY KEY, sort_order INT NOT NULL DEFAULT 0, updated_at $dt NOT NULL)$tail",
            "CREATE TABLE IF NOT EXISTS page_i18n (slug {$v(80)} NOT NULL, lang {$v(2)} NOT NULL, title {$v(300)} NOT NULL, lead $txt NULL, intro $txt NULL, meta_description $txt NULL, old_path {$v(300)} NULL,
               sections $txt NOT NULL, form $txt NULL, extra $txt NULL, status {$v(12)} NOT NULL DEFAULT 'ready', updated_by INT NULL, updated_at $dt NOT NULL, PRIMARY KEY (slug, lang))$tail",
            "CREATE TABLE IF NOT EXISTS media (id $ai, file {$v(255)} NOT NULL UNIQUE, kind {$v(10)} NOT NULL, orig_name {$v(255)} NULL, mime {$v(80)} NULL, width INT NULL, height INT NULL,
               bytes INT NOT NULL DEFAULT 0, alt_it {$v(300)} NULL, alt_en {$v(300)} NULL, uploaded_by INT NULL, uploaded_at $dt NOT NULL)$tail",
            "CREATE TABLE IF NOT EXISTS redirects (id $ai, from_path {$v(300)} NOT NULL UNIQUE, to_path {$v(500)} NOT NULL, code INT NOT NULL DEFAULT 301, note {$v(200)} NULL, created_at $dt NOT NULL)$tail",
            "CREATE TABLE IF NOT EXISTS revisions (id $ai, entity {$v(20)} NOT NULL, entity_key {$v(120)} NOT NULL, lang {$v(2)} NOT NULL DEFAULT '', action {$v(20)} NOT NULL,
               summary {$v(300)} NULL, snapshot $txt NOT NULL, user_id INT NULL, user_name {$v(120)} NULL, created_at $dt NOT NULL)$tail",
            "CREATE TABLE IF NOT EXISTS requests (id $ai, created_at $dt NOT NULL, lang {$v(2)} NULL, name {$v(200)} NULL, company {$v(200)} NULL, email {$v(200)} NOT NULL, phone {$v(60)} NULL,
               product {$v(120)} NULL, message $txt NOT NULL, ip_hash {$v(64)} NULL, status {$v(12)} NOT NULL DEFAULT 'new', note $txt NULL, handled_by {$v(120)} NULL, handled_at $dt NULL)$tail",
            "CREATE TABLE IF NOT EXISTS page_hits (day {$v(10)} NOT NULL, path {$v(190)} NOT NULL, hits INT NOT NULL DEFAULT 0, PRIMARY KEY (day, path))$tail",
            // Statistics: anonymous daily counters, and single visits (only with consent). See Stats.php.
            "CREATE TABLE IF NOT EXISTS stat_daily (day {$v(10)} NOT NULL, dim {$v(12)} NOT NULL, val {$v(190)} NOT NULL, hits INT NOT NULL DEFAULT 0, PRIMARY KEY (day, dim, val))$tail",
            "CREATE TABLE IF NOT EXISTS stat_visits (id {$v(32)} NOT NULL PRIMARY KEY, started_at $dt NOT NULL, last_at $dt NOT NULL, channel {$v(40)} NULL, source {$v(190)} NULL, campaign {$v(190)} NULL,
               country {$v(2)} NULL, lang {$v(2)} NULL, device {$v(20)} NULL, browser {$v(30)} NULL, os {$v(30)} NULL, screen {$v(12)} NULL, viewport {$v(12)} NULL)$tail",
            "CREATE TABLE IF NOT EXISTS stat_views (id $ai, visit_id {$v(32)} NOT NULL, seq INT NOT NULL, path {$v(190)} NOT NULL, at $dt NOT NULL, secs INT NOT NULL DEFAULT 0)$tail",
            'CREATE UNIQUE INDEX idx_stat_views ON stat_views (visit_id, seq)',
            'CREATE INDEX idx_stat_views_at ON stat_views (at)',
            'CREATE INDEX idx_stat_visits_start ON stat_visits (started_at)',
            'CREATE INDEX idx_revisions_entity ON revisions (entity, entity_key)',
            'CREATE INDEX idx_revisions_created ON revisions (created_at)',
            'CREATE INDEX idx_requests_created ON requests (created_at)',
            'CREATE INDEX idx_login_at ON login_attempts (at)',
        ];
    }

    /** Adds what a later version needs to an installed database. */
    public static function migrate(Db $db): void
    {
        if ((int) $db->val("SELECT v FROM settings WHERE k='schema_version'") < self::VERSION) {
            self::create($db);
        }
    }

    public static function create(Db $db): void
    {
        foreach (self::statements($db->sqlite) as $sql) {
            try {
                $db->pdo->exec($sql);
            } catch (\PDOException $e) {
                // CREATE INDEX has no IF NOT EXISTS on MySQL: ignore "duplicate key name".
                if (!str_contains($e->getMessage(), 'uplicate key name') && !str_contains($e->getMessage(), 'already exists')) {
                    throw $e;
                }
            }
        }
        $db->upsert('settings', ['k' => 'schema_version', 'v' => (string) self::VERSION], ['k']);
    }
}
