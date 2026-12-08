<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Email;
use App\Core\Log;
use App\Core\LoginThrottle;
use App\Core\Message;
use App\Core\RateLimiter;
use App\Core\Session;
use App\Models\Role\Role;
use App\Models\User;

class AuthController extends Controller
{
    /** Pedidos de "esqueci minha senha": por e-mail (e-mails enviados) e por IP (pedidos), por janela */
    private const RESET_LIMIT_PER_EMAIL = 3;
    private const RESET_LIMIT_PER_IP = 10;
    private const RESET_WINDOW_SECONDS = 3600; // 1 hora

    public function __construct()
    {
        parent::__construct("App");
    }

    public function index(): void
    {
        if (Auth::check()) {
            $home = Auth::home();

            if ($home) {
                redirect($home);
            }

            // Sessão de um perfil sem acesso a nenhuma área: encerra para evitar loop.
            Auth::logout();
        }

        echo $this->view->render("auth/auth-login", [
            "title" => "Entrar | " . APP_NAME
        ]);
    }

    public function authenticate(?array $data): void
    {
        $this->validateCsrfToken($data, "/entrar");

        if (empty($data['email']) || empty($data['password'])) {
            Message::warning("Os campos EMAIL e SENHA são obrigatorios.");
            redirect("/entrar");
            return;
        }

        $email = (string)$data['email'];

        if ($seconds = LoginThrottle::secondsLocked($email)) {
            Message::error("Muitas tentativas de login. Tente novamente em " . (int)ceil($seconds / 60) . " minuto(s).");
            redirect("/entrar");
            return;
        }

        $user = User::findByEmail($email);

        if (!$user || !$user->passwordVerify((string)$data['password'])) {
            LoginThrottle::registerFailure($email);
            Message::warning("Credenciais inválidas.");
            redirect("/entrar");
            return;
        }

        LoginThrottle::clear($email);

        if ($user->getStatus() === User::INACTIVE) {
            Message::error("Usuário está INATIVO. Contate o administrador.");
            redirect("/entrar");
            return;
        }

        if($user->getStatus() === User::REGISTERED){
            Message::error("Usuário apenas REGISTRADO. Contate o administrador.");
            redirect("/entrar");
            return;
        }

        if (!$user->role()) {
            Message::error("Usuário sem perfil de acesso definido. Contate o administrador.");
            redirect("/entrar");
            return;
        }

        $session = new Session();

        $session->set("auth", [
            "id" => $user->getId(),
            "name" => $user->getName(),
            "email" => $user->getEmail(),
            "role_id" => $user->getRoleId()
        ]);
        Auth::touch();

        $home = Auth::home();

        if (!$home) {
            Auth::logout();
            Message::error("Seu perfil não tem acesso a nenhuma área do sistema. Contate o administrador.");
            redirect("/entrar");
            return;
        }

        // Novo ID de sessão e novo token CSRF ao trocar de nível de privilégio
        $session->regenerate();
        $session->unset("_csrf");

        $user->setLastLoginAt();
        $user->save();

        Message::success("Bem-vindo(a), " . $user->getName() . "!");
        redirect($home);
    }

    public function logout(?array $data): void
    {
        if (!$data || !csrf_verify($data['_csrf'] ?? null)) {
            Message::error("Token de segurança inválido");
            redirect(Auth::home() ?? "/entrar");
            return;

        }

        Auth::logout();
        Message::dark("Sua sessão foi encerrada, mas volte logo!");
        redirect("/entrar");

    }

    public function create(): void
    {
        echo $this->view->render("auth/auth-register", [
            "title" => "Cadastrar | " . APP_NAME
        ]);
    }

    public function store(?array $data): void
    {
        $this->validateCsrfToken($data, "/cadastrar");

        $required = [
            "name" => "O campo NOME é obrigatorio.",
            "email" => "O campo EMAIL é obrigatorio.",
            "password" => "O campo SENHA é obrigatorio.",
            "password_confirm" => "O campo CONFIRMAR SENHA é obrigatorio.",
        ];

        $errors = [];
        foreach ($required as $value => $message) {
            if (empty($data[$value])) {
                $errors[] = $message;
            }
        }

        if ($errors) {
            foreach ($errors as $error) {
                Message::warning($error);
            }
            redirect("/cadastrar");
            return;
        }

        if (User::findByEmail($data['email'])) {
            Message::warning("O e-mail informado já está cadastrado.");
            redirect("/cadastrar");
            return;
        }

        if ($data['password'] !== $data['password_confirm']) {
            Message::warning("As senhas não correspondem.");
            redirect("/cadastrar");
            return;
        }

        if (!Role::find(DEFAULT_ROLE_ID)) {
            Message::error("Cadastro indisponível no momento. Contate o administrador.");
            redirect("/cadastrar");
            return;
        }

        try {

            // Apenas campos explícitos: impede que o formulário defina perfil, status etc.
            $newUser = new User();
            $newUser->fill([
                "name" => $data["name"],
                "email" => $data["email"],
                "password" => $data["password"],
                "role_id" => DEFAULT_ROLE_ID,
                "status" => User::REGISTERED,
            ]);
            $newUser->save();

        } catch (\InvalidArgumentException $invalidArgumentException) {
            Message::error($invalidArgumentException->getMessage());
            redirect("/cadastrar");
            return;
        }

        Message::success("Usuário cadastrado com sucesso. Faça Login!");
        redirect("/cadastrar/sucesso");
    }

