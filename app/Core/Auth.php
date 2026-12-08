<?php

namespace App\Core;

use App\Models\Role\RolePermission;

class Auth
{
    public static function user()
    {
        $session = new Session();
        return $session->auth ?? null;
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
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            Message::warning("Você precisa fazer login para continuar.");
            redirect("/entrar");
        }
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
