<?php
declare(strict_types=1);

namespace Italtherm\App;

/**
 * Media library: images (originals in assets/img/src, WebP variants in assets/img/opt + manifest.json, same format as the Node
 * pipeline `npm run images`) and PDFs (assets/docs). Needs the GD extension with WebP support.
 */
final class Media
{
    public const WIDTHS = [480, 720, 960, 1600];
    public const MAX_BYTES = 25 * 1024 * 1024;

    public function __construct(private Db $db, private string $root)
    {
    }

    public static function safeName(string $name): string
    {
        $info = pathinfo($name);
        $base = preg_replace('/[^A-Za-z0-9._-]+/', '-', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $info['filename'] ?? 'file') ?: 'file');
        $base = trim((string) $base, '-.') ?: 'file';
        return substr($base, 0, 80) . (isset($info['extension']) ? '.' . strtolower(preg_replace('/[^A-Za-z0-9]/', '', $info['extension'])) : '');
    }

    private function manifestPath(): string
    {
        return $this->root . '/assets/img/opt/manifest.json';
    }

    private function loadManifest(): array
    {
        $f = $this->manifestPath();
        return is_file($f) ? (json_decode((string) file_get_contents($f), true) ?: []) : [];
    }

    private function saveManifest(array $m): void
    {
        ksort($m);
        $tmp = $this->manifestPath() . '.tmp';
        file_put_contents($tmp, json_encode($m, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        rename($tmp, $this->manifestPath());
    }

    /** @param array{tmp_name:string,name:string,size:int,error:int} $f @return array<string,mixed> */
    public function addImage(array $f, ?array $user, ?string $alt_it = null, ?string $alt_en = null): array
    {
        if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > self::MAX_BYTES) {
            throw new \RuntimeException('Caricamento non riuscito o file troppo grande (max 25 MB).');
        }
        $info = @getimagesize($f['tmp_name']);
        $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
        if (!$info || !isset($types[$info[2]])) {
            throw new \RuntimeException('Formato non supportato: usa JPG, PNG o WebP.');
        }
        if (!function_exists('imagewebp')) {
            throw new \RuntimeException('Il server non ha il supporto WebP di GD: contatta l’hosting.');
        }
        [$w, $h] = $info;
        if ($w * $h > 60_000_000) {
            throw new \RuntimeException('Immagine troppo grande (oltre 60 megapixel).');
        }
        $ext = $types[$info[2]];
        $base = pathinfo(self::safeName($f['name']), PATHINFO_FILENAME);
        $name = "$base.$ext";
        $n = 2;
        while ($this->db->val('SELECT 1 FROM media WHERE file=?', [$name]) || is_file("{$this->root}/assets/img/src/$name")) {
            $name = "$base-$n.$ext";
            $n++;
        }
        foreach (['assets/img/src', 'assets/img/opt'] as $d) {
            if (!is_dir("{$this->root}/$d") && !@mkdir("{$this->root}/$d", 0775, true)) {
                throw new \RuntimeException("Cartella non scrivibile: $d");
            }
        }
        if (!move_uploaded_file($f['tmp_name'], "{$this->root}/assets/img/src/$name") && !@copy($f['tmp_name'], "{$this->root}/assets/img/src/$name")) {
            throw new \RuntimeException('Impossibile salvare il file.');
        }
        $src = match ($info[2]) {
            IMAGETYPE_JPEG => imagecreatefromjpeg("{$this->root}/assets/img/src/$name"),
            IMAGETYPE_PNG => imagecreatefrompng("{$this->root}/assets/img/src/$name"),
            default => imagecreatefromwebp("{$this->root}/assets/img/src/$name"),
        };
        if (!$src) {
            throw new \RuntimeException('Immagine non leggibile.');
        }
        imagepalettetotruecolor($src);
        imagealphablending($src, true);
        imagesavealpha($src, true);
        $variants = [];
        $widths = array_values(array_filter(self::WIDTHS, fn ($x) => $x <= $w)) ?: [$w];
        foreach ($widths as $tw) {
            $th = (int) round($h * $tw / $w);
            $dst = $tw === $w ? $src : imagescale($src, $tw, $th, IMG_BICUBIC);
            $tmp = tempnam(sys_get_temp_dir(), 'itw');
            imagewebp($dst, $tmp, 78);
            $hash = substr(sha1_file($tmp), 0, 8);
            $file = "$base-$tw.$hash.webp";
            rename($tmp, "{$this->root}/assets/img/opt/$file");
            @chmod("{$this->root}/assets/img/opt/$file", 0644);
            $variants[] = ['w' => $tw, 'file' => $file, 'format' => 'webp'];
            if ($dst !== $src) {
                imagedestroy($dst);
            }
        }
        imagedestroy($src);
        $m = $this->loadManifest();
        $m[$name] = ['width' => $w, 'height' => $h, 'variants' => $variants];
        $this->saveManifest($m);
        $this->db->run('INSERT INTO media (file, kind, orig_name, mime, width, height, bytes, alt_it, alt_en, uploaded_by, uploaded_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
            [$name, 'image', $f['name'], $info['mime'], $w, $h, (int) $f['size'], $alt_it, $alt_en, $user['id'] ?? null, gmdate('Y-m-d H:i:s')]);
        return ['file' => $name, 'width' => $w, 'height' => $h];
    }

    /** @return array<string,mixed> */
    public function addPdf(array $f, string $slug, ?array $user): array
    {
        if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > self::MAX_BYTES * 2) {
            throw new \RuntimeException('Caricamento non riuscito o PDF troppo grande (max 50 MB).');
        }
        $head = (string) file_get_contents($f['tmp_name'], false, null, 0, 5);
        if ($head !== '%PDF-') {
            throw new \RuntimeException('Il file non è un PDF valido.');
        }
        if (!preg_match('/^[a-z0-9][a-z0-9-]{0,78}$/', $slug)) {
            throw new \RuntimeException('Nome documento non valido.');
        }
        $dir = $this->root . '/assets/docs';
        if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
            throw new \RuntimeException('Cartella assets/docs non scrivibile.');
        }
        if (!move_uploaded_file($f['tmp_name'], "$dir/$slug.pdf") && !@copy($f['tmp_name'], "$dir/$slug.pdf")) {
            throw new \RuntimeException('Impossibile salvare il PDF.');
        }
        @chmod("$dir/$slug.pdf", 0644);
        $this->db->upsert('media', ['file' => "docs/$slug.pdf", 'kind' => 'pdf', 'orig_name' => $f['name'], 'mime' => 'application/pdf', 'width' => null, 'height' => null,
            'bytes' => (int) $f['size'], 'alt_it' => null, 'alt_en' => null, 'uploaded_by' => $user['id'] ?? null, 'uploaded_at' => gmdate('Y-m-d H:i:s')], ['file']);
        return ['file' => "docs/$slug.pdf"];
    }

    /** All images known to the optimised manifest, with the media row if any. */
    public function images(): array
    {
        $rows = [];
        foreach ($this->db->all("SELECT * FROM media WHERE kind='image'") as $r) {
            $rows[$r['file']] = $r;
        }
        $out = [];
        foreach ($this->loadManifest() as $name => $e) {
            $v = $e['variants'][0]['file'] ?? null;
            $out[] = ['file' => $name, 'width' => $e['width'], 'height' => $e['height'], 'thumb' => $v ? '/assets/img/opt/' . rawurlencode($v) : null,
                'alt_it' => $rows[$name]['alt_it'] ?? '', 'alt_en' => $rows[$name]['alt_en'] ?? '', 'uploaded_at' => $rows[$name]['uploaded_at'] ?? null];
        }
        usort($out, fn ($a, $b) => strcmp((string) $b['uploaded_at'], (string) $a['uploaded_at']) ?: strcmp($a['file'], $b['file']));
        return $out;
    }
}
