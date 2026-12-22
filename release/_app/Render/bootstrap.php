<?php
// Loads the whole renderer without Composer: require this file, then call \Italtherm\Render\Site::build().
declare(strict_types=1);

foreach (['Html', 'Routes', 'Assets', 'Icons', 'Images', 'Strings', 'Seo', 'SitePages', 'SearchIndex', 'Redirects', 'Context', 'Layout', 'Views', 'Site'] as $f) {
    require_once __DIR__ . '/' . $f . '.php';
}
