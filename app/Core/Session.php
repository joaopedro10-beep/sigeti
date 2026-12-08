<?php
namespace App\Core;

class Session
{
    public function __construct()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            $savePath = __DIR__ . "/../../storage/sessions";
            if (!is_dir($savePath)) {
                @mkdir($savePath, 0770, true);
            }
            session_save_path($savePath);

            // Rejeita IDs de sessão que o servidor não criou (fixação de sessão)
            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');
            // O coletor de lixo não pode apagar a sessão antes do limite de inatividade
            ini_set('session.gc_maxlifetime', (string)max(1440, SESSION_IDLE_MINUTES * 60 + 300));

            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'domain'   => '',
                // Cookie só via HTTPS quando o sistema roda em HTTPS
                'secure'   => self::isHttps(),
                'httponly' => true,
                'samesite' => 'Strict'
            ]);

            session_start();
        }
    }

    private static function isHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443
            || str_starts_with(strtolower((string)APP_URL), 'https://');
    }

    public function __set(string $name, $value): void
    {
        $_SESSION[$name] = $value;
    }

    public function __get(string $name)
    {
        return $_SESSION[$name] ?? null;
    }

    public function __isset(string $name): bool
    {
        return $this->has($name);
    }

    public function all(): ?object
    {
        return (object)$_SESSION;
    }

    public function get(string $key): mixed
    {
        return isset($_SESSION[$key]) ? (object)$_SESSION[$key] : null;
    }

    public function set(string $key, mixed $value): self
    {
        $_SESSION[$key] = (is_array($value) ? (object)$value : $value);
        return $this;
    }

    public function unset(string $key): self
    {
        unset($_SESSION[$key]);
        return $this;
    }

    public function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    public function regenerate(): self
    {
        session_regenerate_id(true);
        return $this;
    }

    public function destroy(): self
    {
        $_SESSION = [];

        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }

        session_destroy();
        return $this;
    }
}