<?php

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Message;
use App\Core\Permission;
use App\Models\Role\Role;

class RoleController extends Controller
{
    public function __construct()
    {
        parent::__construct("App");
        Auth::requirePermission(Permission::VIEW_ROLES);
    }

    public function index(): void
    {
        $roles = (new Role())->orderBy("name", "ASC")->get();

        echo $this->view->render("admin/role/index", [
            "roles" => $roles
        ]);

        clear_old();
    }

    public function create(): void
    {
        Auth::requirePermission(Permission::CREATE_ROLE);

        echo $this->view->render("admin/role/create");
        clear_old();
    }

    public function store(?array $data): void
    {
        Auth::requirePermission(Permission::CREATE_ROLE);
        $this->validateCsrfToken($data, "/admin/perfis/cadastrar");

        $role = new Role();

        try {
            $role->fill([
                "name" => $data["name"] ?? "",
                "description" => $data["description"] ?? null,
            ]);

            $errors = array_merge($role->validate($data), $role->validateBusinessRule());

            if ($errors) {
                flash_old($data);
                foreach ($errors as $error) {
                    Message::warning($error);
                }
                redirect("/admin/perfis/cadastrar");
            }

            $role->save();

        } catch (\InvalidArgumentException $invalidArgumentException) {
            flash_old($data);
            Message::error($invalidArgumentException->getMessage());
            redirect("/admin/perfis/cadastrar");
        }

        Message::success("Perfil cadastrado com sucesso! Agora defina as permissões dele.");
        redirect("/admin/perfis/" . $role->getId() . "/permissoes");
    }

    public function edit(?array $data): void
    {
        Auth::requirePermission(Permission::EDIT_ROLE);

        $role = $this->findRoleOrFail($data);

        echo $this->view->render("admin/role/edit", [
            "role" => $role
        ]);
        clear_old();
    }

    public function update(?array $data): void
    {
        Auth::requirePermission(Permission::EDIT_ROLE);

        $role = $this->findRoleOrFail($data);
        $backTo = "/admin/perfis/editar/" . $role->getId();
        $this->validateCsrfToken($data, $backTo);

        if ($role->isProtected()) {
            Message::warning("Este perfil é protegido e não pode ser alterado.");
            redirect($backTo);
        }

        try {
            $role->fill([
                "name" => $data["name"] ?? "",
                "description" => $data["description"] ?? null,
            ]);

            $errors = array_merge($role->validate($data), $role->validateBusinessRule($role->getId()));

            if ($errors) {
                flash_old($data);
                foreach ($errors as $error) {
                    Message::warning($error);
                }
                redirect($backTo);
            }

            $role->save();

        } catch (\InvalidArgumentException $invalidArgumentException) {
            flash_old($data);
            Message::error($invalidArgumentException->getMessage());
            redirect($backTo);
        }

        Message::success("Perfil atualizado com sucesso!");
        redirect($backTo);
    }

    public function destroy(?array $data): void
    {
        Auth::requirePermission(Permission::DELETE_ROLE);

        $role = $this->findRoleOrFail($data);
        $this->validateCsrfToken($data, "/admin/perfis");

        if ($role->isProtected()) {
            Message::warning("Este perfil é protegido e não pode ser excluído.");
            redirect("/admin/perfis");
        }

        if ($role->existsUsers()) {
            Message::warning("Não é possível excluir: existem usuários com este perfil.");
            redirect("/admin/perfis");
        }

        if ($role->getId() === DEFAULT_ROLE_ID) {
            Message::warning("Não é possível excluir o perfil usado no auto-cadastro.");
            redirect("/admin/perfis");
        }

        $role->delete();

        Message::success("Perfil excluído com sucesso!");
        redirect("/admin/perfis");
    }

    private function findRoleOrFail(?array $data): Role
    {
        $role = Role::find((int)($data["id"] ?? 0));

        if (!$role) {
            Message::error("Perfil não encontrado ou não existe.");
            redirect("/admin/perfis");
        }

        return $role;
    }
}
