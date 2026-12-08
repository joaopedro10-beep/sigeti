<?php

namespace App\Models\Role;

use App\Core\AbstractModel;
use App\Core\Permission as PermissionName;

class Role extends AbstractModel
{
    protected string $table = "roles";
    protected string $primaryKey = "id";
    // is_protected não é preenchível pelo formulário: só via setIsProtected() / banco.
    protected array $fillable = [
        "name",
        "description",
    ];

    protected array $required = [
        "name" => "O campo Nome é obrigatório",
    ];

    protected bool $timestamps = true;

    protected bool $softDelete = true;

    public function getId(): ?int
    {
        return $this->attributes["id"];
    }

    public function setName(string $name): void
    {
        $name = trim(strip_tags($name));
        if (mb_strlen($name) < 5) {
            throw new \InvalidArgumentException("O campo Nome do perfil deve ter pelo menos 5 caracteres");
        }
        if (mb_strlen($name) > 50){
            throw new \InvalidArgumentException("O campo Nome do perfil deve ter até 50 caracteres");
        }

        $this->attributes["name"] = $name;
    }

    public function getName(): string
    {
        return $this->attributes["name"];
    }

    public function setDescription(?string $description): void
    {
        $description = trim(strip_tags((string)$description));

        // Descrição é opcional
        if ($description === "") {
            $this->attributes["description"] = null;
            return;
        }

        if (mb_strlen($description) < 20 ) {
            throw new \InvalidArgumentException("O campo Descrição deve ter pelo menos 20 caracteres");
        }
        if (mb_strlen($description) > 255){
            throw new \InvalidArgumentException("O campo Descrição deve ter até 255 caracteres");
        }

        $this->attributes["description"] = $description;
    }

    public function getDescription(): ?string
    {
        return $this->attributes["description"] ?? null;
    }

    public function setIsProtected(bool $is_protected): void
    {
        $this->attributes["is_protected"] = $is_protected ? 1 : 0;

    }

    public function isProtected(): bool
    {
        return (bool) ($this->attributes["is_protected"] ?? false);
    }

    public function hasPermission(string $permission): bool
    {
        return RolePermission::userHasPermission($this->getId(), $permission);
    }

    /**
     * Perfil solicitante: abre e acompanha apenas os próprios chamados
     * e, por isso, precisa estar vinculado a pelo menos uma escola.
     */
    public function isRequester(): bool
    {
        return $this->hasPermission(PermissionName::VIEW_MY_TICKETS)
            && !$this->hasPermission(PermissionName::VIEW_ALL_TICKETS);
    }

    /**
     * Perfil que pode assumir / receber chamados atribuídos.
     */
    public function canHandleTickets(): bool
    {
        return $this->hasPermission(PermissionName::TAKE_TICKET);
    }

    /**
     * Perfis disponíveis para atribuição a usuários.
     * Perfis protegidos só aparecem para quem também está em um perfil protegido.
     */
    public static function assignableBy(?Role $actorRole): array
    {
        $roles = (new static())->orderBy("name")->get();

        if ($actorRole && $actorRole->isProtected()) {
            return $roles;
        }

        return array_values(array_filter($roles, fn(Role $role) => !$role->isProtected()));
    }

    public function existsRoleByName(string $name, ?int $ignoredId = null): bool
    {



        // Conta também perfis excluídos: a coluna name é UNIQUE no banco.
        $sql = "SELECT COUNT(*) AS total
                FROM {$this->table}
                WHERE name = :name";

        $params = ['name' => $name];

        if ($ignoredId) {
            $sql .= " AND id != :ignored_id";
            $params['ignored_id'] = $ignoredId;
        }
        $statement = $this->connection->prepare($sql);
        $statement->execute($params);

        $result = $statement->fetch(\PDO::FETCH_ASSOC);


        return (int)($result['total'] ?? 0) > 0;
    }

    public function existsUsers(): bool
    {
        $sql = "SELECT COUNT(*) as total FROM users WHERE role_id = :role_id AND deleted_at IS NULL";

        $statement = $this->connection->prepare($sql);
        $statement->bindValue(":role_id", $this->getId(), \PDO::PARAM_INT);
        $statement->execute();

        return (int) $statement->fetch(\PDO::FETCH_ASSOC)["total"] > 0;
    }

    public function withPermissions(): array
    {
        $sql = "SELECT p.id, p.name, p.label, p.group_name
                FROM permissions p
                INNER JOIN role_permissions rp ON rp.permission_id = p.id
                WHERE rp.role_id = :role_id
                ORDER BY p.group_name, p.label";

        $statement = $this->connection->prepare($sql);
        $statement->bindValue(":role_id", $this->getId(), \PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function validateBusinessRule(?int $ignoreId = null): array
    {
        $errors = [];

        if ($this->existsRoleByName($this->getName(), $ignoreId)) {
            $errors[] = "Já existe um perfil com esse nome.";
        }

        return $errors;
    }

    public static function totalRoles():?int
    {
        $instance = new static();
        $sql = "select count(*) from roles where deleted_at IS NULL";

        $statement = $instance->connection->prepare($sql);
        $statement->execute();

        $totalRoles = $statement->fetchColumn();

        return $totalRoles;
    }
}