<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;

class ErrorController extends Controller
{
    public function __construct()
    {
        parent::__construct("Error");
    }

    public function index(?array $data): void
    {
        // O código vem da URL: aceita só números de status HTTP (evita XSS refletido)
        $errorCode = filter_var($data["errorCode"] ?? null, FILTER_VALIDATE_INT, [
            "options" => ["min_range" => 400, "max_range" => 599]
        ]) ?: 404;

        http_response_code($errorCode);

        echo $this->view->render("error", [
            "title" => $errorCode . " - Erro | " . APP_NAME,
            "errorCode" => $errorCode,
            "homeUrl" => (Auth::check() ? Auth::home() : null) ?? "/entrar",
        ]);
    }
}
