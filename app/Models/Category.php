<?php

namespace App\Models;

use App\Core\AbstractModel;

class Category extends AbstractModel
{
    protected string $table = "categories";
    protected string $primaryKey = "id";

    protected array $fillable = [
        "name",
        "description"
    ];
    protected array $required = [
        "name" => "O campo Nome é obrigatório",
    ];

    protected bool $timestamps = true;

    public function getId(): ?int
    {
        return $this->attributes["id"] ?? null;
    }

    public function setName(string $name): void
    {
        $name = trim(strip_tags($name));
        if (mb_strlen($name) < 5) {
            throw new \InvalidArgumentException("O campo Nome deve ter pelo menos 5 caracteres!");
        }
        if (mb_strlen($name) > 100) {
            throw new \InvalidArgumentException("O campo Nome deve ter até 100 caracteres!");
        }
        $this->attributes["name"] = $name;
    }

    public function getName(): ?string
    {
        return $this->attributes["name"] ?? null;
    }

    public function setDescription(?string $description): void
    {
        $description = trim(strip_tags((string)$description));

        // Descrição é opcional
        if ($description === "") {
            $this->attributes["description"] = null;
            return;
        }
        if (mb_strlen($description) < 15) {
            throw new \InvalidArgumentException("O campo Descrição deve ter pelo menos 15 caracteres!");
        }
        if (mb_strlen($description) > 255) {
            throw new \InvalidArgumentException("O campo Descrição deve ter até 255 caracteres!");
        }
        $this->attributes["description"] = $description;
    }

    public function getDescription(): ?string
    {
        return $this->attributes["description"] ?? null;
    }

    /**
     * Busca uma categoria (não excluída) pelo nome, ignorando opcionalmente um ID (útil na edição).
     */
    public function getCategoryByName(string $name, ?int $ignoredId = null): ?self
    {
        $query = (new static())->where("name", "=", trim(strip_tags($name)));
        if ($ignoredId) {
            $query->where("id", "!=", $ignoredId);
        }
        return $query->first();
    }

    public function hasTickets(): bool
    {
        $statement = $this->connection->prepare(
            "SELECT COUNT(*) FROM tickets WHERE category_id = :id AND deleted_at IS NULL"
        );
        $statement->execute(["id" => $this->getId()]);
        return (int)$statement->fetchColumn() > 0;
    }
}
