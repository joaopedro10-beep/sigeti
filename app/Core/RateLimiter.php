<?php

namespace App\Core;

/**
 * Limitador de taxa com janela fixa, guardado em arquivo (storage/throttle).
 * Cada chave tem um contador que zera WINDOW segundos após a primeira ocorrência.
 *
 * $key = "reset-email|" . $email;
 * if (RateLimiter::tooManyAttempts($key, 3, 3600)) { ... }
 * RateLimiter::hit($key, 3600);
 */
class RateLimiter
{
    public static function tooManyAttempts(string $key, int $maxAttempts, int $windowSeconds): bool
    {
        return self::read($key, $windowSeconds)["count"] >= $maxAttempts;
    }

    /** Registra uma ocorrência e devolve o total na janela atual. */
    public static function hit(string $key, int $windowSeconds): int
    {
        $entry = self::read($key, $windowSeconds);
        $entry["count"]++;
        self::write($key, $entry);

        return $entry["count"];
    }

    /** Segundos até a janela da chave expirar (0 se não há registro). */
    public static function availableIn(string $key, int $windowSeconds): int
    {
        $entry = self::read($key, $windowSeconds);

        return $entry["count"] > 0 ? max(0, $entry["start"] + $windowSeconds - time()) : 0;
    }

    public static function clear(string $key): void
    {
        $file = self::file($key);
        if (is_file($file)) {
            @unlink($file);
        }
    }

    /** @return array{count:int,start:int} */
    private static function read(string $key, int $windowSeconds): array
    {
        $file = self::file($key);
        $data = is_file($file) ? json_decode((string)@file_get_contents($file), true) : null;

        // Janela expirada (ou arquivo inexistente/corrompido): começa de novo
        if (!is_array($data) || !isset($data["count"], $data["start"])
            || $data["start"] + $windowSeconds <= time()) {
            return ["count" => 0, "start" => time()];
        }

        return ["count" => (int)$data["count"], "start" => (int)$data["start"]];
    }

    private static function write(string $key, array $entry): void
    {
        $file = self::file($key);
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($file, json_encode($entry), LOCK_EX);
    }

    private static function file(string $key): string
    {
        return __DIR__ . "/../../storage/throttle/" . hash("sha256", $key) . ".json";
    }
}
