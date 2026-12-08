<?php

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Message;
use App\Core\Permission;
use App\Models\Department\Department;

class DepartmentController extends Controller
{
    public function __construct()
    {
        parent::__construct("App");
        Auth::requirePermission(Permission::VIEW_DEPARTMENTS);
    }

    public function index(): void
    {
        echo $this->view->render("admin/department/index", [
            "departments" => (new Department())->orderBy("name", "ASC")->get()
        ]);
        clear_old();
    }

    public function create(): void
    {
        Auth::requirePermission(Permission::CREATE_DEPARTMENT);

        echo $this->view->render("admin/department/form");
        clear_old();
    }

    public function store(?array $data): void
    {
        Auth::requirePermission(Permission::CREATE_DEPARTMENT);
        $this->validateCsrfToken($data, "/admin/departamentos/cadastrar");

        $department = new Department();
        $this->fillAndSave($department, $data, "/admin/departamentos/cadastrar");

        Message::success("Departamento cadastrado com sucesso!");
        redirect("/admin/departamentos/editar/" . $department->getId());
    }

    public function edit(?array $data): void
    {
        Auth::requirePermission(Permission::EDIT_DEPARTMENT);

        echo $this->view->render("admin/department/form", [
            "department" => $this->findOrFail($data)
        ]);
        clear_old();
    }

    public function update(?array $data): void
    {
        Auth::requirePermission(Permission::EDIT_DEPARTMENT);

        $department = $this->findOrFail($data);
        $backTo = "/admin/departamentos/editar/" . $department->getId();
        $this->validateCsrfToken($data, $backTo);

        $this->fillAndSave($department, $data, $backTo);

        Message::success("Departamento atualizado com sucesso!");
        redirect($backTo);
    }

    public function destroy(?array $data): void
    {
        Auth::requirePermission(Permission::DELETE_DEPARTMENT);

        $department = $this->findOrFail($data);
        $this->validateCsrfToken($data, "/admin/departamentos");

        if ($department->existsUsers()) {
            Message::warning("Não é possível excluir: existem usuários vinculados a este departamento.");
            redirect("/admin/departamentos");
        }

        $department->delete();

        Message::success("Departamento excluído com sucesso!");
        redirect("/admin/departamentos");
    }

    private function fillAndSave(Department $department, ?array $data, string $backTo): void
    {
        try {
            $department->fill([
                "name" => $data["name"] ?? "",
                "code" => $data["code"] ?? "",
                "description" => $data["description"] ?? null,
                "address" => $data["address"] ?? null,
            ]);

            $errors = array_merge(
                $department->validate($data),
                $department->validateBusinessRule($department->getId())
            );

            if ($errors) {
                flash_old($data);
                foreach ($errors as $error) {
                    Message::warning($error);
                }
                redirect($backTo);
            }

            $department->save();

        } catch (\InvalidArgumentException $invalidArgumentException) {
            flash_old($data);
            Message::error($invalidArgumentException->getMessage());
            redirect($backTo);
        }
    }

    private function findOrFail(?array $data): Department
    {
        $department = Department::find((int)($data["id"] ?? 0));

        if (!$department) {
            Message::error("Departamento não encontrado ou não existe.");
            redirect("/admin/departamentos");
        }

        return $department;
    }
}
