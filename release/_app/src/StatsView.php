<?php
declare(strict_types=1);

namespace Italtherm\App;

/** Statistics screens of the back office (read only). `$url(array $query)` builds a link to the same screen. */
final class StatsView
{
    private const PERIODS = [7 => '7 giorni', 30 => '30 giorni', 90 => '90 giorni', 365 => '12 mesi'];
    private const LANGS = ['it' => 'Italiano', 'en' => 'Inglese', 'de' => 'Tedesco', 'fr' => 'Francese', 'es' => 'Spagnolo', 'pt' => 'Portoghese', 'tr' => 'Turco', 'ar' => 'Arabo', 'ru' => 'Russo', 'zh' => 'Cinese', 'pl' => 'Polacco', 'nl' => 'Olandese', 'ro' => 'Rumeno', 'el' => 'Greco', 'hi' => 'Hindi', 'ja' => 'Giapponese', 'ko' => 'Coreano', 'uk' => 'Ucraino'];

    /** @param array<string,string> $names product slug => "code · title" */
    public function __construct(private Db $db, private \Closure $url, private array $names)
    {
    }

    private static function h(mixed $v): string
    {
        return View::h($v);
    }

    private static function n(int|float $v, int $dec = 0): string
    {
        return number_format($v, $dec, ',', '.');
    }

    private static function secs(int $s): string
    {
        return $s < 60 ? "$s s" : intdiv($s, 60) . ' min ' . ($s % 60) . ' s';
    }

    public static function country(?string $c): string
    {
        if (!$c) {
            return 'Non rilevato';
        }
        $n = class_exists(\Locale::class) ? \Locale::getDisplayRegion("-$c", 'it') : '';
        return $n ?: $c;
    }

    private function pageName(string $path): string
    {
        if (preg_match('#^/(en|it)/(?:products|prodotti)/([a-z0-9-]+)/$#', $path, $m) && isset($this->names[$m[2]])) {
            return $this->names[$m[2]] . ' (' . strtoupper($m[1]) . ')';
        }
        return $path;
    }

    private function label(string $dim, string $v): string
    {
        return match ($dim) {
            'country' => self::country($v), 'lang' => self::LANGS[$v] ?? strtoupper($v), 'screen' => Stats::SCREENS[$v] ?? $v, 'entry' => $this->pageName($v),
            'step' => implode('  →  ', array_map(fn ($p) => $this->pageName(trim($p)), explode(' > ', $v))),
            'action' => (static fn (array $p, callable $name) => (Stats::ACTIONS[$p[0]] ?? $p[0]) . (isset($p[1]) ? ' · ' . $name($p[1]) : ''))(explode(' ', $v, 2), fn ($p) => $this->pageName($p)),
            default => $v,
        };
    }

    /** @param array<string,int> $rows */
    private function bars(string $dim, array $rows, int $max = 10): string
    {
        if (!$rows) {
            return '<p class="mut">Ancora nessun dato nel periodo.</p>';
        }
        $tot = array_sum($rows);
        $top = max($rows);
        $o = '';
        foreach (array_slice($rows, 0, $max, true) as $k => $n) {
            $l = self::h($this->label($dim, (string) $k));
            $o .= '<div class="hb"><div class="hl"><span title="' . $l . '">' . $l . '</span><b>' . self::n($n) . ' <span class="mut sm">' . round(100 * $n / $tot) . '%</span></b></div><div class="ht"><i style="width:' . max(2, (int) round(100 * $n / $top)) . '%"></i></div></div>';
        }
        return $o . (count($rows) > $max ? '<p class="mut sm">Altre ' . (count($rows) - $max) . ' voci nel file CSV.</p>' : '');
    }

