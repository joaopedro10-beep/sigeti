<?php

namespace App\Core;

use App\Models\Role\RolePermission;
use App\Models\User;

class Auth
{
    /** Chave da sessão com o horário (timestamp) da última requisição do usuário logado */
    private const LAST_ACTIVITY = "_last_activity";

    /** Se a sessão foi encerrada por inatividade nesta requisição */
    private static bool $expired = false;

    /** Evita regravar a última atividade mais de uma vez por requisição */
    private static bool $touched = false;

    public static function user()
    {
        $session = new Session();
        $user = $session->auth ?? null;

        if (!$user || self::$touched) {
            return $user;
        }

        $lastActivity = (int)($_SESSION[self::LAST_ACTIVITY] ?? 0);

        if (time() - $lastActivity > SESSION_IDLE_MINUTES * 60) {
            self::logout();
            self::$expired = true;
            return null;
        }

        self::touch();
        return $user;
    }

    /** Marca agora como a última atividade do usuário logado (também usado no login). */
    public static function touch(): void
    {
        $_SESSION[self::LAST_ACTIVITY] = time();
        self::$touched = true;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function roleId(): ?int
    {
        $user = self::user();
        return isset($user->role_id) ? (int) $user->role_id : null;
    }

    public static function hasPermission(string $permission): bool
    {
        $roleId = self::roleId();

        if (!$roleId) {
            return false;
        }

        return RolePermission::userHasPermission($roleId, $permission);
    }

    /**
     * Página inicial do usuário logado, de acordo com as permissões do perfil.
     * Retorna null quando o perfil não dá acesso a nenhuma área do sistema.
     */
    public static function home(): ?string
    {
        if (self::hasPermission(Permission::VIEW_MANAGER_DASHBOARD)) {
            return "/admin/dashboard";
        }

        if (self::hasPermission(Permission::VIEW_TECHNICIAN_DASHBOARD)) {
            return "/tecnico/dashboard";
        }

        if (self::hasPermission(Permission::VIEW_REQUESTER_DASHBOARD)) {
            return "/professor/dashboard";
        }

        return null;
    }

    public static function logout(): void
    {
        $session = new Session();
        $session->unset('auth');
        $session->unset('_csrf');
        $session->unset(self::LAST_ACTIVITY);
        self::$touched = false;
        // Novo ID de sessão: o ID usado enquanto logado deixa de valer.
        $session->regenerate();
        self::$verified = false;
    }

    /** Evita consultar o banco mais de uma vez por requisição. */
    private static bool $verified = false;

    public static function requireLogin(): void
    {
        if (!self::check()) {
            Message::warning(self::$expired
                ? "Sua sessão expirou por inatividade. Faça login novamente."
                : "Você precisa fazer login para continuar.");
            redirect("/entrar");
        }

        self::verifySessionUser();
    }

    /**
     * Confere se o usuário da sessão ainda existe e está ativo.
     * Encerra a sessão de quem foi inativado/excluído e atualiza o perfil se ele mudou.
     */
    private static function verifySessionUser(): void
    {
        if (self::$verified) {
            return;
        }

        $user = User::find((int)self::user()->id);

        if (!$user || $user->getStatus() !== User::ACTIVE || !$user->getRoleId()) {
            self::logout();
            Message::warning("Sua sessão foi encerrada. Faça login novamente.");
            redirect("/entrar");
        }

        if ($user->getRoleId() !== self::roleId()) {
            self::user()->role_id = $user->getRoleId();
        }

        self::$verified = true;
    }

    public static function requirePermission(string $permission): void
    {
        self::requireLogin();

        if (!self::hasPermission($permission)) {
            Message::error("Você não tem autorização para acessar esta página.");
            redirect("/erro/403");
        }
    }
}
