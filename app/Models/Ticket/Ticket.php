<?php

namespace App\Models\Ticket;

use App\Core\AbstractModel;
use App\Models\Category;
use App\Models\School;
use App\Models\User;
use App\Models\SchoolUser;

class Ticket extends AbstractModel
{
    protected string $table = 'tickets';
    protected string $primaryKey = 'id';
    protected array $fillable = [
        "title",
        "description",
        "school_id",
        "category_id",
        "opened_by",
        "assigned_to",
        "status",
        "priority",
        "opened_at",
        "closed_at",

    ];
    protected array $required = [
        "title" => "O campo titulo é obrigatório",
        "description" => "o campo descrição é obrigatório",
        "school_id" => "O campo Escola é obrigatorio",
        "category_id" => "O campo Categoria é obrigatorio",
        "opened_by" => "O campo Professor é obrigatorio",
        "status" => "O campo Prioridade é obrigatorio",
        "priority" => "O campo Prioridade é obrigatorio"
    ];

    protected bool $timestamps = true;

    /** Tamanho máximo da descrição (a coluna TEXT comporta 65.535 bytes) */
    public const DESCRIPTION_MAX = 5000;

    public const OPEN = "aberto";
    public const IN_PROGRESS = "em_andamento";

    public const WAITING = "aguardando";
    public const RESOLVED = "resolvido";
    public const FINISHED = "finalizado";
    public const ARCHIVED = "arquivado";

    private const STATUS = [
        self::OPEN,
        self::IN_PROGRESS,
        self::WAITING,
        self::RESOLVED,
        self::FINISHED,
        self::ARCHIVED
    ];

    public const LOW = "baixa";
    public const MEAN = "media";
    public const HIGH = "alta";

    private const PRIORITIES = [
        self::LOW,
        self::MEAN,
        self::HIGH,
    ];

    private const ALLOWED_TRANSITIONS = [
        self::OPEN => [
            self::IN_PROGRESS,
            self::ARCHIVED,
        ],
        self::IN_PROGRESS => [
            self::WAITING,
            self::RESOLVED,
            self::ARCHIVED
        ],
        self::WAITING => [
            self::IN_PROGRESS,
            self::ARCHIVED
        ],
        self::RESOLVED => [
            self::FINISHED
        ],
        self::FINISHED => [
            self::ARCHIVED
        ],
        self::ARCHIVED => []

    ];

    public function getId(): int
    {
        return $this->attributes["id"];
    }


    public function setTitle(string $title): void
    {
        $title = trim(strip_tags($title));
        if (mb_strlen($title) < 10) {
            throw new \InvalidArgumentException("O titulo deve ter pelo menos 10 caracteres!");
        }
        if (mb_strlen($title) > 150) {
            throw new \InvalidArgumentException("O titulo deve ter no maximo 150 caracteres!");
        }

        $this->attributes["title"] = $title;
    }


    public function getTitle(): string
    {
        return $this->attributes["title"];
    }

    public function setDescription(string $description): void
    {
        $description = trim(strip_tags($description));
        if (mb_strlen($description) < 30) {
            throw new \InvalidArgumentException("A descrição deve ter pelo menos 30 caracteres!");
        }
        if (mb_strlen($description) > self::DESCRIPTION_MAX) {
            throw new \InvalidArgumentException("A descrição deve ter no máximo " . self::DESCRIPTION_MAX . " caracteres!");
        }
        $this->attributes["description"] = $description;
    }

    public function getDescription(): string
    {
        return $this->attributes["description"];
    }


    public function setSchoolId(int $schoolId): void
    {
        $this->attributes["school_id"] = $schoolId;
    }

    public function getSchoolId(): int
    {
        return $this->attributes["school_id"];
    }

    public function setCategoryId(int $categoryId): void
    {
        $this->attributes["category_id"] = $categoryId;
    }

    public function getCategoryId(): int
    {
        return $this->attributes["category_id"];
    }


    public function setOpenedBy(int $userId)
    {
        $this->attributes["opened_by"] = $userId;
    }

    public function getOpenedBy(): int
    {
        return $this->attributes["opened_by"];
    }


    public function setStatus(?string $status)
    {
        $status = $status ?? self::OPEN;
        if (!in_array($status, self::STATUS)) {
            throw new \InvalidArgumentException("O status é invalido");
        }
        $this->attributes["status"] = $status;
    }


