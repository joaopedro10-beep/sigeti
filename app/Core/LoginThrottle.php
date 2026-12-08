<?php

namespace App\Core;

/**
 * Limita tentativas de login com falha (proteção contra força bruta).
 *
 * - Por e-mail + IP: LIMIT_PER_ACCOUNT falhas na janela bloqueiam aquela combinação.
 * - Por IP: LIMIT_PER_IP falhas na janela bloqueiam o IP (tentativas em várias contas).
 *
 * Os contadores ficam em storage/throttle (um arquivo por chave, nome = hash).
 */
class LoginThrottle
{
    public const LIMIT_PER_ACCOUNT = 5;
    public const LIMIT_PER_IP = 20;
    public const WINDOW_SECONDS = 900; // 15 minutos

    /** Segundos restantes de bloqueio, ou 0 se pode tentar. */
    public static function secondsLocked(string $email): int
    {
        $locked = 0;

        foreach (self::keys($email) as $key => $limit) {
            $entry = self::read($key);
            if ($entry["count"] >= $limit) {
                $locked = max($locked, $entry["start"] + self::WINDOW_SECONDS - time());
            }
        }

        return max(0, $locked);
    }

    public static function registerFailure(string $email): void
    {
        foreach (array_keys(self::keys($email)) as $key) {
            $entry = self::read($key);
            $entry["count"]++;
            self::write($key, $entry);
        }
    }

    /** Login bem-sucedido zera o contador da conta (o do IP expira sozinho). */
    public static function clear(string $email): void
    {
        $file = self::file(array_key_first(self::keys($email)));
        if (is_file($file)) {
            @unlink($file);
        }
    }

    /** @return array<string,int> chave => limite */
    private static function keys(string $email): array
    {
        $ip = $_SERVER["REMOTE_ADDR"] ?? "cli";
        $email = mb_strtolower(trim($email));

        return [
            "account|{$email}|{$ip}" => self::LIMIT_PER_ACCOUNT,
            "ip|{$ip}" => self::LIMIT_PER_IP,
        ];
    }

    /** @return array{count:int,start:int} */
    private static function read(string $key): array
    {
        $file = self::file($key);
        $data = is_file($file) ? json_decode((string)@file_get_contents($file), true) : null;

        // Janela expirada (ou arquivo inexistente/corrompido): começa de novo
        if (!is_array($data) || !isset($data["count"], $data["start"])
            || $data["start"] + self::WINDOW_SECONDS <= time()) {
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
