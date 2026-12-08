<?php

namespace App\Models\Department;

use App\Core\AbstractModel;

class Department extends AbstractModel
{
    protected string $table = 'departments';

    protected string $primaryKey = "id";

    protected array $fillable = [
        'name',
        'code',
        'description',
        'address'
    ];

    protected array $required = [
        'name' => 'O Nome do Departamento é obrigatório',
        'code' => 'O Código do Departamento é obrigatório',
    ];

    protected bool $timestamps = true;
    protected bool $softDelete = true;

    public function getId(): ?int
    {
        return $this->attributes['id'] ?? null;
    }

    public function setName(string $name): void
    {
        $name = trim(strip_tags($name));
        if (mb_strlen($name) < 3) {
            throw new \InvalidArgumentException("O Nome do Departamento deve ter ao menos 3 caracteres");
        }
        if (mb_strlen($name) > 150) {
            throw new \InvalidArgumentException("O Nome do Departamento deve ter até 150 caracteres");
        }

        $this->attributes["name"] = $name;
    }

    public function getName(): string
    {
        return $this->attributes["name"] ?? "";
    }

    public function setCode(string $code): void
    {
        $code = mb_strtoupper(trim(strip_tags($code)));
        if (mb_strlen($code) < 2) {
            throw new \InvalidArgumentException("O Código do Departamento deve ter ao menos 2 caracteres");
        }
        if (mb_strlen($code) > 20) {
            throw new \InvalidArgumentException("O Código do Departamento deve ter até 20 caracteres");
        }
        $this->attributes["code"] = $code;
    }

    public function getCode(): string
    {
        return $this->attributes["code"] ?? "";
    }

    public function setDescription(?string $description): void
    {
        $description = trim(strip_tags((string)$description));

        // Opcional
        if ($description === "") {
            $this->attributes["description"] = null;
            return;
        }
        if (mb_strlen($description) < 10) {
            throw new \InvalidArgumentException("A Descrição do Departamento deve ter ao menos 10 caracteres");
        }
        if (mb_strlen($description) > 255) {
            throw new \InvalidArgumentException("A Descrição do Departamento deve ter até 255 caracteres");
        }
        $this->attributes["description"] = $description;
    }

    public function getDescription(): ?string
    {
        return $this->attributes["description"] ?? null;
    }

    public function setAddress(?string $address): void
    {
        $address = trim(strip_tags((string)$address));

        // Opcional
        if ($address === "") {
            $this->attributes["address"] = null;
            return;
        }
        if (mb_strlen($address) < 10) {
            throw new \InvalidArgumentException("O Endereço do Departamento deve ter ao menos 10 caracteres");
        }
        if (mb_strlen($address) > 200) {
            throw new \InvalidArgumentException("O Endereço do Departamento deve ter até 200 caracteres");
        }
        $this->attributes["address"] = $address;
    }

    public function getAddress(): ?string
    {
        return $this->attributes["address"] ?? null;
    }

    /** O código é UNIQUE no banco, então conta também departamentos excluídos. */
    public function existsDepartmentByCode(string $code, ?int $ignoreId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM {$this->table} WHERE code = :code";
        $params = ["code" => $code];

        if ($ignoreId) {
            $sql .= " AND id != :ignore_id";
            $params["ignore_id"] = $ignoreId;
        }

        $statement = $this->connection->prepare($sql);
        $statement->execute($params);

        return (int)$statement->fetchColumn() > 0;
    }

    public function existsDepartmentByName(string $name, ?int $ignoreId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM {$this->table} WHERE name = :name AND deleted_at IS NULL";
        $params = ["name" => $name];

        if ($ignoreId) {
            $sql .= " AND id != :ignore_id";
            $params["ignore_id"] = $ignoreId;
        }

        $statement = $this->connection->prepare($sql);
        $statement->execute($params);

        return (int)$statement->fetchColumn() > 0;
    }

    public function existsUsers(): bool
    {
        return (new UserDepartment())
                ->where("department_id", "=", $this->getId())
                ->count() > 0;
    }

    public function validateBusinessRule(?int $ignoreId = null): array
    {
        $errors = [];

        if ($this->existsDepartmentByName($this->getName(), $ignoreId)) {
            $errors[] = "Já existe um departamento com esse nome.";
        }

        if ($this->existsDepartmentByCode($this->getCode(), $ignoreId)) {
            $errors[] = "Já existe um departamento com esse código (inclusive entre os excluídos).";
        }

        return $errors;
    }

    public static function totalDepartments(): int
    {
        $instance = new static();
        $statement = $instance->connection->prepare("SELECT COUNT(*) FROM departments WHERE deleted_at IS NULL");
        $statement->execute();

        return (int)$statement->fetchColumn();
    }
}
