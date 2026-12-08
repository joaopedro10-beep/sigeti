<?php

namespace App\Core;

use \DateTimeImmutable;
use \DateTimeZone;
use PDO;

abstract class AbstractModel
{
    protected PDO $connection;

    protected string $table = "";
    protected string $primaryKey = 'id';
    protected array $fillable = [];

    protected array $required = [];

    protected bool $timestamps = true;

    protected bool $softDelete = true;

    protected array $attributes = [];

    protected array $wheres = [];

    protected array $params = [];

    protected ?int $limitValue = null;

    protected ?int $offsetValue = null;

    protected ?string $orderByColumn = null;

    protected string $orderDirection = 'ASC';

    protected bool $exists = false;

    public function __construct()
    {
        $this->connection = Connection::getInstance();
    }

    public function fill(array $data): self
    {
        foreach ($this->fillable as $field) {

            if (!array_key_exists($field, $data)) {
                continue;
            }

            $value = $data[$field];

            $setter = 'set' . str_replace(' ', '', ucwords(str_replace('_', ' ', $field)));

            if (method_exists($this, $setter)) {
                $this->$setter($value);
                continue;
            }

            $this->attributes[$field] = $value;
        }

        return $this;
    }

    public function setFillable(array $fillable): self
    {
        $this->fillable = $fillable;
        return $this;
    }

    public function validate(?array $data): array
    {
        $errors = [];

        foreach ($this->required as $field => $message) {

            if ($field === "password" && !empty($data["id"]) && empty($data["password"])) {
                continue;
            }

            if (!isset($data[$field]) || trim((string)$data[$field]) === '') {
                $errors[] = $message;
            }
        }

        return $errors;
    }

    public function save(): bool
    {
        unset(self::$findCache[static::class]);
        return $this->exists ? $this->performUpdate() : $this->performInsert();
    }

    /** @var array<class-string, array<int, ?static>> */
    private static array $findCache = [];

    /**
     * Como find(), mas memoriza o resultado durante a requisição.
     * Para relações exibidas em listagens (evita N+1); não use para editar o registro.
     * O cache do model é descartado a cada save()/delete().
     */
    public static function findCached(int $id): ?static
    {
        if (!array_key_exists($id, self::$findCache[static::class] ?? [])) {
            self::$findCache[static::class][$id] = static::find($id);
        }

        return self::$findCache[static::class][$id];
    }

    public function performInsert(): bool
    {
        try{

            if ($this->timestamps) {
                $now = $this->now();

                $this->attributes['created_at'] = $now;
                $this->attributes['updated_at'] = $now;
            }

            $columns = array_keys($this->attributes);

            $placeholders = [];
            foreach ($columns as $column) {
                $placeholders[] = ':' . $column;
            }

            $sql = sprintf(
                "INSERT INTO %s (%s) VALUES (%s)",
                $this->table,
                implode(', ', $columns),
                implode(', ', $placeholders)
            );

            $statement = $this->connection->prepare($sql);

            $success = $statement->execute($this->attributes);

            if ($success) {
                $lastId = $this->connection->lastInsertId();

                if ($lastId && !isset($this->attributes[$this->primaryKey])) {
                    $this->attributes[$this->primaryKey] = (int)$lastId;
                }

                $this->exists = true;
            }

            return $success;

        }catch (\PDOException $PDOException){

            throw DatabaseException::from("Erro ao inserir registro na tabela {$this->table}", $PDOException);

        }
    }

    public function performUpdate(): bool
    {
        try {

            if ($this->timestamps) {
                $this->attributes['updated_at'] = $this->now();
            }

            $fields = [];

            foreach ($this->attributes as $column => $value) {
                if ($column !== $this->primaryKey) {
                    $fields[] = "{$column} = :{$column}";
                }
            }

            $sql = sprintf(
                "UPDATE %s SET %s WHERE %s = :%s",
                $this->table,
                implode(', ', $fields),
                $this->primaryKey,
                $this->primaryKey
            );

            $statement = $this->connection->prepare($sql);

            return $statement->execute($this->attributes);

        }catch (\PDOException $PDOException){

            throw DatabaseException::from("Erro ao atualizar registro na tabela {$this->table}", $PDOException);

        }
    }

