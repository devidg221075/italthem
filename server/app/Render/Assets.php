<?php
// Port of src/lib/assets.mjs: cache-busting asset URLs.
declare(strict_types=1);

namespace Italtherm\Render;

final class Assets
{
    /** @var array<string,string> */
    private array $cache = [];

    /** `$root` is the folder that contains `assets/`. */
    public function __construct(private readonly string $root)
    {
    }

    /** assetUrl('/assets/css/site.css') -> '/assets/css/site.css?v=1a2b3c4d' (first 8 hex digits of the file's sha1). */
    public function url(string $urlPath): string
    {
        if (!isset($this->cache[$urlPath])) {
            $file = rtrim($this->root, '/\\') . '/' . ltrim($urlPath, '/');
            $hash = is_file($file) ? sha1_file($file) : false;
            if ($hash === false) {
                throw new \RuntimeException("cannot read asset $file");
            }
            $this->cache[$urlPath] = $urlPath . '?v=' . substr($hash, 0, 8);
        }
        return $this->cache[$urlPath];
    }

    /** existsSync(root/rel) */
    public function exists(string $rel): bool
    {
        return file_exists(rtrim($this->root, '/\\') . '/' . ltrim($rel, '/'));
    }
}