    public function csv(int $days): void
    {
        $since = gmdate('Y-m-d', time() - ($days - 1) * 86400);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="statistiche.csv"');
        $o = fopen('php://output', 'w');
        fwrite($o, "\xEF\xBB\xBF");
        fputcsv($o, ['Giorno', 'Tipo', 'Valore', 'Numero'], ',', '"', '');
        $safe = static fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : $v; // values from outside must not become formulas
        foreach ($this->db->all('SELECT day, path, hits FROM page_hits WHERE day>=? ORDER BY day, hits DESC', [$since]) as $r) {
            fputcsv($o, [$r['day'], 'Pagina vista', $r['path'], $r['hits']], ',', '"', '');
        }
        $dims = ['entry' => 'Pagina di ingresso', 'channel' => 'Canale', 'source' => 'Provenienza', 'campaign' => 'Campagna', 'country' => 'Paese', 'lang' => 'Lingua', 'device' => 'Dispositivo', 'browser' => 'Browser', 'os' => 'Sistema', 'screen' => 'Schermo', 'hour' => 'Ora', 'step' => 'Passaggio', 'action' => 'Azione'];
        foreach ($this->db->all('SELECT day, dim, val, hits FROM stat_daily WHERE day>=? ORDER BY day, dim, hits DESC', [$since]) as $r) {
            fputcsv($o, [$r['day'], $dims[$r['dim']] ?? $r['dim'], $safe($this->label($r['dim'], $r['val'])), $r['hits']], ',', '"', '');
        }
    }

    public function overview(int $days): string
    {
        $days = isset(self::PERIODS[$days]) ? $days : 30;
        $since = gmdate('Y-m-d', time() - ($days - 1) * 86400);
        $prev = gmdate('Y-m-d', time() - (2 * $days - 1) * 86400);
        $dims = [];
        foreach ($this->db->all('SELECT dim, val, SUM(hits) h FROM stat_daily WHERE day>=? GROUP BY dim, val ORDER BY h DESC', [$since]) as $r) {
            $dims[$r['dim']][$r['val']] = (int) $r['h'];
        }
        $d = static fn (string $k): array => $dims[$k] ?? [];
        $views = (int) $this->db->val('SELECT COALESCE(SUM(hits),0) FROM page_hits WHERE day>=?', [$since]);
        $viewsPrev = (int) $this->db->val('SELECT COALESCE(SUM(hits),0) FROM page_hits WHERE day>=? AND day<?', [$prev, $since]);
        $visits = array_sum($d('entry'));
        $visitsPrev = (int) $this->db->val("SELECT COALESCE(SUM(hits),0) FROM stat_daily WHERE dim='entry' AND day>=? AND day<?", [$prev, $since]);
        $req = (int) $this->db->val("SELECT COUNT(*) FROM requests WHERE status<>'spam' AND created_at>=?", ["$since 00:00:00"]);
        $ok = (int) $this->db->val('SELECT COUNT(*) FROM stat_visits WHERE started_at>=?', ["$since 00:00:00"]);
        $avg = (float) $this->db->val('SELECT AVG(t) FROM (SELECT SUM(secs) t FROM stat_views WHERE at>=? GROUP BY visit_id) x', ["$since 00:00:00"]);
        $delta = static function (int $a, int $b): string {
            if ($b === 0) {
                return '<span class="mut sm">nessun periodo precedente</span>';
            }
            $p = (int) round(100 * ($a - $b) / $b);
            return '<span class="pill ' . ($p >= 0 ? 'ok' : 'warn') . '">' . ($p >= 0 ? '▲ +' : '▼ ') . $p . '%</span> <span class="mut sm">sul periodo prima</span>';
        };
        $card = static fn (string $l, string $v, string $f) => '<div class="card kc"><div class="mut sm">' . $l . '</div><div class="kpi">' . $v . '</div><div class="kf">' . $f . '</div></div>';

        $h = '<div class="card row wrap sp"><div class="row wrap">';
        foreach (self::PERIODS as $k => $l) {
            $h .= '<a class="btn s' . ($k === $days ? ' p' : '') . '" href="' . self::h(($this->url)(['d' => $k])) . '"' . ($k === $days ? ' aria-current="true"' : '') . '>' . $l . '</a>';
        }
        $h .= '</div><a class="btn s" href="' . self::h(($this->url)(['d' => $days, 'csv' => 1])) . '">Scarica CSV</a></div>';
        $h .= '<div class="grid g4" style="margin-top:18px">'
            . $card('Visite', self::n($visits), $delta($visits, $visitsPrev))
            . $card('Pagine viste', self::n($views), $delta($views, $viewsPrev))
            . $card('Pagine per visita', $visits ? self::n($views / $visits, 1) : '—', '<span class="mut sm">media del periodo</span>')
            . $card('Richieste dai moduli', self::n($req), $visits ? '<span class="mut sm">' . self::n(100 * $req / $visits, 1) . '% delle visite</span>' : '<span class="mut sm">nel periodo</span>')
            . '</div>';

        // chart: days, or months for the longest period
        $by = array_column($this->db->all('SELECT day, SUM(hits) h FROM page_hits WHERE day>=? GROUP BY day', [$since]), 'h', 'day');
        $vis = array_column($this->db->all("SELECT day, SUM(hits) h FROM stat_daily WHERE dim='entry' AND day>=? GROUP BY day", [$since]), 'h', 'day');
        $series = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $day = gmdate('Y-m-d', time() - $i * 86400);
            $k = $days > 90 ? substr($day, 0, 7) : $day;
            $series[$k] ??= [0, 0];
            $series[$k][0] += (int) ($by[$day] ?? 0);
            $series[$k][1] += (int) ($vis[$day] ?? 0);
        }
        $max = max(1, ...array_column($series, 0));
        $h .= '<div class="card" style="margin-top:18px"><h2>Pagine viste nel tempo</h2><div class="bars" style="height:150px" role="img" aria-label="Pagine viste nel periodo: ' . self::n($views) . '">';
        foreach ($series as $k => [$v, $s]) {
            $lbl = strlen((string) $k) === 7 ? substr($k, 5) . '/' . substr($k, 0, 4) : gmdate('d/m/Y', strtotime($k . ' UTC'));
            $h .= '<i title="' . self::h("$lbl: $v pagine, $s visite") . '" style="height:' . max(2, (int) round(100 * $v / $max)) . '%"></i>';
        }
        $h .= '</div><div class="row sp mut sm"><span>' . self::h(gmdate('d/m/Y', strtotime($since . ' UTC'))) . '</span><span>oggi</span></div></div>';

