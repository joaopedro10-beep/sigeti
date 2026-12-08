<?php
/**
 * Cria (ou atualiza) o usuário Super Admin e garante que o perfil Administrador
 * tenha TODAS as permissões cadastradas — inclusive as criadas depois.
 *
 * O perfil Administrador é protegido: a tela não deixa alterar as permissões dele,
 * e só quem está em um perfil protegido pode atribuí-lo a outros usuários.
 * Por isso, rode este script de novo sempre que uma migração criar permissões.
 *
 * Uso (na raiz do projeto, com o PHP do XAMPP):
 *   php database/seeds/super_admin.php                      cria o usuário com senha gerada
 *   php database/seeds/super_admin.php email@dominio.com    usa outro e-mail
 *   php database/seeds/super_admin.php --nova-senha         gera uma nova senha para o usuário existente
 *
 * A senha gerada NÃO é exibida no terminal: fica em storage/super-admin.txt
 * (pasta fora do git e bloqueada para acesso web). Troque-a no primeiro acesso.
 */

if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__, 2);
chdir($root);
require $root . "/vendor/autoload.php";

use App\Core\Connection;
use App\Models\Role\Role;
use App\Models\Role\RolePermission;
use App\Models\User;

const SUPER_ADMIN_ROLE = "Administrador";
const SUPER_ADMIN_NAME = "Super Admin";
const DEFAULT_EMAIL = "superadmin@sigeti.local";
const CREDENTIALS_FILE = "storage/super-admin.txt";

$args = array_slice($argv, 1);
$resetPassword = in_array("--nova-senha", $args, true);
$emailArgs = array_values(array_filter($args, fn($a) => !str_starts_with($a, "--")));
$email = $emailArgs[0] ?? DEFAULT_EMAIL;

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "E-mail inválido: {$email}\n");
    exit(1);
}

/** Senha forte: letras maiúsculas e minúsculas, números e símbolos, sem caracteres ambíguos. */
function generatePassword(int $length = 16): string
{
    $sets = ["ABCDEFGHJKLMNPQRSTUVWXYZ", "abcdefghijkmnpqrstuvwxyz", "23456789", "@#%&*+-=?"];
    $chars = [];
    foreach ($sets as $set) {
        $chars[] = $set[random_int(0, strlen($set) - 1)];
    }
    $all = implode("", $sets);
    while (count($chars) < $length) {
        $chars[] = $all[random_int(0, strlen($all) - 1)];
    }
    for ($i = count($chars) - 1; $i > 0; $i--) {
        $j = random_int(0, $i);
        [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
    }
    return implode("", $chars);
}

$pdo = Connection::getInstance();

// 1) Perfil protegido Administrador
$statement = $pdo->prepare("SELECT id FROM roles WHERE name = :name AND is_protected = 1 AND deleted_at IS NULL LIMIT 1");
$statement->execute(["name" => SUPER_ADMIN_ROLE]);
$roleId = (int)$statement->fetchColumn();

if (!$roleId) {
    fwrite(STDERR, "Perfil protegido \"" . SUPER_ADMIN_ROLE . "\" não encontrado. Nada foi alterado.\n");
    exit(1);
}

$pdo->beginTransaction();

try {
    // 2) Todas as permissões no perfil (só adiciona as que faltam)
    $statement = $pdo->prepare(
        "INSERT INTO role_permissions (role_id, permission_id)
         SELECT :role_id, p.id FROM permissions p
         WHERE NOT EXISTS (
             SELECT 1 FROM role_permissions rp WHERE rp.role_id = :role_id2 AND rp.permission_id = p.id
         )"
    );
    $statement->execute(["role_id" => $roleId, "role_id2" => $roleId]);
    $addedPermissions = $statement->rowCount();

    // 3) Usuário Super Admin
    $user = User::findByEmail($email);
    $password = null;

    if (!$user) {
        $password = generatePassword();
        $user = new User();
        $user->fill([
            "name" => SUPER_ADMIN_NAME,
            "email" => $email,
            "password" => $password,
            "role_id" => $roleId,
            "status" => User::ACTIVE,
        ]);
        $action = "criado";
    } else {
        // Já existe: garante perfil e status; só troca a senha se pedido
        $user->fill(["role_id" => $roleId, "status" => User::ACTIVE]);
        if ($resetPassword) {
            $password = generatePassword();
            $user->fill(["password" => $password]);
        }
        $action = "atualizado";
    }

    $user->save();
    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "Falha: " . $exception->getMessage() . "\nNada foi alterado.\n");
    exit(1);
}

$total = (int)$pdo->query("SELECT COUNT(*) FROM permissions")->fetchColumn();
$statement = $pdo->prepare("SELECT COUNT(*) FROM role_permissions WHERE role_id = :role_id");
$statement->execute(["role_id" => $roleId]);
$granted = (int)$statement->fetchColumn();

echo "Perfil \"" . SUPER_ADMIN_ROLE . "\" (#{$roleId}): {$granted} de {$total} permissões"
    . ($addedPermissions ? " ({$addedPermissions} adicionadas agora)" : "") . "\n";
echo "Usuário {$action}: " . SUPER_ADMIN_NAME . " <{$email}> (#{$user->getId()})\n";

if ($password !== null) {
    $content = "SIGETI - Super Admin (gerado em " . date("d/m/Y H:i") . ")\n"
        . "Login: " . APP_URL . "/entrar\n"
        . "E-mail: {$email}\n"
        . "Senha: {$password}\n"
        . "Troque a senha em Minha conta > Segurança e apague este arquivo.\n";
    file_put_contents($root . "/" . CREDENTIALS_FILE, $content);
    echo "Senha gerada e gravada em " . CREDENTIALS_FILE . " (não exibida aqui).\n";
} else {
    echo "Senha mantida. Use --nova-senha para gerar outra.\n";
}
