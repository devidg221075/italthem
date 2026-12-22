<?php
// Loads the renderer and builds the content bundle from the repository's content/ folder (CLI use and the golden test).
//   require 'server/app/Render/load-from-files.php';
//   $bundle = \Italtherm\Render\loadBundleFromFiles(__DIR__ . '/content');
//   $files  = \Italtherm\Render\Site::build($bundle, __DIR__);
declare(strict_types=1);

namespace Italtherm\Render;

require_once __DIR__ . '/bootstrap.php';

function loadBundleFromFiles(string $contentDir): array
{
    return Site::bundleFromFiles($contentDir);
}