        $box = fn (string $title, string $dim, string $note = '', int $max = 10) => '<div class="card"><h2>' . $title . '</h2>' . ($note !== '' ? '<p class="mut sm">' . $note . '</p>' : '') . $this->bars($dim, $d($dim), $max) . '</div>';
        $pages = [];
        foreach ($this->db->all('SELECT path, SUM(hits) h FROM page_hits WHERE day>=? GROUP BY path ORDER BY h DESC', [$since]) as $r) {
            $pages[$r['path']] = (int) $r['h'];
        }
        $hours = array_fill_keys(array_map(static fn ($x) => sprintf('%02d', $x), range(0, 23)), 0);
        foreach ($d('hour') as $k => $v) {
            $hours[sprintf('%02d', (int) $k)] = $v;
        }
        $hm = max(1, ...array_values($hours));
        $hb = '';
        foreach ($hours as $k => $v) {
            $hb .= '<i title="Ore ' . $k . ': ' . $v . ' pagine" style="height:' . max(2, (int) round(100 * $v / $hm)) . '%"></i>';
        }
        $h .= '<h2 style="margin:26px 0 12px">Da dove arrivano</h2><div class="grid g2">' . $box('Canali', 'channel') . $box('Siti di provenienza', 'source') . $box('Paesi', 'country', 'Stimati dal fuso orario del dispositivo, senza usare l’indirizzo IP.') . $box('Campagne', 'campaign', 'Compaiono se nei link usi utm_source, utm_medium e utm_campaign.') . '</div>'
            . '<h2 style="margin:26px 0 12px">Cosa visitano</h2><div class="grid g2"><div class="card"><h2>Pagine più viste</h2>' . $this->bars('entry', $pages, 15) . '</div>' . $box('Pagine di ingresso', 'entry', 'La prima pagina aperta in ogni visita.', 15) . $box('Passaggi tra le pagine', 'step', 'Da quale pagina a quale altra, su tutte le visite.', 15) . $box('Azioni', 'action', 'Clic su telefono, email, WhatsApp e PDF.') . '</div>'
            . '<h2 style="margin:26px 0 12px">Con cosa navigano</h2><div class="grid g2">' . $box('Dispositivi', 'device') . $box('Formato dello schermo', 'screen', 'Larghezza della finestra del browser.') . $box('Browser', 'browser') . $box('Sistemi', 'os') . $box('Lingua del browser', 'lang')
            . '<div class="card"><h2>Orari</h2><p class="mut sm">Pagine viste per ora del giorno (ora italiana).</p><div class="bars" role="img" aria-label="Pagine viste per ora del giorno">' . $hb . '</div><div class="row sp mut sm"><span>00</span><span>06</span><span>12</span><span>18</span><span>23</span></div></div></div>';

