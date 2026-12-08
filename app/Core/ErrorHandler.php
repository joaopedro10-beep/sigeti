<?php

namespace App\Core;

use League\Plates\Engine;

/**
 * Tratamento global de erros: registra no log e, fora do modo debug,
 * mostra uma página genérica (sem expor SQL, caminhos ou stack trace).
 */
class ErrorHandler
{
    public static function register(): void
    {
        error_reporting(E_ALL);
        ini_set("display_errors", APP_DEBUG ? "1" : "0");
        ini_set("log_errors", "1");

        set_exception_handler([self::class, "handleException"]);
    }

    public static function handleException(\Throwable $exception): void
    {
        Log::error("Exceção não tratada em " . ($_SERVER["REQUEST_METHOD"] ?? "CLI") . " " . ($_SERVER["REQUEST_URI"] ?? ""), $exception);

        if (PHP_SAPI === "cli") {
            fwrite(STDERR, (string)$exception . PHP_EOL);
            return;
        }

        if (!headers_sent()) {
            http_response_code(500);
        }

        if (APP_DEBUG) {
            echo "<pre style='white-space:pre-wrap'>" . htmlspecialchars((string)$exception) . "</pre>";
            return;
        }

        try {
            // Renderiza direto (sem consultar o banco, que pode ser a causa do erro)
            echo (new Engine(__DIR__ . "/../Views/Error", "php"))->render("error", [
                "errorCode" => 500,
                "homeUrl" => "/",
            ]);
        } catch (\Throwable) {
            echo "Ocorreu um erro inesperado. Tente novamente mais tarde.";
        }
    }
}