    public function getStatus(): string
    {
        return $this->attributes["status"];
    }


    public function setAssignedTo(?int $userId): void
    {
        $this->attributes["assigned_to"] = $userId;
    }

    public function getAssignedTo(): ?int
    {
        return $this->attributes["assigned_to"] ?? null;
    }


    public function setPriority(?string $priority): void
    {
        $priority = $priority ?? self::MEAN;
        if (!in_array($priority, self::PRIORITIES)) {
            throw new \InvalidArgumentException("A prioridade é invalida!");
        }
        $this->attributes["priority"] = $priority;
    }

    public function getPriority(): string
    {
        return $this->attributes["priority"];
    }

    public function setOpenedAt()
    {
        $timezone = new \DateTimeZone(APP_TIMEZONE);
        $now = new \DateTimeImmutable('now', $timezone);
        $this->attributes["opened_at"] = $now->format("Y-m-d H:i:s");
    }

    public function getOpenedAt()
    {
        return $this->attributes["opened_at"];

    }

    public function setClosedAt(): void
    {
        $timezone = new \DateTimeZone(APP_TIMEZONE);
        $now = new \DateTimeImmutable('now', $timezone);
        $this->attributes["closed_at"] = $now->format("Y-m-d H:i:s");
    }

    /** Status a partir dos quais o chamado é considerado encerrado (conta para o tempo de resolução). */
    public const CLOSED_STATUSES = [
        self::RESOLVED,
        self::FINISHED,
        self::ARCHIVED,
    ];

    /**
     * Aplica um novo status, registrando a data de encerramento na primeira vez
     * em que o chamado chega a um status de encerramento.
     */
    public function changeStatus(string $newStatus): void
    {
        $this->setStatus($newStatus);

        if (in_array($newStatus, self::CLOSED_STATUSES, true) && !$this->getClosedAt()) {
            $this->setClosedAt();
        }
    }

    public static function statusLabel(?string $status): string
    {
        return match ($status) {
            self::OPEN => "Aberto",
            self::IN_PROGRESS => "Em andamento",
            self::WAITING => "Aguardando",
            self::RESOLVED => "Resolvido",
            self::FINISHED => "Finalizado",
            self::ARCHIVED => "Arquivado",
            default => "—",
        };
    }

    public function getClosedAt(): ?string
    {
        return $this->attributes["closed_at"] ?? null;
    }

    public function school(): ?School
    {
        return $this->getSchoolId() > 0 ? School::findCached($this->getSchoolId()) : null;
    }

    public function category(): ?Category
    {
        return $this->getCategoryId() > 0 ? Category::findCached($this->getCategoryId()) : null;
    }

    public function openedBy(): ?User
    {
        return $this->getOpenedBy() > 0 ? User::findCached($this->getOpenedBy()) : null;

    }

    public function assignedTo(): ?User
    {
        return $this->getAssignedTo() > 0 ? User::findCached($this->getAssignedTo()) : null;
    }

    public function validateBusinessRules(array $data): ?array
    {
        $errors = [];

        if (!empty($data['category_id']) && !Category::find((int)$data['category_id'])) {
            $errors[] = "Categoria não encontrada ou não existe!";

        }
        if (!empty($data['school_id']) && !School::find((int)$data['school_id'])) {
            $errors[] = "Escola não encontrada ou não existe!";
        }

        if (!empty($data['opened_by'])) {

            $openedBy = User::find((int)$data['opened_by']);

            if (!$openedBy || $openedBy->getStatus() !== User::ACTIVE) {
                $errors[] = "Solicitante não encontrado ou inativo!";
            } else if (!$openedBy->isRequester()) {
                $errors[] = "O usuário selecionado não tem perfil de solicitante!";
            } else {
                $validSchoolsId = array_map(
                    fn(SchoolUser $link) => $link->getSchoolId(),
                    $openedBy->schoolUserLinks()
                );

                if (!in_array((int)$data['school_id'], $validSchoolsId, true)) {
                    $errors[] = "A escola não está vinculada ao solicitante selecionado!";
                }
            }
        }

        return array_merge($errors, $this->validateTechnician($data));
    }

    public function validateBusinessRulesForTeacher(array $data): array
    {
        $errors = [];

        if (!empty($data["category_id"]) && !Category::find((int)$data["category_id"])) {
            $errors[] = "Categoria não encontrada ou não existe.";
        }

        return $errors;
    }