        // single visits
        $rows = $this->db->all('SELECT v.*, (SELECT COUNT(*) FROM stat_views w WHERE w.visit_id=v.id) n, (SELECT SUM(secs) FROM stat_views w WHERE w.visit_id=v.id) s, (SELECT path FROM stat_views w WHERE w.visit_id=v.id ORDER BY seq LIMIT 1) p FROM stat_visits v WHERE v.started_at>=? ORDER BY v.started_at DESC LIMIT 100', ["$since 00:00:00"]);
        $h .= '<h2 style="margin:26px 0 12px">Percorsi delle singole visite</h2><div class="card"><p class="mut sm">Solo i visitatori che hanno premuto «Accetta»: ' . self::n($ok) . ' visite nel periodo' . ($avg > 0 ? ', durata media ' . self::secs((int) round($avg)) : '') . '. Si cancellano dopo ' . Stats::KEEP_VISITS_DAYS . ' giorni.</p>';
        if (!$rows) {
            return $h . '<p class="mut">Ancora nessuna visita con consenso.</p></div>';
        }
        $h .= '<div style="overflow-x:auto"><table class="t"><tr><th>Inizio</th><th>Provenienza</th><th>Paese</th><th>Dispositivo</th><th>Prima pagina</th><th>Pagine</th><th>Durata</th></tr>';
        foreach ($rows as $r) {
            $h .= '<tr><td><a href="' . self::h(($this->url)(['d' => $days, 'v' => $r['id']])) . '">' . self::h(View::dt($r['started_at'])) . '</a></td><td>' . self::h($r['source']) . '</td><td>' . self::h(self::country($r['country'])) . '</td><td>' . self::h($r['device']) . '</td><td>' . self::h($this->pageName((string) $r['p'])) . '</td><td>' . (int) $r['n'] . '</td><td>' . self::secs((int) $r['s']) . '</td></tr>';
        }
        return $h . '</table></div></div>';
    }

    public function visit(string $id, int $days): string
    {
        $v = $this->db->one('SELECT * FROM stat_visits WHERE id=?', [$id]);
        $back = '<p><a class="btn s" href="' . self::h(($this->url)(['d' => $days])) . '">← Torna alle statistiche</a></p>';
        if (!$v) {
            return $back . '<div class="card">Visita non trovata: può essere stata cancellata dal visitatore o dopo ' . Stats::KEEP_VISITS_DAYS . ' giorni.</div>';
        }
        $rows = [['Inizio', View::dt($v['started_at'])], ['Canale', $v['channel']], ['Provenienza', $v['source']], ['Campagna', $v['campaign'] ?: '—'], ['Paese (dal fuso orario)', self::country($v['country'])], ['Lingua del browser', self::LANGS[$v['lang']] ?? strtoupper((string) $v['lang'])],
            ['Dispositivo', $v['device']], ['Browser', $v['browser']], ['Sistema', $v['os']], ['Schermo', $v['screen'] ? str_replace('x', ' × ', $v['screen']) . ' px' : '—'], ['Finestra', $v['viewport'] ? str_replace('x', ' × ', $v['viewport']) . ' px' : '—']];
        $h = $back . '<div class="grid g2"><div class="card"><h2>Visita</h2><table class="t">';
        foreach ($rows as [$k, $x]) {
            $h .= '<tr><th scope="row">' . self::h($k) . '</th><td>' . self::h($x) . '</td></tr>';
        }
        $h .= '</table></div><div class="card"><h2>Percorso</h2><table class="t"><tr><th>#</th><th>Pagina</th><th>Ora</th><th>Tempo</th></tr>';
        foreach ($this->db->all('SELECT * FROM stat_views WHERE visit_id=? ORDER BY seq', [$id]) as $i => $p) {
            $h .= '<tr><td>' . ($i + 1) . '</td><td><a href="' . self::h($p['path']) . '" target="_blank" rel="noopener">' . self::h($this->pageName($p['path'])) . '</a></td><td>' . self::h(View::dt($p['at'])) . '</td><td>' . self::secs((int) $p['secs']) . '</td></tr>';
        }
        return $h . '</table></div></div>';
    }
}
