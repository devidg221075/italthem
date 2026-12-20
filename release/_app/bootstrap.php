<?php
declare(strict_types=1);
// Shared bootstrap for the admin panel, the CLI and the contact/hit endpoints.
// `APP_ROOT` = this folder (_app on the server); `SITE_ROOT` = public web root (folder with assets/, en/, it/).

define('APP_ROOT', __DIR__);
if (!defined('SITE_ROOT')) {
    define('SITE_ROOT', dirname(__DIR__));
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'Italtherm\\App\\';
    if (strncmp($class, $prefix, strlen($prefix)) === 0) {
        $file = APP_ROOT . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

/** Loads the generated config (written by the install wizard); null when the panel is not installed yet. */
function app_config(): ?array
{
    static $cfg = false;
    if ($cfg === false) {
        $file = APP_ROOT . '/config.php';
        $cfg = is_file($file) ? (require $file) : null;
    }
    return is_array($cfg) ? $cfg : null;
}
