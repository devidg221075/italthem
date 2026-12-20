<?php
// Port of src/lib/images.mjs: responsive WebP variants from assets/img/opt/manifest.json.
declare(strict_types=1);

namespace Italtherm\Render;

final class Images
{
    public const OPT_URL = '/assets/img/opt/';

    /** `sizes` per layout context (breakpoints match site.css: 1000/600 px). */
    public const SIZES = [
        'hero' => '(min-width:1001px) 50vw, 100vw',
        'rail' => '(min-width:420px) 300px, 74vw',
        'card' => '(min-width:1001px) 380px, (min-width:601px) 50vw, 100vw',
        'service' => '(min-width:1001px) 290px, (min-width:601px) 50vw, 100vw',
        'about' => '(min-width:1001px) 600px, 100vw',
        'banner' => '(min-width:1001px) 46vw, 1px',
        'gallery' => '(min-width:1001px) 50vw, 100vw',
        'block' => '(min-width:1001px) 720px, 100vw',
        'thumb' => '96px',
        'menu' => '64px',
    ];

    private const ORDER = ['class', 'src', 'srcset', 'sizes', 'width', 'height', 'alt', 'loading', 'decoding', 'fetchpriority'];

    /** @var array<string,mixed>|null */
    private ?array $manifest = null;

    public function __construct(private readonly string $root)
    {
    }

    private function load(): array
    {
        if ($this->manifest === null) {
            $file = rtrim($this->root, '/\\') . '/assets/img/opt/manifest.json';
            $raw = is_file($file) ? file_get_contents($file) : false;
            if ($raw === false) {
                throw new \RuntimeException("cannot read $file");
            }
            $this->manifest = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        }
        return $this->manifest;
    }

    /** 'https://…/Foo%20Bar.jpg?x' | 'Foo Bar.jpg' -> 'Foo Bar.jpg' (the key used in the manifest). */
    public static function sourceName(mixed $name): string
    {
        $s = Html::str($name);
        $s = preg_split('/[?#]/', $s, 2)[0];
        $s = rtrim($s, '/');
        $p = strrpos($s, '/');
        $base = $p === false ? $s : substr($s, $p + 1);
        return rawurldecode($base);
    }

    public function has(mixed $name): bool
    {
        return array_key_exists(self::sourceName($name), $this->load());
    }

    private function entry(mixed $name): array
    {
        $e = $this->load()[self::sourceName($name)] ?? null;
        if ($e === null) {
            throw new \RuntimeException('image "' . Html::str($name) . '" is not in assets/img/opt/manifest.json (run `npm run images`)');
        }
        return $e;
    }

    private static function urlOf(array $v): string
    {
        return self::OPT_URL . Html::encodeURIComponent(Html::str($v['file'] ?? null));
    }

    /** WebP variants sorted by width. */
    private static function webp(array $e): array
    {
        $vs = array_values(array_filter($e['variants'] ?? [], static fn ($v) => ($v['format'] ?? null) === 'webp'));
        usort($vs, static fn ($a, $b) => $a['w'] <=> $b['w']);
        return $vs;
    }

    /** URL of the largest WebP variant (used for og:image and JSON-LD). */
    public function url(mixed $name): string
    {
        $vs = self::webp($this->entry($name));
        if (!$vs) {
            throw new \RuntimeException('image "' . Html::str($name) . '" has no WebP variants');
        }
        return self::urlOf($vs[count($vs) - 1]);
    }

    /** Attribute data for an <img> (src = largest variant up to 960 px, srcset of all WebP variants, intrinsic size, loading/decoding). */
    public function attrs(mixed $name, ?string $sizes = null, bool $priority = false, string $alt = ''): array
    {
        $e = $this->entry($name);
        $vs = self::webp($e);
        if (!$vs) {
            throw new \RuntimeException('image "' . Html::str($name) . '" has no WebP variants');
        }
        $src = $vs[0];
        foreach (array_reverse($vs) as $v) {
            if ($v['w'] <= 960) {
                $src = $v;
                break;
            }
        }
        $a = [
            'src' => self::urlOf($src),
            'srcset' => implode(', ', array_map(fn ($v) => self::urlOf($v) . ' ' . $v['w'] . 'w', $vs)),
            'sizes' => $sizes,
            'width' => $src['w'],
            'height' => (int) floor(($src['w'] * $e['height']) / $e['width'] + 0.5), // Math.round
            'alt' => $alt,
            'decoding' => 'async',
        ];
        if ($priority) {
            $a['fetchpriority'] = 'high';
        } else {
            $a['loading'] = 'lazy';
        }
        return $a;
    }

    /** `<img>` markup; `$cls` adds a class and `$extra` is raw trusted attribute text. */
    public function tag(mixed $name, ?string $cls = null, string $extra = '', ?string $sizes = null, bool $priority = false, string $alt = ''): string
    {
        $a = $this->attrs($name, $sizes, $priority, $alt) + ['class' => $cls];
        $parts = [];
        foreach (self::ORDER as $k) {
            $v = $a[$k] ?? null;
            if (($v !== null && $v !== '') || $k === 'alt') {
                $parts[] = $k . '="' . e(Html::str($v)) . '"';
            }
        }
        return '<img ' . implode(' ', $parts) . $extra . '>';
    }

    /** `<link rel="preload" as="image">` for the LCP image; same srcset/sizes as its <img>. */
    public function preload(mixed $name, string $sizes): string
    {
        $a = $this->attrs($name, $sizes, true);
        return '<link rel="preload" as="image" imagesrcset="' . e($a['srcset']) . '" imagesizes="' . e($a['sizes']) . '" fetchpriority="high">';
    }
}
