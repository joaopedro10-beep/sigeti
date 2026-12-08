<?php

namespace App\Controllers\Technician;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Message;
use App\Core\Permission;
use App\Models\Role\Role;
use App\Models\School;
use App\Models\SchoolUser;
use App\Models\User;

class UserController extends Controller
{

    public function __construct()
    {
        parent::__construct("App");

        Auth::requirePermission(Permission::VIEW_USERS);
    }

    public function index(): void
    {
        $users = (new User())
            ->orderBy("name")
            ->orderBy("created_at", "DESC")
            ->get();

        echo $this->view->render("technician/user/index", [
            "users" => $users
        ]);

        clear_old();
    }

    public function create(): void
    {
        Auth::requirePermission(Permission::CREATE_USER);
        $schools = School::all();
        $roles = $this->assignableRoles();

        echo $this->view->render("technician/user/create", [
            "schools" => $schools,
            "roles" => $roles,
            "requesterRoleIds" => $this->requesterRoleIds($roles)
        ]);

        clear_old();
    }

    public function store(?array $data): void
    {
        Auth::requirePermission(Permission::CREATE_USER);
        $this->validateCsrfToken($data, "/tecnico/usuarios/cadastrar");

        $newUser = new User();
        $roleId = (int)($data["role_id"] ?? 0);
        $schoolLinks = $data["schools"] ?? [];

        try {

            $newUser->fill([
                "name" => $data["name"],
                "email" => $data["email"],
                "password" => $data["password"],
                "document" => $data["document"] ?? null,
                "role_id" => $roleId,
                "status" => $data["status"]
            ]);

            $errors = array_merge(
                $newUser->validate($data),
                $newUser->validateBusinessRule(),
                $this->validateAssignableRole($roleId)
            );

            if ($newUser->isRequester()) {
                $errors = array_merge($errors, SchoolUser::validateSchoolUserLinks($schoolLinks));
            }

            if ($errors) {

                flash_old($data);

                foreach ($errors as $error) {
                    Message::warning($error);
                }

                redirect("/tecnico/usuarios/cadastrar");
            }

            $newUser->save();

            if ($newUser->isRequester()) {
                $this->synchronizeSchoolUser($newUser->getId(), $schoolLinks);
            }

        } catch (\InvalidArgumentException $invalidArgumentException) {
            flash_old($data);
            Message::error($invalidArgumentException->getMessage());
            redirect("/tecnico/usuarios/cadastrar");
            return;
        }

        Message::success("Usuário cadastrado com sucesso!");
        redirect("/tecnico/usuarios/editar/" . $newUser->getId());

    }

    public function edit(?array $data): void
    {
        Auth::requirePermission(Permission::EDIT_USER);
        $userId = (int)$data['id'];

        $user = User::find($userId);

        if (!$user) {
            Message::warning("Usuário não encontrado ou não existe.");
            redirect("/tecnico/usuarios");
            return;
        }

        $userSchools = $user->schoolUserLinks();
        $schools = School::all();
        $roles = $this->assignableRoles();

        echo $this->view->render("technician/user/edit", [
            "user" => $user,
            "userSchools" => $userSchools,
            "schools" => $schools,
            "roles" => $roles,
            "requesterRoleIds" => $this->requesterRoleIds($roles)
        ]);

        clear_old();
    }

    public function update(?array $data): void
    {
        Auth::requirePermission(Permission::EDIT_USER);
        $userId = (int)$data['id'];
        $this->validateCsrfToken($data, "/tecnico/usuarios/editar/" . $userId);

        $user = User::find($userId);

        if (!$user) {
            Message::warning("Usuário não encontrado ou não existe.");
            redirect("/tecnico/usuarios");
            return;
        }

        $roleId = (int)($data["role_id"] ?? 0);
        $schoolLinks = $data["schools"] ?? [];

        try {

            $user->fill([
                "name" => $data["name"],
                "email" => $data["email"],
                "role_id" => $roleId,
                "status" => $data["status"]
            ]);


            if (!empty($data['document'])) {
                $user->setDocument($data['document']);
            }
            if (!empty($data['password'])) {
                $user->setPassword($data['password']);
            }
            $errors = array_merge(
                $user->validate($data),
                $user->validateBusinessRule($user->getId()),
                $this->validateAssignableRole($roleId)
            );

            if ($user->isRequester()) {
                $errors = array_merge($errors, SchoolUser::validateSchoolUserLinks($schoolLinks));
            }

            if ($errors) {

                flash_old($data);

                foreach ($errors as $error) {
                    Message::warning($error);
                }

                redirect("/tecnico/usuarios/editar/" . $user->getId());
            }

            $user->save();
            $this->removeSchoolUserLinks($user->getId());

            if ($user->isRequester()) {
                $this->synchronizeSchoolUser($user->getId(), $schoolLinks);
            }

        } catch (\InvalidArgumentException $invalidArgumentException) {
            Message::error($invalidArgumentException->getMessage());
            redirect("/tecnico/usuarios/editar/" . $user->getId());
            return;
        }

        Message::success("Usuário atualizado com sucesso!");
        redirect("/tecnico/usuarios/editar/" . $user->getId());
    }

    /**
     * Perfis que o usuário logado pode atribuir (perfis protegidos só para perfis protegidos).
     */
    private function assignableRoles(): array
    {
        $actorRole = Auth::roleId() ? Role::find(Auth::roleId()) : null;
        return Role::assignableBy($actorRole);
    }

    private function validateAssignableRole(int $roleId): array
    {
        foreach ($this->assignableRoles() as $role) {
            if ($role->getId() === $roleId) {
                return [];
            }
        }

        return ["Você não pode atribuir o perfil selecionado."];
    }

    private function requesterRoleIds(array $roles): array
    {
        $ids = [];

        foreach ($roles as $role) {
            if ($role->isRequester()) {
                $ids[] = $role->getId();
            }
        }

        return $ids;
    }

    private function synchronizeSchoolUser(int $userId, array $links): void
    {
        $validSchools = SchoolUser::validateSchools($links);

        foreach ($validSchools as $school) {

            $schoolId = $school['school_id'];
            $shift = $school['shift'];

            try {

                $newSchoolUser = new SchoolUser();
                $newSchoolUser->fill([
                    "school_id" => $schoolId,
                    "user_id" => $userId,
                    "shift" => $shift
                ]);

                $newSchoolUser->save();

            } catch (\InvalidArgumentException $invalidArgumentException) {
                throw new \InvalidArgumentException($invalidArgumentException->getMessage());
            }
        }
    }

    private function removeSchoolUserLinks(int $userId): void
    {
        $links = SchoolUser::linksByUser($userId);
        if (!empty($links)) {
            foreach ($links as $link) {
                $link->delete();
            }
        }
    }
}