    public function delete(): bool
    {
        unset(self::$findCache[static::class]);

        try {

            if (!$this->exists) {
                return false;
            }

            if ($this->softDelete) {
                $sql = sprintf(
                    "UPDATE %s SET deleted_at = :deleted_at WHERE %s = :id",
                    $this->table,
                    $this->primaryKey
                );

                $statement = $this->connection->prepare($sql);

                return $statement->execute([
                    'deleted_at' => $this->now(),
                    'id' => $this->attributes[$this->primaryKey]
                ]);
            }

            $sql = sprintf(
                "DELETE FROM %s WHERE %s = :id",
                $this->table,
                $this->primaryKey
            );

            $statement = $this->connection->prepare($sql);

            return $statement->execute([
                'id' => $this->attributes[$this->primaryKey]
            ]);

        }catch (\PDOException $PDOException){

            throw DatabaseException::from("Erro ao deletar registro na tabela {$this->table}", $PDOException);

        }
    }

    public static function find(int $id): ?static
    {
        try {

            $instance = new static();

            $sql = sprintf(
                "SELECT * FROM %s WHERE %s = :id",
                $instance->table,
                $instance->primaryKey
            );

            $instance->applySoftDeleteFilter($sql);

            $sql .= " LIMIT 1";

            $statement = $instance->connection->prepare($sql);
            $statement->execute(['id' => $id]);

            $statement->setFetchMode(\PDO::FETCH_ASSOC);

            $data = $statement->fetch();

            return $data ? static::hydrate($data) : null;

        }catch (\PDOException $PDOException){

            throw DatabaseException::from("Erro ao buscar registro por id do model " . static::class, $PDOException);

        }
    }

    public static function all(): array
    {
        try {

            $instance = new static();

            $sql = "SELECT * FROM {$instance->table}";

            $instance->applySoftDeleteFilter($sql);

            $statement = $instance->connection->query($sql);

            $statement->setFetchMode(\PDO::FETCH_ASSOC);

            $models = [];

            while ($row = $statement->fetch()) {
                $models[] = static::hydrate($row);
            }

            return $models;

        }catch (\PDOException $PDOException){

            throw DatabaseException::from("Erro ao buscar todos os registros do model " . static::class, $PDOException);

        }
    }

    public function where(string $column, string $operator, mixed $value): self
    {
        $param = $column . count($this->params);

        $this->wheres[] = "{$column} {$operator} :{$param}";
        $this->params[$param] = $value;

        return $this;
    }

    public function whereIn(string $column, array $values): self
    {
        $placeholders = [];

        foreach ($values as $i => $value) {
            $param = $column . '_in_' . $i;
            $placeholders[] = ':' . $param;
            $this->params[$param] = $value;
        }

        $this->wheres[] = "{$column} IN (" . implode(', ', $placeholders) . ")";

        return $this;
    }

    public function countGroupBy(string $column): array
    {
        try {

            $sql = "SELECT {$column}, COUNT(*) as total FROM {$this->table}";

            if (!empty($this->wheres)) {
                $sql .= " WHERE " . implode(' AND ', $this->wheres);
            }

            $this->applySoftDeleteFilter($sql);

            $sql .= " GROUP BY {$column}";

            $statement = $this->connection->prepare($sql);

            $statement->execute($this->params);

            return $statement->fetchAll(PDO::FETCH_ASSOC);

        }catch (\PDOException $PDOException){

            throw DatabaseException::from("Erro ao agrupar registros por {$column} na tabela {$this->table}", $PDOException);

        }
    }

    public function get(): array
    {
        try {

            $sql = "SELECT * FROM {$this->table}";

            if (!empty($this->wheres)) {
                $sql .= " WHERE " . implode(' AND ', $this->wheres);
            }

            $this->applySoftDeleteFilter($sql);

            if ($this->orderByColumn) {
                $sql .= " ORDER BY {$this->orderByColumn} {$this->orderDirection}";
            }

            if ($this->limitValue !== null) {
                $sql .= " LIMIT {$this->limitValue}";
            }

            if ($this->offsetValue !== null) {
                $sql .= " OFFSET {$this->offsetValue}";
            }

            $statement = $this->connection->prepare($sql);
            $statement->execute($this->params);

            $rows = $statement->fetchAll(\PDO::FETCH_ASSOC);

            $models = [];
            foreach ($rows as $row) {
                $models[] = static::hydrate($row);
            }

            return $models;

        }catch (\PDOException $PDOException){

            throw DatabaseException::from("Erro ao buscar registros na tabela {$this->table}", $PDOException);

        }
    }

    public function first(): ?static
    {
        try {

            $this->limit(1);

            $sql = "SELECT * FROM {$this->table}";

            if (!empty($this->wheres)) {
                $sql .= " WHERE " . implode(' AND ', $this->wheres);
            }

            $this->applySoftDeleteFilter($sql);

            if ($this->orderByColumn) {
                $sql .= " ORDER BY {$this->orderByColumn} {$this->orderDirection}";
            }

            if ($this->limitValue !== null) {
                $sql .= " LIMIT {$this->limitValue}";
            }

            $statement = $this->connection->prepare($sql);
            $statement->execute($this->params);

            $statement->setFetchMode(PDO::FETCH_ASSOC);

            $data = $statement->fetch();

            return $data ? static::hydrate($data) : null;

        }catch (\PDOException $PDOException){

            throw DatabaseException::from("Erro ao buscar primeiro registro na tabela {$this->table}", $PDOException);

        }
    }