    public function validateTechnician(array $data): ?array
    {
        $errors = [];
        if (!empty($data['assigned_to'])) {

            $assignedTo = User::find((int)$data['assigned_to']);
            if (!$assignedTo || $assignedTo->getStatus() !== User::ACTIVE) {
                $errors[] = "Responsável não encontrado ou inativo!";

            } else if (!$assignedTo->canHandleTickets()) {
                $errors[] = "O usuário selecionado não pode receber chamados!";
            }
        }
        return $errors;
    }

    public function validateStatusTransition(?string $newStatus): array
    {
        $errors = [];
        $currentStatus = $this->getStatus();

        if (!in_array($newStatus, self::STATUS, true)) {
            return ["O status informado é inválido!"];
        }

        if ($newStatus === $currentStatus) {
            return [];
        }
        $allowedStatus = self::ALLOWED_TRANSITIONS[$currentStatus] ?? [];
        if (!in_array($newStatus, $allowedStatus, true)) {
            $errors[] = "Não é permitido alterar o status de " . self::statusLabel($currentStatus) . " para " . self::statusLabel($newStatus) . "!";
        }
        return $errors;
    }


    /** Converte o trecho da URL (ex.: "em-andamento") no status do banco, ou null se inválido. */
    public static function statusFromSlug(?string $slug): ?string
    {
        return [
            "abertos" => self::OPEN,
            "em-andamento" => self::IN_PROGRESS,
            "aguardando" => self::WAITING,
            "resolvidos" => self::RESOLVED,
            "finalizados" => self::FINISHED,
            "arquivados" => self::ARCHIVED,
        ][$slug ?? ""] ?? null;
    }

