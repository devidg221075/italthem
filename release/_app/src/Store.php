<?php
declare(strict_types=1);

namespace Italtherm\App;

/**
 * Content repository. Entities: product, service, page, doc (site | strings | legal | featured | benefits).
 * The "bundle" is the interchange format shared with the renderer and with content/*.json in the repository:
 *   ['en'=>['site','pages','products','services','strings','legal'], 'it'=>[…], 'featured'=>…, 'benefits'=>…]
 */
final class Store
{
    public const LANGS = ['en', 'it'];

    public function __construct(public Db $db)
    {
    }

    private static function now(): string
    {
        return gmdate('Y-m-d H:i:s');
    }

    private static function j(mixed $v): string
    {
        return json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    private static function d(?string $s, mixed $default = []): mixed
    {
        return $s === null || $s === '' ? $default : json_decode($s, true, 512, JSON_THROW_ON_ERROR);
    }

    // ------------------------------------------------------------------ settings / dirty flag
    public function setting(string $k, ?string $default = null): ?string
    {
        $v = $this->db->val('SELECT v FROM settings WHERE k=?', [$k]);
        return $v === null ? $default : (string) $v;
    }

    public function setSetting(string $k, string $v): void
    {
        $this->db->upsert('settings', ['k' => $k, 'v' => $v], ['k']);
    }

    private function touch(): void
    {
        $this->setSetting('dirty', self::now());
    }

    public function isDirty(): bool
    {
        $d = $this->setting('dirty');
        $p = $this->setting('last_publish');
        return $d !== null && ($p === null || strcmp($d, $p) > 0);
    }

    // ------------------------------------------------------------------ revisions
    /** @param array{id?:int,name?:string}|null $user */
    public function revision(string $entity, string $key, string $lang, string $action, mixed $snapshot, ?array $user, string $summary = ''): void
    {
        $this->db->run(
            'INSERT INTO revisions (entity, entity_key, lang, action, summary, snapshot, user_id, user_name, created_at) VALUES (?,?,?,?,?,?,?,?,?)',
            [$entity, $key, $lang, $action, mb_substr($summary, 0, 300), self::j($snapshot), $user['id'] ?? null, $user['name'] ?? 'sistema', self::now()]
        );
    }

    /** @return list<array<string,mixed>> */
    public function revisions(?string $entity = null, ?string $key = null, int $limit = 100): array
    {
        $w = [];
        $p = [];
        if ($entity) {
            $w[] = 'entity=?';
            $p[] = $entity;
        }
        if ($key !== null) {
            $w[] = 'entity_key=?';
            $p[] = $key;
        }
        $sql = 'SELECT id, entity, entity_key, lang, action, summary, user_name, created_at FROM revisions'
            . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY id DESC LIMIT ' . (int) $limit;
        return $this->db->all($sql, $p);
    }

    public function restoreRevision(int $id, ?array $user): ?array
    {
        $r = $this->db->one('SELECT * FROM revisions WHERE id=?', [$id]);
        if (!$r) {
            return null;
        }
        $snap = self::d($r['snapshot']);
        match ($r['entity']) {
            'product' => $this->saveProduct($snap, $user, 'restore'),
            'service' => $this->saveService($snap, $user, 'restore'),
            'page' => $this->savePage($snap, $user, 'restore'),
            'doc' => $this->saveDoc($r['entity_key'], $r['lang'], $snap, $user, 'restore'),
        };
        return $r;
    }

    // ------------------------------------------------------------------ docs (site, strings, legal, featured, benefits)
    public function getDoc(string $key, string $lang = ''): mixed
    {
        $r = $this->db->one('SELECT data FROM docs WHERE doc_key=? AND lang=?', [$key, $lang]);
        return $r ? self::d($r['data']) : null;
    }

    public function docStatus(string $key, string $lang = ''): string
    {
        return (string) ($this->db->val('SELECT status FROM docs WHERE doc_key=? AND lang=?', [$key, $lang]) ?? 'ready');
    }

    public function saveDoc(string $key, string $lang, mixed $data, ?array $user, string $action = 'update', ?string $status = null): void
    {
        $this->db->upsert('docs', ['doc_key' => $key, 'lang' => $lang, 'data' => self::j($data), 'status' => $status ?? $this->docStatus($key, $lang),
            'updated_by' => $user['id'] ?? null, 'updated_at' => self::now()], ['doc_key', 'lang']);
        $this->revision('doc', $key, $lang, $action, $data, $user);
        $this->touch();
    }


    /** Aggiornamenti dell'informativa privacy già installata (archivio nel database; servizio, pagina ed email di conferma). Sostituisce solo i testi ancora originali. Idempotente. */
    public function migrateLegalRetention(): void
    {
        $map = [
            'it' => ['Il sito non ha un database: la tua richiesta esiste come email nella nostra casella di posta. La conserviamo per il tempo necessario a risponderti e, successivamente, per il tempo richiesto da obblighi di legge o per la tutela dei nostri diritti.',
                'La tua richiesta arriva via email alla nostra casella di posta e viene archiviata anche nell’area riservata di gestione del sito (database sul nostro hosting), accessibile solo al personale autorizzato; nell’archivio l’indirizzo IP è conservato solo come codice irreversibile (hash). La conserviamo per il tempo necessario a risponderti e a gestire l’eventuale rapporto che ne deriva e, successivamente, per il tempo richiesto da obblighi di legge o per la tutela dei nostri diritti; poi viene cancellata o resa anonima.'],
            'en' => ['The site has no database: your request exists as an email in our mailbox. We keep it for as long as needed to answer you and, afterwards, for as long as required by legal obligations or to defend our rights.',
                'Your request reaches our mailbox by email and is also stored in the restricted management area of the site (a database on our hosting), accessible only to authorized staff; in the archive the IP address is kept only as an irreversible code (hash). We keep it for as long as needed to answer you and to manage any resulting relationship and, afterwards, for as long as required by legal obligations or to defend our rights; it is then deleted or anonymised.'],
        ];
        // modulo nelle schede prodotto, servizio di provenienza, email di conferma al cliente
        $more = [
            'it' => [
                'confermi inoltre di aver letto questa informativa'
                    => 'confermi inoltre di aver letto e accettato questa informativa',
                'I fornitori di hosting e di posta elettronica operano come'
                    => 'I fornitori di hosting, di posta elettronica e di assistenza tecnica del sito (che può ricevere copia delle richieste per verificarne il recapito) operano come',
                'più di una all’ora' => 'più di tre all’ora',
                'il prodotto che stavi consultando, se sei arrivato al modulo da una pagina prodotto;'
                    => 'il prodotto o il servizio a cui si riferisce la richiesta e la pagina da cui invii il modulo;',
                'al solo scopo di limitare l’invio ripetuto di richieste (misura anti-abuso).'
                    => 'al solo scopo di limitare l’invio ripetuto di richieste (misura anti-abuso). Dopo l’invio puoi ricevere un’email automatica di conferma all’indirizzo indicato; per non inviarne più di tre all’ora conserviamo temporaneamente un codice (hash con sale) di quell’indirizzo.',
            ],
            'en' => [
                'you also confirm that you have read this notice'
                    => 'you also confirm that you have read and accept this notice',
                'Our hosting and email service providers act as'
                    => 'Our providers of hosting, email and technical support for the site (who may receive a copy of requests to check that they are delivered) act as',
                'more than one per hour' => 'more than three per hour',
                'the product you were looking at, if you reached the form from a product page;'
                    => 'the product or service your request refers to and the page you send the form from;',
                'only to limit repeated submissions (anti-abuse).'
                    => 'only to limit repeated submissions (anti-abuse measure). After sending the form you may receive an automatic confirmation email at the address you gave; to send no more than three per hour we temporarily keep a code (salted hash) of that address.',
            ],
        ];
        foreach ($map as $lang => [$old, $new]) {
            $legal = $this->getDoc('legal', $lang);
            if (!is_array($legal) || !isset($legal['privacy']['sections']) || !is_array($legal['privacy']['sections'])) {
                continue;
            }
            $before = $legal['privacy']['sections'];
            array_walk_recursive($legal['privacy']['sections'], static function (&$v) use ($old, $new, $more, $lang): void {
                foreach (is_string($v) ? [$old => $new] + $more[$lang] : [] as $from => $to) {
                    if (!str_contains($v, $to)) { // il testo nuovo può contenere quello vecchio
                        $v = str_replace($from, $to, $v);
                    }
                }
            });
            if ($legal['privacy']['sections'] !== $before) {
                $this->saveDoc('legal', $lang, $legal, ['id' => null, 'name' => 'Aggiornamento automatico'], 'update');
            }
        }
    }

    /** Una tantum: refusi delle tabelle tecniche (verificati sui PDF). Tocca solo le celle ancora identiche al testo sbagliato. */
    public function migrateSpecTypos(): void
    {
        if ($this->setting('migr_spec_typos_2') === '1') {
            return;
        }
        $fix = [
            "30KW\n(VARIABILE /ADJUSTABLE" => "30KW\n(VARIABILE /ADJUSTABLE)",
            "45KW\n(VARIABILE /ADJUSTABLE" => "45KW\n(VARIABILE /ADJUSTABLE)",
            "75KW\n(VARIABILE /ADJUSTABLE" => "75KW\n(VARIABILE /ADJUSTABLE)",
            'ORO / GOLD : 30 KG / ARGENTO/ SILVER:15 K' => 'ORO / GOLD : 30 KG / ARGENTO/ SILVER:15 KG',
            'TEMPERATURA MASSIMA/ MAX TEMPERATUR' => 'TEMPERATURA MASSIMA/ MAX TEMPERATURE',
            'FORNITO/ EQUIPPE' => 'FORNITO/ EQUIPPED',
        ];
        $f = static fn ($v) => is_string($v) ? ($fix[str_replace("\r\n", "\n", $v)] ?? $v) : $v;
        foreach (['it-gmb', 'it-fm', 'it-mt', 'it-sm'] as $slug) {
            $p = $this->getProduct($slug);
            if (!$p) {
                continue;
            }
            $old = $p['i18n'];
            foreach ($p['i18n'] as &$t) {
                if (($t['table_title'] ?? '') === 'MANUAL TILT/NG METAL MELT/NG FURNACE') {
                    $t['table_title'] = 'MANUAL TILTING METAL MELTING FURNACE';
                }
                foreach ($t['specs']['rows'] ?? [] as $i => $row) {
                    $t['specs']['rows'][$i]['label'] = $f($row['label'] ?? '');
                    $t['specs']['rows'][$i]['values'] = array_map($f, $row['values'] ?? []);
                }
            }
            unset($t);
            if ($p['i18n'] !== $old) {
                $this->saveProduct($p, ['id' => null, 'name' => 'Aggiornamento automatico']);
            }
        }
        $this->setSetting('migr_spec_typos_2', '1');
    }

    // ------------------------------------------------------------------ products
    /** @return list<array<string,mixed>> light list (no specs) */
    public function listProducts(): array
    {
        $rows = $this->db->all('SELECT slug, code, grp, sort_order, published, images, pdf FROM products ORDER BY sort_order, code');
        $i18n = $this->db->all('SELECT slug, lang, title, status, updated_at FROM product_i18n');
        $by = [];
        foreach ($i18n as $r) {
            $by[$r['slug']][$r['lang']] = $r;
        }
        foreach ($rows as &$r) {
            $r['images'] = self::d($r['images']);
            $r['i18n'] = $by[$r['slug']] ?? [];
        }
        return $rows;
    }

    public function getProduct(string $slug): ?array
    {
        $r = $this->db->one('SELECT * FROM products WHERE slug=?', [$slug]);
        if (!$r) {
            return null;
        }
        $p = ['slug' => $r['slug'], 'code' => $r['code'], 'group' => $r['grp'], 'sort' => (int) $r['sort_order'], 'published' => (bool) $r['published'],
            'images' => self::d($r['images']), 'pdf' => $r['pdf'] ?? '', 'i18n' => []];
        foreach ($this->db->all('SELECT * FROM product_i18n WHERE slug=?', [$slug]) as $t) {
            $p['i18n'][$t['lang']] = ['title' => $t['title'], 'short' => $t['short'], 'table_title' => $t['table_title'] ?? '', 'download_label' => $t['download_label'] ?? '',
                'meta' => $t['meta'] ?? '', 'old_path' => $t['old_path'] ?? '', 'specs' => self::d($t['specs'], ['columns' => [], 'rows' => []]), 'status' => $t['status']];
        }
        $ben = $this->getDoc('benefits') ?? [];
        $p['benefits'] = $ben[$slug] ?? ['it' => [], 'en' => []];
        return $p;
    }

    /** Old URLs end up in .htaccess rules: only plain URL paths are accepted. */
    private static function checkOldPaths(array $p): void
    {
        foreach ($p['i18n'] ?? [] as $t) {
            $o = $t['old_path'] ?? null;
            if ($o !== null && $o !== '' && !preg_match('{^/[A-Za-z0-9/_.%~-]*$}', (string) $o)) {
                throw new \InvalidArgumentException('Vecchio indirizzo non valido: usa un percorso come /vecchia-pagina/ (solo lettere, numeri e / _ . - ~ %).');
            }
        }
    }

    public function saveProduct(array $p, ?array $user, string $action = 'update'): void
    {
        self::checkOldPaths($p);
        $slug = (string) $p['slug'];
        if (!preg_match('/^[a-z0-9][a-z0-9-]{1,78}$/', $slug)) {
            throw new \InvalidArgumentException('Slug non valido (solo minuscole, numeri e trattini).');
        }
        $exists = (bool) $this->db->val('SELECT 1 FROM products WHERE slug=?', [$slug]);
        $this->db->tx(function () use ($p, $slug, $user, $exists) {
            $this->db->upsert('products', ['slug' => $slug, 'code' => trim((string) $p['code']), 'grp' => $p['group'], 'sort_order' => (int) ($p['sort'] ?? 0),
                'published' => ($p['published'] ?? true) ? 1 : 0, 'images' => self::j(array_values($p['images'] ?? [])), 'pdf' => $p['pdf'] ?? null,
                'updated_by' => $user['id'] ?? null, 'updated_at' => self::now()], ['slug']);
            foreach ($p['i18n'] ?? [] as $lang => $t) {
                $this->db->upsert('product_i18n', ['slug' => $slug, 'lang' => $lang, 'title' => (string) $t['title'], 'short' => (string) ($t['short'] ?? ''),
                    'table_title' => $t['table_title'] ?? null, 'download_label' => $t['download_label'] ?? null, 'meta' => $t['meta'] ?? null, 'old_path' => $t['old_path'] ?? null,
                    'specs' => self::j($t['specs'] ?? ['columns' => [], 'rows' => []]), 'status' => $t['status'] ?? 'ready',
                    'updated_by' => $user['id'] ?? null, 'updated_at' => self::now()], ['slug', 'lang']);
            }
            if (isset($p['benefits'])) {
                $ben = $this->getDoc('benefits') ?? [];
                $ben[$slug] = $p['benefits'];
                $this->db->upsert('docs', ['doc_key' => 'benefits', 'lang' => '', 'data' => self::j($ben), 'status' => 'ready', 'updated_by' => $user['id'] ?? null, 'updated_at' => self::now()], ['doc_key', 'lang']);
            }
        });
        $this->revision('product', $slug, '', $exists ? $action : 'create', $p, $user, (string) $p['code']);
        $this->touch();
    }

    public function deleteProduct(string $slug, ?array $user): void
    {
        $p = $this->getProduct($slug);
        if (!$p) {
            return;
        }
        $this->revision('product', $slug, '', 'delete', $p, $user, $p['code']);
        $this->db->run('DELETE FROM product_i18n WHERE slug=?', [$slug]);
        $this->db->run('DELETE FROM products WHERE slug=?', [$slug]);
        $this->touch();
    }

    // ------------------------------------------------------------------ services
    public function listServices(): array
    {
        $rows = $this->db->all('SELECT slug, sort_order, published FROM services ORDER BY sort_order, slug');
        $t = [];
        foreach ($this->db->all('SELECT slug, lang, title, status FROM service_i18n') as $r) {
            $t[$r['slug']][$r['lang']] = $r;
        }
        foreach ($rows as &$r) {
            $r['i18n'] = $t[$r['slug']] ?? [];
        }
        return $rows;
    }

    public function getService(string $slug): ?array
    {
        $r = $this->db->one('SELECT * FROM services WHERE slug=?', [$slug]);
        if (!$r) {
            return null;
        }
        $s = ['slug' => $slug, 'sort' => (int) $r['sort_order'], 'published' => (bool) $r['published'], 'i18n' => []];
        foreach ($this->db->all('SELECT * FROM service_i18n WHERE slug=?', [$slug]) as $t) {
            $s['i18n'][$t['lang']] = ['title' => $t['title'], 'body' => $t['body'], 'blocks' => self::d($t['blocks']), 'old_path' => $t['old_path'] ?? '', 'status' => $t['status']];
        }
        return $s;
    }

    public function saveService(array $s, ?array $user, string $action = 'update'): void
    {
        self::checkOldPaths($s);
        $slug = (string) $s['slug'];
        if (!preg_match('/^[a-z0-9][a-z0-9-]{1,118}$/', $slug)) {
            throw new \InvalidArgumentException('Slug non valido.');
        }
        $exists = (bool) $this->db->val('SELECT 1 FROM services WHERE slug=?', [$slug]);
        $this->db->tx(function () use ($s, $slug, $user) {
            $this->db->upsert('services', ['slug' => $slug, 'sort_order' => (int) ($s['sort'] ?? 0), 'published' => ($s['published'] ?? true) ? 1 : 0, 'updated_at' => self::now()], ['slug']);
            foreach ($s['i18n'] ?? [] as $lang => $t) {
                $this->db->upsert('service_i18n', ['slug' => $slug, 'lang' => $lang, 'title' => (string) $t['title'], 'body' => (string) ($t['body'] ?? ''), 'blocks' => self::j($t['blocks'] ?? []),
                    'old_path' => $t['old_path'] ?? null, 'status' => $t['status'] ?? 'ready', 'updated_by' => $user['id'] ?? null, 'updated_at' => self::now()], ['slug', 'lang']);
            }
        });
        $this->revision('service', $slug, '', $exists ? $action : 'create', $s, $user, $s['i18n']['it']['title'] ?? $slug);
        $this->touch();
    }

    public function deleteService(string $slug, ?array $user): void
    {
        $s = $this->getService($slug);
        if ($s) {
            $this->revision('service', $slug, '', 'delete', $s, $user, $slug);
            $this->db->run('DELETE FROM service_i18n WHERE slug=?', [$slug]);
            $this->db->run('DELETE FROM services WHERE slug=?', [$slug]);
            $this->touch();
        }
    }

    // ------------------------------------------------------------------ pages
    public function listPages(): array
    {
        $rows = $this->db->all('SELECT slug, sort_order FROM pages ORDER BY sort_order, slug');
        $t = [];
        foreach ($this->db->all('SELECT slug, lang, title, status FROM page_i18n') as $r) {
            $t[$r['slug']][$r['lang']] = $r;
        }
        foreach ($rows as &$r) {
            $r['i18n'] = $t[$r['slug']] ?? [];
        }
        return $rows;
    }

    public function getPage(string $slug): ?array
    {
        $r = $this->db->one('SELECT * FROM pages WHERE slug=?', [$slug]);
        if (!$r) {
            return null;
        }
        $pg = ['slug' => $slug, 'sort' => (int) $r['sort_order'], 'i18n' => []];
        foreach ($this->db->all('SELECT * FROM page_i18n WHERE slug=?', [$slug]) as $t) {
            $pg['i18n'][$t['lang']] = ['title' => $t['title'], 'lead' => $t['lead'], 'intro' => $t['intro'], 'meta_description' => $t['meta_description'],
                'old_path' => $t['old_path'], 'sections' => self::d($t['sections']), 'form' => self::d($t['form'], null), 'extra' => self::d($t['extra'], []), 'status' => $t['status']];
        }
        return $pg;
    }

    public function savePage(array $pg, ?array $user, string $action = 'update'): void
    {
        $slug = (string) $pg['slug'];
        if (!in_array($slug, self::FIXED_PAGES, true) && !self::validCustomSlug($slug)) {
            throw new \InvalidArgumentException('Indirizzo di pagina non valido: usa solo lettere minuscole, numeri e trattini.');
        }
        self::checkOldPaths($pg);
        $exists = (bool) $this->db->val('SELECT 1 FROM pages WHERE slug=?', [$slug]);
        $this->db->tx(function () use ($pg, $slug, $user) {
            $this->db->upsert('pages', ['slug' => $slug, 'sort_order' => (int) ($pg['sort'] ?? 0), 'updated_at' => self::now()], ['slug']);
            foreach ($pg['i18n'] ?? [] as $lang => $t) {
                $this->db->upsert('page_i18n', ['slug' => $slug, 'lang' => $lang, 'title' => (string) $t['title'], 'lead' => $t['lead'] ?? null, 'intro' => $t['intro'] ?? null,
                    'meta_description' => $t['meta_description'] ?? null, 'old_path' => $t['old_path'] ?? null, 'sections' => self::j($t['sections'] ?? []),
                    'form' => isset($t['form']) ? self::j($t['form']) : null, 'extra' => self::j($t['extra'] ?? []), 'status' => $t['status'] ?? 'ready',
                    'updated_by' => $user['id'] ?? null, 'updated_at' => self::now()], ['slug', 'lang']);
            }
        });
        $this->revision('page', $slug, '', $exists ? $action : 'create', $pg, $user, $pg['i18n']['it']['title'] ?? $slug);
        $this->touch();
    }

    public const FIXED_PAGES = ['home', 'about', 'products', 'contact', 'privacy', 'cookies'];
    private const RESERVED_SLUGS = ['home', 'about', 'products', 'contact', 'privacy', 'cookies', 'prodotti', 'services', 'servizi', 'about-us', 'chi-siamo', 'contatti', 'cookie-policy'];

    public static function validCustomSlug(string $slug): bool
    {
        return (bool) preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $slug) && !in_array($slug, self::RESERVED_SLUGS, true);
    }

