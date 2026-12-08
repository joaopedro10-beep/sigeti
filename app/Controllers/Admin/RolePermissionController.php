<?php

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Connection;
use App\Core\Controller;
use App\Core\Message;
use App\Core\Permission;
use App\Models\Role\Permission as PermissionModel;
use App\Models\Role\Role;
use App\Models\Role\RolePermission;

class RolePermissionController extends Controller
{
    public function __construct()
    {
        parent::__construct("App");
        Auth::requirePermission(Permission::MANAGE_ROLE_PERMISSIONS);
    }

    public function edit(?array $data): void
    {
        $role = $this->findRoleOrFail($data);

        echo $this->view->render("admin/role/permissions", [
            "role" => $role,
            "permissions" => (new PermissionModel())->groupByGroup(),
            "currentPermissions" => array_map("intval", RolePermission::permissionIdsByRole($role->getId()))
        ]);
    }

    public function update(?array $data): void
    {
        $role = $this->findRoleOrFail($data);
        $backTo = "/admin/perfis/" . $role->getId() . "/permissoes";
        $this->validateCsrfToken($data, $backTo);

        if ($role->isProtected()) {
            Message::warning("O perfil é protegido e não pode ter as permissões alteradas.");
            redirect($backTo);
        }

        // Só aceita IDs de permissões que existem
        $validIds = [];
        foreach ((new PermissionModel())->groupByGroup() as $groupPermissions) {
            foreach ($groupPermissions as $permission) {
                $validIds[] = (int)$permission["id"];
            }
        }

        $permissionIds = array_values(array_intersect(
            array_unique(array_map("intval", (array)($data["permissions"] ?? []))),
            $validIds
        ));

        $connection = Connection::getInstance();

        try {
            // Apaga e regrava as permissões: tudo ou nada
            $connection->beginTransaction();
            RolePermission::syncPermissions($role->getId(), $permissionIds);
            $connection->commit();

        } catch (\Throwable $exception) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            error_log("[SIGETI] Falha ao salvar permissões do perfil #{$role->getId()}: " . $exception->getMessage());
            Message::error("Não foi possível salvar as permissões. Tente novamente.");
            redirect($backTo);
        }

        Message::success("Permissões atualizadas com sucesso!");
        redirect($backTo);
    }

    private function findRoleOrFail(?array $data): Role
    {
        $role = Role::find((int)($data["id"] ?? 0));

        if (!$role) {
            Message::error("Esse perfil não existe!");
            redirect("/admin/perfis");
        }

        return $role;
    }
}