    /**
     * Listagem paginada de chamados.
     *
     * @param array{status?: ?string, opened_by?: ?int, search?: ?string} $filters
     *   search: número do chamado (ex.: "12" ou "#12"), título, escola ou nome do solicitante
     * @return Ticket[]
     */
    public function paginatedList(array $filters, int $limit, int $offset): array
    {
        [$where, $params] = $this->listFilters($filters);

        // ORDER BY FIELD + desempate por id: ordem estável entre as páginas
        $sql = "SELECT t.* FROM {$this->table} t
                LEFT JOIN users u ON u.id = t.opened_by
                LEFT JOIN schools s ON s.id = t.school_id
                WHERE {$where}
                ORDER BY FIELD(t.status, 'aberto', 'em_andamento', 'aguardando', 'resolvido', 'finalizado', 'arquivado'),
                         FIELD(t.priority, 'alta', 'media', 'baixa'),
                         t.opened_at DESC, t.id DESC
                LIMIT :limit OFFSET :offset";

        $statement = $this->connection->prepare($sql);
        foreach ($params as $name => $value) {
            $statement->bindValue($name, $value, is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        $statement->bindValue("limit", max(1, $limit), \PDO::PARAM_INT);
        $statement->bindValue("offset", max(0, $offset), \PDO::PARAM_INT);
        $statement->execute();

        return array_map(fn($row) => static::hydrate($row), $statement->fetchAll(\PDO::FETCH_ASSOC));
    }

    /** Total de chamados com os mesmos filtros de paginatedList(). */
    public function countList(array $filters): int
    {
        [$where, $params] = $this->listFilters($filters);

        $statement = $this->connection->prepare(
            "SELECT COUNT(*) FROM {$this->table} t
             LEFT JOIN users u ON u.id = t.opened_by
             LEFT JOIN schools s ON s.id = t.school_id
             WHERE {$where}"
        );
        foreach ($params as $name => $value) {
            $statement->bindValue($name, $value, is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        $statement->execute();

        return (int)$statement->fetchColumn();
    }

    /** @return array{0: string, 1: array<string, int|string>} cláusula WHERE e parâmetros */
    private function listFilters(array $filters): array
    {
        $where = ["t.deleted_at IS NULL"];
        $params = [];

        if (!empty($filters["status"])) {
            $where[] = "t.status = :status";
            $params["status"] = $filters["status"];
        }

        if (!empty($filters["opened_by"])) {
            $where[] = "t.opened_by = :opened_by";
            $params["opened_by"] = (int)$filters["opened_by"];
        }

        $search = trim((string)($filters["search"] ?? ""));
        if ($search !== "") {
            // Escapa os curingas do LIKE para buscar o texto literal
            $like = "%" . addcslashes($search, "\\%_") . "%";
            $conditions = ["t.title LIKE :q1", "s.name LIKE :q2", "u.name LIKE :q3"];
            $params += ["q1" => $like, "q2" => $like, "q3" => $like];

            if (preg_match('/^#?(\d{1,10})$/', $search, $match)) {
                $conditions[] = "t.id = :search_id";
                $params["search_id"] = (int)$match[1];
            }

            $where[] = "(" . implode(" OR ", $conditions) . ")";
        }

        return [implode(" AND ", $where), $params];
    }

    public function ticketsOrderedByStatusPriorityAndOpeningDate(?string $status = null, ?int $limit = null): array
    {
        $sql = "SELECT * FROM {$this->table}
        WHERE deleted_at IS NULL" . ($status ? " AND status = :status" : "") . "
        ORDER BY FIELD(status, 'aberto', 'em_andamento', 'aguardando','resolvido', 'finalizado', 'arquivado'),
        FIELD(priority, 'alta', 'media', 'baixa'),
        opened_at DESC
        " . ($limit ? " LIMIT " . max(1, $limit) : "");

        $statement = $this->connection->prepare($sql);
        $statement->execute($status ? ["status" => $status] : []);

        return array_map(fn($row) => static::hydrate($row), $statement->fetchAll(\PDO::FETCH_ASSOC));
    }

    public function ticketsOrderedByStatusPriorityAndOpeningDateByUser(int $userId, ?string $status = null, ?int $limit = null): array
    {
        $sql = "SELECT * FROM {$this->table}
        WHERE opened_by = :opened_by AND deleted_at IS NULL" . ($status ? " AND status = :status" : "") . "
        ORDER BY
        FIELD(status, 'aberto', 'em_andamento', 'aguardando','resolvido', 'finalizado', 'arquivado'),
        FIELD(priority, 'alta', 'media', 'baixa'),
        opened_at ASC
        " . ($limit ? " LIMIT " . max(1, $limit) : "");

        $params = ["opened_by" => $userId];
        if ($status) {
            $params["status"] = $status;
        }

        $statement = $this->connection->prepare($sql);
        $statement->execute($params);

        return array_map(fn($row) => static::hydrate($row), $statement->fetchAll(\PDO::FETCH_ASSOC));
    }

    public function countTicketsByMonth(?int $userId = null, ?int $year = null): array
    {

        $year = $year ?? (int)date('Y');
        $sql = "select MONTH(opened_at) as month, count(*) as quantity
                from {$this->table}
                where tickets.deleted_at IS NULL and year(opened_at) = :year";

        if ($userId) {
            $sql .= " and opened_by = :user_id ";
        }
        $sql .= " group by month(opened_at)
        order by month(opened_at)";


        $statement = $this->connection->prepare($sql);
        $statement->bindParam(':year', $year, \PDO::PARAM_INT);
        if ($userId) {
            $statement->bindParam(':user_id', $userId, \PDO::PARAM_INT);
        }
        $statement->execute();

        $rows = $statement->fetchAll(\PDO::FETCH_ASSOC);
        for ($count = 1; $count <= 12; $count++) {
            $results[$count] = 0;
        }
        foreach ($rows as $row) {
            $results[$row['month']] = $row['quantity'];
        }
        return array_values($results);
    }

    public function countTicketsByCategory(?int $userId = null, ?int $year = null): array
    {
        $year = $year ?? (int)date('Y');

        $sql = "select categories.name as label, count(*) as total
                from {$this->table}
                inner join categories
                on tickets.category_id = categories.id
                where tickets.deleted_at IS NULL and year(opened_at) = :year";

        if ($userId) {
            $sql .= " and opened_by = :user_id ";
        }
        $sql .= " group by categories.name;";

        $statement = $this->connection->prepare($sql);
        $statement->bindParam(':year', $year, \PDO::PARAM_INT);
        if ($userId) {
            $statement->bindParam(':user_id', $userId, \PDO::PARAM_INT);
        }
        $statement->execute();

        $rows = $statement->fetchAll(\PDO::FETCH_ASSOC);

        $results = [
            "labels" => [],
            "totals" => []
        ];
        foreach ($rows as $row) {
            $results["labels"][] = $row['label'];
            $results["totals"][] = $row['total'];
        }
        return $results;
    }

    public function countTicketsByStatus(?int $userId = null, ?int $year = null): array
    {
        $year = $year ?? (int)date('Y');
        $sql = "select status as status, count(*) as total
                from {$this->table}
                where tickets.deleted_at IS NULL and year(opened_at) = :year";

        if ($userId) {
            $sql .= " and opened_by = :user_id ";
        }
        $sql .= " group by status;";

        $statement = $this->connection->prepare($sql);
        $statement->bindParam(':year', $year, \PDO::PARAM_INT);

        if ($userId) {
            $statement->bindParam(':user_id', $userId, \PDO::PARAM_INT);
        }
        $statement->execute();

        $rows = $statement->fetchAll(\PDO::FETCH_ASSOC);

        $results = [
            self::OPEN => 0,
            self::IN_PROGRESS => 0,
            self::WAITING => 0,
            self:: RESOLVED => 0,
            self::FINISHED => 0,
            self::ARCHIVED => 0,
        ];

        foreach ($rows as $row) {
            $results[$row['status']] = $row['total'];
        }

        return $results;
    }

    public function avgResolutionDaysByMonthCurrentYear(?int $year = null): array
    {
        $year = $year ?? (int)date('Y');

        $sql = "SELECT
                MONTH(opened_at) as month,
                ROUND(AVG(DATEDIFF(closed_at, opened_at))) as avg_days
            FROM {$this->table}
            WHERE deleted_at IS NULL
              AND closed_at IS NOT NULL
              AND status IN ('resolvido', 'finalizado')
              AND YEAR(opened_at) = :year
            GROUP BY MONTH(opened_at)
            ORDER BY month ASC";

        $statement = $this->connection->prepare($sql);
        $statement->bindParam(':year', $year, \PDO::PARAM_INT);
        $statement->execute();

        $rows = $statement->fetchAll(\PDO::FETCH_ASSOC);

        $result = array_fill(1, 12, 0);

        foreach ($rows as $row) {
            $result[(int)$row['month']] = (int)$row['avg_days'];
        }

        return array_values($result);
    }

    public function countByPriorityAndStatusCurrentYear(?int $year = null): array
    {
        $year = $year ?? (int)date('Y');

        $sql = "SELECT
                priority,
                status,
                COUNT(*) as total
            FROM {$this->table}
            WHERE deleted_at IS NULL
              AND YEAR(opened_at) = :year
            GROUP BY priority, status
            ORDER BY priority, status";

        $statement = $this->connection->prepare($sql);
        $statement->bindParam(':year', $year, \PDO::PARAM_INT);
        $statement->execute();

        $rows = $statement->fetchAll(\PDO::FETCH_ASSOC);

        $result = [
            self::LOW => [
                self::OPEN => 0, self::IN_PROGRESS => 0, self::WAITING => 0,
                self::RESOLVED => 0, self::FINISHED => 0, self::ARCHIVED => 0,
            ],
            self::MEAN => [
                self::OPEN => 0, self::IN_PROGRESS => 0, self::WAITING => 0,
                self::RESOLVED => 0, self::FINISHED => 0, self::ARCHIVED => 0,
            ],
            self::HIGH => [
                self::OPEN => 0, self::IN_PROGRESS => 0, self::WAITING => 0,
                self::RESOLVED => 0, self::FINISHED => 0, self::ARCHIVED => 0,
            ],
        ];

        foreach ($rows as $row) {
            $result[$row['priority']][$row['status']] = (int)$row['total'];
        }

        return $result;
    }

    /**
     * Anos que possuem chamados, do mais recente para o mais antigo.
     */
    public function availableYears(): array
    {
        $sql = "SELECT DISTINCT YEAR(opened_at) AS year
                FROM {$this->table}
                WHERE deleted_at IS NULL
                ORDER BY year DESC";

        $statement = $this->connection->prepare($sql);
        $statement->execute();

        return array_map('intval', $statement->fetchAll(\PDO::FETCH_COLUMN));
    }

    public static function totalOpenTickets()
    {
        $instance = new static();
        $sql = "select count(*) from tickets where deleted_at IS NULL and status = 'aberto'";

        $statement = $instance->connection->prepare($sql);
        $statement->execute();

        $totalOpenTickets= $statement->fetchColumn();

        return $totalOpenTickets;
    }


}