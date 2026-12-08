<?php

namespace App\Core;

/**
 * Log simples em arquivo: storage/logs/app-AAAA-MM-DD.log
 */
class Log
{
    public static function error(string $message, ?\Throwable $exception = null): void
    {
        self::write("ERROR", $message, $exception);
    }

    public static function warning(string $message, ?\Throwable $exception = null): void
    {
        self::write("WARNING", $message, $exception);
    }

    private static function write(string $level, string $message, ?\Throwable $exception): void
    {
        $line = sprintf("[%s] %s: %s", date("Y-m-d H:i:s"), $level, $message);

        if ($exception) {
            $line .= sprintf(
                " | %s: %s em %s:%d",
                get_class($exception),
                $exception->getMessage(),
                $exception->getFile(),
                $exception->getLine()
            );
            if ($previous = $exception->getPrevious()) {
                $line .= sprintf(" | causa %s: %s", get_class($previous), $previous->getMessage());
            }
        }

        $dir = __DIR__ . "/../../storage/logs";
        if ((is_dir($dir) || @mkdir($dir, 0775, true))
            && @file_put_contents("{$dir}/app-" . date("Y-m-d") . ".log", $line . PHP_EOL, FILE_APPEND | LOCK_EX) !== false) {
            return;
        }

        error_log("[SIGETI] " . $line);
    }
}
