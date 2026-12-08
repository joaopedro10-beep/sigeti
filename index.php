<?php
require_once __DIR__ . "/vendor/autoload.php";

use App\Core\ErrorHandler;
use App\Core\Session;

ErrorHandler::register();

new Session();

require __DIR__ . "/routes/web.php";
