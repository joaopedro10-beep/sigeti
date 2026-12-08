<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Message;
use App\Core\Permission;
use App\Models\User;

/**
 * Conta do usuário logado: dados pessoais e troca de senha (qualquer perfil).
 */
class AccountController extends Controller
{
    public function __construct()
    {
        parent::__construct("App");
        Auth::requireLogin();
    }

    public function profile(): void
    {
        Auth::requirePermission(Permission::EDIT_OWN_PROFILE);

        echo $this->view->render("account/profile", [
            "user" => $this->currentUser(),
        ]);
        clear_old();
    }

    public function updateProfile(?array $data): void
    {
        Auth::requirePermission(Permission::EDIT_OWN_PROFILE);
        $this->validateCsrfToken($data, "/conta/perfil");

        $user = $this->currentUser();
        $newEmail = trim((string)($data["email"] ?? ""));

        // Trocar o e-mail (login) exige confirmar a senha atual
        if (mb_strtolower($newEmail) !== mb_strtolower((string)$user->getEmail())
            && !$user->passwordVerify((string)($data["current_password"] ?? ""))) {
            flash_old($this->withoutPasswords($data));
            Message::warning("Informe a sua senha atual para alterar o e-mail.");
            redirect("/conta/perfil");
        }

        try {
            $user->setName((string)($data["name"] ?? ""));
            $user->setEmail($newEmail);

            if ($user->existsUserByEmail((string)$user->getEmail(), $user->getId())) {
                flash_old($this->withoutPasswords($data));
                Message::warning("Já existe um usuário com esse e-mail.");
                redirect("/conta/perfil");
            }

            $user->save();

        } catch (\InvalidArgumentException $invalidArgumentException) {
            flash_old($this->withoutPasswords($data));
            Message::error($invalidArgumentException->getMessage());
            redirect("/conta/perfil");
        }

        // Mantém a sessão em dia com os novos dados
        $auth = Auth::user();
        $auth->name = $user->getName();
        $auth->email = $user->getEmail();

        Message::success("Perfil atualizado com sucesso!");
        redirect("/conta/perfil");
    }

    public function security(): void
    {
        Auth::requirePermission(Permission::CHANGE_OWN_PASSWORD);

        echo $this->view->render("account/security", [
            "user" => $this->currentUser(),
            "passwordMin" => User::PASSWORD_MIN,
            "passwordMax" => User::PASSWORD_MAX,
        ]);
    }

    public function updatePassword(?array $data): void
    {
        Auth::requirePermission(Permission::CHANGE_OWN_PASSWORD);
        $this->validateCsrfToken($data, "/conta/seguranca");

        $user = $this->currentUser();
        $current = (string)($data["current_password"] ?? "");
        $new = (string)($data["password"] ?? "");
        $confirm = (string)($data["password_confirm"] ?? "");

        if (!$user->passwordVerify($current)) {
            Message::warning("A senha atual está incorreta.");
            redirect("/conta/seguranca");
        }

        if ($new !== $confirm) {
            Message::warning("A nova senha e a confirmação não conferem.");
            redirect("/conta/seguranca");
        }

        if ($user->passwordVerify($new)) {
            Message::warning("A nova senha deve ser diferente da atual.");
            redirect("/conta/seguranca");
        }

        try {
            $user->setPassword($new);
            // Uma troca de senha invalida links de redefinição pendentes
            $user->clearResetToken();
            $user->save();

        } catch (\InvalidArgumentException $invalidArgumentException) {
            Message::error($invalidArgumentException->getMessage());
            redirect("/conta/seguranca");
        }

        // Nova sessão após trocar a senha (evita fixação de sessão)
        session_regenerate_id(true);

        Message::success("Senha alterada com sucesso!");
        redirect("/conta/seguranca");
    }

    private function currentUser(): User
    {
        $user = User::find((int)Auth::user()->id);

        if (!$user) {
            Auth::logout();
            redirect("/entrar");
        }

        return $user;
    }

    private function withoutPasswords(?array $data): array
    {
        unset($data["current_password"], $data["password"], $data["password_confirm"], $data["_csrf"]);
        return $data ?? [];
    }
}