    public function deletePage(string $slug, ?array $user): void
    {
        if (in_array($slug, self::FIXED_PAGES, true) || !$this->getPage($slug)) {
            throw new \InvalidArgumentException('Questa pagina non può essere eliminata.');
        }
        $pg = $this->getPage($slug);
        $this->db->tx(function () use ($slug) {
            $this->db->run('DELETE FROM page_i18n WHERE slug=?', [$slug]);
            $this->db->run('DELETE FROM pages WHERE slug=?', [$slug]);
        });
        $this->revision('page', $slug, '', 'delete', $pg, $user, $pg['i18n']['it']['title'] ?? $slug);
        $this->touch();
    }

    // ------------------------------------------------------------------ bundle
    /** Builds the bundle for the renderer. $publishedOnly drops unpublished products/services. */
    public function exportBundle(bool $publishedOnly = false): array
    {
        $b = ['featured' => $this->getDoc('featured') ?? [], 'benefits' => $this->getDoc('benefits') ?? []];
        foreach (self::LANGS as $l) {
            $b[$l] = ['site' => $this->getDoc('site', $l) ?? [], 'strings' => $this->getDoc('strings', $l) ?? [], 'legal' => $this->getDoc('legal', $l) ?? [],
                'pages' => [], 'products' => [], 'services' => []];
        }
        foreach ($this->db->all('SELECT slug FROM pages ORDER BY sort_order, slug') as $r) {
            $pg = $this->getPage($r['slug']);
            foreach (self::LANGS as $l) {
                $t = $pg['i18n'][$l] ?? null;
                if (!$t || ($publishedOnly && $t['status'] === 'draft' && !in_array($pg['slug'], self::FIXED_PAGES, true))) {
                    continue;
                }
                $o = ['slug' => $pg['slug'], 'title' => $t['title']];
                foreach (['lead', 'intro', 'meta_description', 'old_path'] as $f) {
                    if (($t[$f] ?? null) !== null) {
                        $o[$f] = $t[$f];
                    }
                }
                $o['sections'] = $t['sections'];
                if ($t['form'] !== null) {
                    $o['form'] = $t['form'];
                }
                $b[$l]['pages'][] = $o + ($t['extra'] ?? []);
            }
        }
        foreach ($this->db->all('SELECT slug FROM products' . ($publishedOnly ? ' WHERE published=1' : '') . ' ORDER BY sort_order, code') as $r) {
            $p = $this->getProduct($r['slug']);
            foreach (self::LANGS as $l) {
                $t = $p['i18n'][$l] ?? null;
                if (!$t) {
                    continue;
                }
                $b[$l]['products'][] = ['slug' => $p['slug'], 'code' => $p['code'], 'title' => $t['title'], 'short' => $t['short'], 'specs' => $t['specs'], 'table_title' => $t['table_title'],
                    'images' => $p['images'], 'pdf' => $p['pdf'], 'meta' => $t['meta'], 'group' => $p['group'], 'old_path' => $t['old_path'], 'download_label' => $t['download_label']];
            }
        }
        foreach ($this->db->all('SELECT slug FROM services' . ($publishedOnly ? ' WHERE published=1' : '') . ' ORDER BY sort_order, slug') as $r) {
            $s = $this->getService($r['slug']);
            foreach (self::LANGS as $l) {
                $t = $s['i18n'][$l] ?? null;
                if ($t) {
                    $b[$l]['services'][] = ['slug' => $s['slug'], 'title' => $t['title'], 'body' => $t['body'], 'blocks' => $t['blocks'], 'old_path' => $t['old_path']];
                }
            }
        }
        return $b;
    }