    public function orderBy(string $column, string $direction = 'ASC'): self
    {
        $this->orderByColumn = $column;
        $this->orderDirection = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';

        return $this;
    }

    public function limit(int $limit): self
    {
        $this->limitValue = $limit;
        return $this;
    }

    public function offset(int $offset): self
    {
        $this->offsetValue = $offset;
        return $this;
    }

    public function getAttributes(): array
    {
        return $this->attributes;
    }

    public function count(): int
    {
        try {

            $sql = "SELECT COUNT(*) as total FROM {$this->table}";

            if (!empty($this->wheres)) {
                $sql .= " WHERE " . implode(' AND ', $this->wheres);
            }

            $this->applySoftDeleteFilter($sql);

            $statement = $this->connection->prepare($sql);
            $statement->execute($this->params);

            return (int)$statement->fetchColumn();

        }catch (\PDOException $PDOException){

            throw DatabaseException::from("Erro ao contar registros na tabela {$this->table}", $PDOException);

        }
    }

    protected static function hydrate(array $data): static
    {
        $instance = new static();
        $instance->attributes = $data;
        $instance->exists = true;

        return $instance;
    }

    protected function now(): string
    {
        return (new \DateTimeImmutable('now', new \DateTimeZone(APP_TIMEZONE)))->format('Y-m-d H:i:s');
    }

    /**
     * Página de registros com busca textual (LIKE) em várias colunas.
     *
     * @param string[] $columns colunas pesquisadas (definidas no código, nunca vindas do usuário)
     * @param string   $orderBy cláusula ORDER BY (definida no código, nunca vinda do usuário)
     */
    public function searchPaginated(array $columns, string $search, string $orderBy, int $limit, int $offset): array
    {
        [$where, $params] = $this->searchWhere($columns, $search);

        $statement = $this->connection->prepare(
            "SELECT * FROM {$this->table} WHERE {$where} ORDER BY {$orderBy}, {$this->primaryKey} DESC LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $name => $value) {
            $statement->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->bindValue("limit", max(1, $limit), PDO::PARAM_INT);
        $statement->bindValue("offset", max(0, $offset), PDO::PARAM_INT);

        try {
            $statement->execute();
        } catch (\PDOException $PDOException) {
            throw DatabaseException::from("Erro na busca paginada na tabela {$this->table}", $PDOException);
        }

        return array_map(fn($row) => static::hydrate($row), $statement->fetchAll(PDO::FETCH_ASSOC));
    }

    /** Total de registros da mesma busca de searchPaginated(). */
    public function searchCount(array $columns, string $search): int
    {
        [$where, $params] = $this->searchWhere($columns, $search);

        $statement = $this->connection->prepare("SELECT COUNT(*) FROM {$this->table} WHERE {$where}");
        foreach ($params as $name => $value) {
            $statement->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }

        try {
            $statement->execute();
        } catch (\PDOException $PDOException) {
            throw DatabaseException::from("Erro ao contar a busca na tabela {$this->table}", $PDOException);
        }

        return (int)$statement->fetchColumn();
    }

    /** @return array{0: string, 1: array<string, int|string>} */
    private function searchWhere(array $columns, string $search): array
    {
        $where = [$this->softDelete ? "deleted_at IS NULL" : "1 = 1"];
        $params = [];
        $search = trim($search);

        if ($search !== "" && $columns) {
            // Escapa os curingas do LIKE para buscar o texto literal
            $like = "%" . addcslashes($search, "\\%_") . "%";
            $conditions = [];
            foreach (array_values($columns) as $i => $column) {
                $conditions[] = "{$column} LIKE :search{$i}";
                $params["search{$i}"] = $like;
            }

            // Número puro (ou "#12") também busca pelo ID
            if (preg_match('/^#?(\d{1,10})$/', $search, $match)) {
                $conditions[] = "{$this->primaryKey} = :search_id";
                $params["search_id"] = (int)$match[1];
            }

            $where[] = "(" . implode(" OR ", $conditions) . ")";
        }

        return [implode(" AND ", $where), $params];
    }

    protected function applySoftDeleteFilter(string &$sql): void
    {
        if (!$this->softDelete) {
            return;
        }

        if (stripos($sql, 'WHERE') === false) {
            $sql .= " WHERE deleted_at IS NULL";
        } else {
            $sql .= " AND deleted_at IS NULL";
        }
    }
}