    public function storeSuccess(): void
    {
        echo $this->view->render("auth/auth-register-success", [
            "title" => "Conta criada | " . APP_NAME
        ]);
    }

    public function forgotPassword(): void
    {
        echo $this->view->render("auth/auth-forgot-password", [
            "title" => "Redefinir a Senha | " . APP_NAME
        ]);
    }

    public function sendResetLink(?array $data): void
    {
        $this->validateCsrfToken($data, "/redefinir-senha");

        if (empty($data['email'])) {
            Message::warning("O campo EMAIL é obrigatório.");
            redirect("/redefinir-senha");
            return;
        }

        $email = mb_strtolower(trim((string)$data['email']));
        $ipKey = "reset-ip|" . ($_SERVER["REMOTE_ADDR"] ?? "cli");
        $emailKey = "reset-email|" . $email;

        // Limite por IP: a mensagem não revela nada sobre o e-mail, então pode ser explícita
        if (RateLimiter::tooManyAttempts($ipKey, self::RESET_LIMIT_PER_IP, self::RESET_WINDOW_SECONDS)) {
            $minutes = (int)ceil(RateLimiter::availableIn($ipKey, self::RESET_WINDOW_SECONDS) / 60);
            Message::error("Muitas solicitações de redefinição. Tente novamente em {$minutes} minuto(s).");
            redirect("/redefinir-senha");
            return;
        }
        RateLimiter::hit($ipKey, self::RESET_WINDOW_SECONDS);

        // Limite por e-mail: ao ser atingido, nada é enviado, mas a resposta é a mesma
        // (evita "bombardear" a caixa de alguém sem revelar se o endereço existe).
        $emailLimited = RateLimiter::tooManyAttempts($emailKey, self::RESET_LIMIT_PER_EMAIL, self::RESET_WINDOW_SECONDS);
        if ($emailLimited) {
            Log::warning("Limite de e-mails de redefinição atingido para um endereço (hash " . substr(hash("sha256", $email), 0, 12) . ")");
        } else {
            RateLimiter::hit($emailKey, self::RESET_WINDOW_SECONDS);
        }

        $user = $emailLimited ? null : User::findByEmail($email);

        // A resposta é sempre a mesma, exista ou não o e-mail, para não revelar
        // quais endereços estão cadastrados no sistema.
        if ($user) {
            $this->sendResetEmail($user);
        }

        redirect("/redefinir-senha/sucesso");
    }

    private function sendResetEmail(User $user): void
    {
        try {
            $token = $user->setResetToken();
            $user->save();

            $template = file_get_contents(__DIR__ . "/../Views/Email/forgot-password.php");
            $body = str_replace(
                ["{{NOME_USUARIO}}", "{{LINK_RESET}}", "{{EXPIRACAO_HORAS}}", "{{ANO}}"],
                [
                    htmlspecialchars($user->getName(), ENT_QUOTES, "UTF-8"),
                    htmlspecialchars(url("/resetar-senha/{$token}"), ENT_QUOTES, "UTF-8"),
                    (string)User::RESET_TOKEN_TTL_HOURS,
                    date("Y")
                ],
                $template
            );

            (new Email())
                ->bootstrap("Redefinir a Senha | " . APP_NAME, $body, $user->getEmail(), $user->getName())
                ->send();

        } catch (\Throwable $exception) {
            // Falha registrada no log do servidor; o usuário vê a mesma resposta genérica.
            error_log("[SIGETI] Falha ao enviar e-mail de redefinição para o usuário #{$user->getId()}: "
                . $exception->getMessage());
        }
    }

    public function sendResetLinkSuccess(): void
    {
        echo $this->view->render("auth/auth-forgot-password-success", [
            "title" => "Redefinir a Senha | " . APP_NAME
        ]);
    }

    public function resetPassword(?array $data): void
    {
        $token = $data['token'] ?? null;

        if (!User::findByValidResetToken($token)) {
            Message::error("Link inválido ou expirado. Solicite novamente.");
            redirect("/redefinir-senha");
            return;
        }

        echo $this->view->render("auth/auth-reset-password", [
            "title" => "Resetar a Senha | " . APP_NAME,
            "token" => $token
        ]);
    }

    public function updatePassword(?array $data): void
    {
        $token = $data['token'] ?? null;

        // Só monta a URL de volta com tokens no formato esperado.
        $backTo = User::isValidResetTokenFormat($token) ? "/resetar-senha/{$token}" : "/redefinir-senha";

        $this->validateCsrfToken($data, $backTo);

        $user = User::findByValidResetToken($token);

        if (!$user) {
            Message::error("Link inválido ou expirado. Solicite novamente.");
            redirect("/redefinir-senha");
            return;
        }

        if (empty($data['password']) || empty($data['password_confirm'])) {
            Message::warning("Os campos SENHA e CONFIRMAR SENHA são obrigatórios.");
            redirect($backTo);
            return;
        }

        if ($data['password'] !== $data['password_confirm']) {
            Message::warning("As senhas não conferem.");
            redirect($backTo);
            return;
        }

        try {

            $user->setPassword($data['password']);
            $user->clearResetToken();
            $user->save();

        } catch (\InvalidArgumentException $invalidArgumentException) {
            Message::error($invalidArgumentException->getMessage());
            redirect($backTo);
            return;
        }

        Message::success("Senha alterada com sucesso. Faça Login.");
        redirect("/entrar");
    }
}