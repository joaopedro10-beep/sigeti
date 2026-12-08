<?php

namespace App\Core;

/**
 * Limita tentativas de login com falha (proteção contra força bruta).
 *
 * - Por e-mail + IP: LIMIT_PER_ACCOUNT falhas na janela bloqueiam aquela combinação.
 * - Por IP: LIMIT_PER_IP falhas na janela bloqueiam o IP (tentativas em várias contas).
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
            if (RateLimiter::tooManyAttempts($key, $limit, self::WINDOW_SECONDS)) {
                $locked = max($locked, RateLimiter::availableIn($key, self::WINDOW_SECONDS));
            }
        }

        return $locked;
    }

    public static function registerFailure(string $email): void
    {
        foreach (array_keys(self::keys($email)) as $key) {
            RateLimiter::hit($key, self::WINDOW_SECONDS);
        }
    }

    /** Login bem-sucedido zera o contador da conta (o do IP expira sozinho). */
    public static function clear(string $email): void
    {
        RateLimiter::clear(array_key_first(self::keys($email)));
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
}
