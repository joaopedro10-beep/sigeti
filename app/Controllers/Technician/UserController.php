<?php

namespace App\Controllers\Technician;

use App\Core\Auth;
use App\Core\Connection;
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
        $list = $this->paginatedRecords(
            new User(),
            ["name", "email", "document"],
            "name ASC, created_at DESC",
            "/tecnico/usuarios"
        );

        echo $this->view->render("technician/user/index", [
            "users" => $list["items"],
            ...$list,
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

            if ($newUser->getStatus() !== User::REGISTERED && !Auth::hasPermission(Permission::TOGGLE_USER_STATUS)) {
                $errors[] = "Você não tem permissão para cadastrar usuários já ativos ou inativos.";
            }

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

            // Usuário e vínculos com escolas: tudo ou nada
            Connection::getInstance()->beginTransaction();

            $newUser->save();

            if ($newUser->isRequester()) {
                $this->synchronizeSchoolUser($newUser->getId(), $schoolLinks);
            }

            Connection::getInstance()->commit();

        } catch (\InvalidArgumentException $invalidArgumentException) {
            $this->rollBack();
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

        $this->guardEditableTarget($user);

        $userSchools = $user->schoolUserLinks();
        $schools = School::all();
        $roles = $this->assignableRoles();

        echo $this->view->render("technician/user/edit", [
            "user" => $user,
            "userSchools" => $userSchools,
            "schools" => $schools,
            "roles" => $roles,
            "requesterRoleIds" => $this->requesterRoleIds($roles),
            "isSelf" => $this->isSelf($user),
            "canToggleStatus" => Auth::hasPermission(Permission::TOGGLE_USER_STATUS)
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

        $this->guardEditableTarget($user);

        $isSelf = $this->isSelf($user);
        $currentRoleId = $user->getRoleId();
        $currentStatus = $user->getStatus();

        // O próprio usuário não altera o seu perfil nem o seu status por esta tela.
        if ($isSelf) {
            $data["role_id"] = $currentRoleId;
            $data["status"] = $currentStatus;
        }

        $roleId = (int)($data["role_id"] ?? 0);
        $status = $data["status"] ?? $currentStatus;
        $schoolLinks = $data["schools"] ?? [];

        $permissionErrors = [];

        if ($status !== $currentStatus && !Auth::hasPermission(Permission::TOGGLE_USER_STATUS)) {
            $permissionErrors[] = "Você não tem permissão para ativar ou inativar usuários.";
        }

        if (!empty($data["password"]) && !$isSelf && !Auth::hasPermission(Permission::RESET_USER_PASSWORD)) {
            $permissionErrors[] = "Você não tem permissão para redefinir a senha de outros usuários.";
        }

        if ($roleId !== $currentRoleId) {
            $permissionErrors = array_merge($permissionErrors, $this->validateAssignableRole($roleId));
        }

        if ($permissionErrors) {
            foreach ($permissionErrors as $error) {
                Message::error($error);
            }
            redirect("/tecnico/usuarios/editar/" . $user->getId());
        }

        try {

            $user->fill([
                "name" => $data["name"],
                "email" => $data["email"],
                "role_id" => $roleId,
                "status" => $status
            ]);


            if (!empty($data['document'])) {
                $user->setDocument($data['document']);
            }
            if (!empty($data['password'])) {
                $user->setPassword($data['password']);
            }
            $errors = array_merge(
                $user->validate($data),
                $user->validateBusinessRule($user->getId())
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

            // Usuário e vínculos com escolas: tudo ou nada (antes, uma falha podia deixar o usuário sem escolas)
            Connection::getInstance()->beginTransaction();

            $user->save();
            $this->removeSchoolUserLinks($user->getId());

            if ($user->isRequester()) {
                $this->synchronizeSchoolUser($user->getId(), $schoolLinks);
            }

            Connection::getInstance()->commit();

        } catch (\InvalidArgumentException $invalidArgumentException) {
            $this->rollBack();
            Message::error($invalidArgumentException->getMessage());
            redirect("/tecnico/usuarios/editar/" . $user->getId());
            return;
        }

        Message::success("Usuário atualizado com sucesso!");
        redirect("/tecnico/usuarios/editar/" . $user->getId());
    }

    public function destroy(?array $data): void
    {
        Auth::requirePermission(Permission::DELETE_USER);
        $this->validateCsrfToken($data, "/tecnico/usuarios");

        $user = User::find((int)($data["id"] ?? 0));
        if (!$user) {
            Message::error("Esse usuário não existe!");
            redirect("/tecnico/usuarios");
        }

        if ($this->isSelf($user)) {
            Message::warning("Você não pode excluir a sua própria conta.");
            redirect("/tecnico/usuarios");
        }

        $this->guardEditableTarget($user);

        if ($user->countOpenAssignedTickets() > 0) {
            Message::warning("Não é possível excluir: o usuário é responsável por chamados em aberto. Reatribua-os antes.");
            redirect("/tecnico/usuarios");
        }

        // Exclusão lógica: preserva o histórico de chamados e comentários do usuário.
        $user->delete();

        Message::success("Usuário excluído com sucesso!");
        redirect("/tecnico/usuarios");
    }

    private function rollBack(): void
    {
        $connection = Connection::getInstance();
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }
    }

    private function isSelf(User $user): bool
    {
        return $user->getId() === (int)Auth::user()->id;
    }

    /**
     * Usuários de perfil protegido (ex.: Administrador) só podem ser editados
     * por quem também está em um perfil protegido.
     */
    private function guardEditableTarget(User $user): void
    {
        $actorRole = Auth::roleId() ? Role::find(Auth::roleId()) : null;

        if ($user->role()?->isProtected() && !$actorRole?->isProtected()) {
            Message::error("Você não tem permissão para editar este usuário.");
            redirect("/tecnico/usuarios");
        }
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
