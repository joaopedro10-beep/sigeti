<?php
// Não revelar a versão do PHP (reforço caso o mod_headers não esteja ativo)
header_remove("X-Powered-By");

require_once __DIR__ . "/vendor/autoload.php";

use App\Core\ErrorHandler;
use App\Core\Session;

ErrorHandler::register();

new Session();

require __DIR__ . "/routes/web.php";