    /** Imports a bundle (content/ folder format). Replaces everything unless $merge. */
    public function importBundle(array $b, ?array $user, bool $replace = true): array
    {
        $n = ['products' => 0, 'services' => 0, 'pages' => 0, 'docs' => 0];
        if ($replace) {
            foreach (['product_i18n', 'products', 'service_i18n', 'services', 'page_i18n', 'pages', 'docs'] as $t) {
                $this->db->run("DELETE FROM $t");
            }
        }
        $docs = ['featured' => $b['featured'] ?? [], 'benefits' => $b['benefits'] ?? []];
        foreach ($docs as $k => $v) {
            $this->saveDoc($k, '', $v, $user, 'import');
            $n['docs']++;
        }
        $products = [];
        $services = [];
        $pages = [];
        foreach (self::LANGS as $l) {
            foreach (['site', 'strings', 'legal'] as $k) {
                $this->saveDoc($k, $l, $b[$l][$k] ?? [], $user, 'import');
                $n['docs']++;
            }
            foreach ($b[$l]['products'] ?? [] as $i => $p) {
                $products[$p['slug']] ??= ['slug' => $p['slug'], 'code' => $p['code'], 'group' => $p['group'], 'sort' => $i, 'published' => true, 'images' => $p['images'] ?? [], 'pdf' => $p['pdf'] ?? '', 'i18n' => []];
                $products[$p['slug']]['i18n'][$l] = ['title' => $p['title'], 'short' => $p['short'], 'table_title' => $p['table_title'] ?? '', 'download_label' => $p['download_label'] ?? '',
                    'meta' => $p['meta'] ?? '', 'old_path' => $p['old_path'] ?? '', 'specs' => $p['specs'], 'status' => 'ready'];
            }
            foreach ($b[$l]['services'] ?? [] as $i => $s) {
                $services[$s['slug']] ??= ['slug' => $s['slug'], 'sort' => $i, 'published' => true, 'i18n' => []];
                $services[$s['slug']]['i18n'][$l] = ['title' => $s['title'], 'body' => $s['body'], 'blocks' => $s['blocks'] ?? [], 'old_path' => $s['old_path'] ?? '', 'status' => 'ready'];
            }
            foreach ($b[$l]['pages'] ?? [] as $i => $p) {
                $pages[$p['slug']] ??= ['slug' => $p['slug'], 'sort' => $i, 'i18n' => []];
                $known = ['slug', 'title', 'lead', 'intro', 'meta_description', 'old_path', 'sections', 'form'];
                $pages[$p['slug']]['i18n'][$l] = ['title' => $p['title'], 'lead' => $p['lead'] ?? null, 'intro' => $p['intro'] ?? null, 'meta_description' => $p['meta_description'] ?? null,
                    'old_path' => $p['old_path'] ?? null, 'sections' => $p['sections'] ?? [], 'form' => $p['form'] ?? null, 'extra' => array_diff_key($p, array_flip($known)), 'status' => 'ready'];
            }
        }
        foreach ($products as $p) {
            $this->saveProduct($p, $user, 'import');
            $n['products']++;
        }
        foreach ($services as $s) {
            $this->saveService($s, $user, 'import');
            $n['services']++;
        }
        foreach ($pages as $p) {
            $this->savePage($p, $user, 'import');
            $n['pages']++;
        }
        return $n;
    }

