<?php
// Back office entry point: /admin/. Routes are ?r=name (see Admin.php).
declare(strict_types=1);
define('SITE_ROOT', dirname(__DIR__));
require SITE_ROOT . '/_app/bootstrap.php';

$cfg = app_config();
if ($cfg === null) {
    header('Location: install/', true, 302); // not installed yet: run the wizard
    exit;
}
use Italtherm\App\{Admin, Db};
try {
    $db = Db::fromConfig($cfg['db']);
} catch (Throwable $e) {
    http_response_code(500);
    exit('Database non raggiungibile. Controlla le credenziali in _app/config.php o contatta l’assistenza.');
}
(new Admin($db, $cfg, SITE_ROOT))->run();