    /** Reads content/ (repository layout) into a bundle. */
    public static function bundleFromFiles(string $dir): array
    {
        $rd = static fn (string $f) => json_decode((string) file_get_contents($f), true, 512, JSON_THROW_ON_ERROR);
        $b = ['featured' => $rd("$dir/featured.json"), 'benefits' => $rd("$dir/benefits.json")];
        foreach (self::LANGS as $l) {
            $b[$l] = ['site' => $rd("$dir/$l/site.json"), 'strings' => $rd("$dir/$l/strings.json"), 'legal' => $rd("$dir/$l/legal.json"), 'pages' => $rd("$dir/$l/pages.json"), 'products' => [], 'services' => []];
            foreach (['products', 'services'] as $k) {
                $files = glob("$dir/$l/$k/*.json") ?: [];
                sort($files);
                foreach ($files as $f) {
                    $b[$l][$k][] = $rd($f);
                }
            }
        }
        return $b;
    }

    /** Writes a bundle as content/ files (used by the "sync with repository" export). */
    public static function bundleToFiles(array $b, string $dir): void
    {
        $w = static function (string $f, mixed $v): void {
            @mkdir(dirname($f), 0775, true);
            file_put_contents($f, json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n");
        };
        $w("$dir/featured.json", $b['featured']);
        $w("$dir/benefits.json", $b['benefits']);
        foreach (self::LANGS as $l) {
            foreach (['site', 'strings', 'legal', 'pages'] as $k) {
                $w("$dir/$l/$k.json", $b[$l][$k]);
            }
            foreach (['products', 'services'] as $k) {
                foreach ($b[$l][$k] as $e) {
                    $w("$dir/$l/$k/{$e['slug']}.json", $e);
                }
            }
        }
    }
}
