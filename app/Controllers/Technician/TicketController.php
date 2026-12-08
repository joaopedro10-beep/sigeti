<?php

namespace App\Controllers\Technician;

use App\Core\Auth;
use App\Core\Connection;
use App\Core\Controller;
use App\Core\Message;
use App\Core\Permission;
use App\Models\Category;
use App\Models\School;
use App\Models\Ticket\Ticket;
use App\Models\Ticket\TicketHistory;
use App\Models\User;


class TicketController extends Controller
{
    public function __construct()
    {
        parent::__construct("App");
        Auth::requirePermission(Permission::VIEW_ALL_TICKETS);
    }

    public function index(?array $data = null): void
    {
        $filter = $this->ticketStatusFilter($data, "/tecnico/chamados");

        // URL atual da listagem (com o filtro de status), usada nos links de página e na busca
        $listPath = "/tecnico/chamados" . (!empty($data["status"]) ? "/" . $data["status"] : "");

        echo $this->view->render("technician/tickets/index", [
            ...$this->paginatedTickets(["status" => $filter["status"]], $listPath),
            ...$filter["view"],
        ]);
        clear_old();
    }

    public function create(): void
    {
        Auth::requirePermission(Permission::OPEN_TICKET);
        $schools = School::all();
        $categories = Category::all();
        $teachers = User::requesters();

        echo $this->view->render("technician/tickets/create", [
            "schools" => $schools,
            "categories" => $categories,
            "teachers" => $teachers
        ]);
        clear_old();
    }

    /**
     * Abre um chamado em nome de um solicitante (ex.: professor que ligou para o suporte).
     */
    public function store(?array $data): void
    {
        Auth::requirePermission(Permission::OPEN_TICKET);
        $this->validateCsrfToken($data, "/tecnico/chamados/cadastrar");

        $ticket = new Ticket();

        $payload = [
            "title" => $data["title"] ?? null,
            "description" => $data["description"] ?? null,
            "school_id" => (int)($data["school_id"] ?? 0) ?: null,
            "category_id" => (int)($data["category_id"] ?? 0) ?: null,
            "opened_by" => (int)($data["opened_by"] ?? 0) ?: null,
            "status" => Ticket::OPEN,
            "priority" => $data["priority"] ?? Ticket::MEAN,
        ];

        $errors = array_merge(
            $ticket->validate($payload),
            $ticket->validateBusinessRules($payload)
        );

        if ($errors) {
            flash_old($data);
            foreach ($errors as $error) {
                Message::warning($error);
            }
            redirect("/tecnico/chamados/cadastrar");
        }

        $connection = Connection::getInstance();

        try {
            $connection->beginTransaction();

            $ticket->fill($payload);
            $ticket->setOpenedAt();
            $ticket->save();

            TicketHistory::register(
                $ticket->getId(),
                (int)Auth::user()->id,
                null,
                Ticket::OPEN,
                "Chamado aberto pelo técnico em nome do solicitante."
            );

            $connection->commit();

        } catch (\InvalidArgumentException $invalidArgumentException) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            flash_old($data);
            Message::error($invalidArgumentException->getMessage());
            redirect("/tecnico/chamados/cadastrar");
        }

        clear_old();
        Message::success("Chamado aberto com sucesso.");
        redirect("/tecnico/chamados/" . $ticket->getId() . "/comentarios");
    }

    public function edit(?array $data): void
    {
        Auth::requirePermission(Permission::EDIT_TICKET);

        $ticket = Ticket::find((int)$data["id"]);
        if (!$ticket) {
            Message::error("Chamado não encontrado!");
            redirect("/tecnico/chamados");
        }

        $history = Auth::hasPermission(Permission::VIEW_TICKET_HISTORY)
            ? TicketHistory::byTicket($ticket->getId())
            : [];

        echo $this->view->render("technician/tickets/edit", [
            "ticket" => $ticket,
            "technicians" => User::ticketHandlers(),
            "history" => $history
        ]);
        clear_old();
    }

    public function update(?array $data): void
    {
        Auth::requirePermission(Permission::EDIT_TICKET);

        $ticketId = (int)($data['id'] ?? 0);
        $backTo = "/tecnico/chamados/editar/" . $ticketId;
        $this->validateCsrfToken($data, $backTo);

        $ticket = Ticket::find($ticketId);

        if (!$ticket) {
            Message::error("Chamado não encontrado ou não existe!");
            redirect("/tecnico/chamados");
        }

        $currentStatus = $ticket->getStatus();
        $currentAssignee = $ticket->getAssignedTo();

        $newStatus = $data["status"] ?? $currentStatus;
        $newPriority = $data["priority"] ?? $ticket->getPriority();
        // Campo vazio = remover o responsável
        $newAssignee = (int)($data["assigned_to"] ?? 0) ?: null;

        $errors = array_merge(
            $ticket->validateTechnician(["assigned_to" => $newAssignee]),
            $ticket->validateStatusTransition($newStatus),
            $this->validateActionPermissions($currentStatus, $newStatus, $currentAssignee, $newAssignee)
        );

        if ($errors) {
            flash_old($data);
            foreach ($errors as $error) {
                Message::warning($error);
            }
            redirect($backTo);
        }

        $connection = Connection::getInstance();

        try {
            $connection->beginTransaction();

            $ticket->setPriority($newPriority);
            $ticket->setAssignedTo($newAssignee);
            $ticket->changeStatus($newStatus);
            $ticket->save();

            $this->registerHistory($ticket, $currentStatus, $newStatus, $currentAssignee, $newAssignee);

            $connection->commit();

        } catch (\InvalidArgumentException $invalidArgumentException) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            Message::error($invalidArgumentException->getMessage());
            redirect($backTo);
        }

        Message::success("Chamado atualizado com sucesso!");
        redirect($backTo);
    }

    /**
     * Ações específicas exigem permissões específicas além de editar_chamado.
     */
    private function validateActionPermissions(
        string $currentStatus,
        string $newStatus,
        ?int   $currentAssignee,
        ?int   $newAssignee
    ): array
    {
        $errors = [];

        if ($newAssignee !== $currentAssignee) {
            $isTakingForSelf = $newAssignee === (int)Auth::user()->id;
            $allowed = Auth::hasPermission(Permission::ASSIGN_TICKET)
                || ($isTakingForSelf && Auth::hasPermission(Permission::TAKE_TICKET));

            if (!$allowed) {
                $errors[] = "Você não tem permissão para alterar o responsável pelo chamado.";
            }
        }

        if ($newStatus !== $currentStatus) {
            $required = match ($newStatus) {
                Ticket::FINISHED => Permission::CLOSE_TICKET,
                Ticket::ARCHIVED => Permission::ARCHIVE_TICKET,
                default => null,
            };

            if ($required && !Auth::hasPermission($required)) {
                $errors[] = "Você não tem permissão para mudar o chamado para "
                    . Ticket::statusLabel($newStatus) . ".";
            }
        }

        return $errors;
    }

    public function destroy(?array $data): void
    {
        Auth::requirePermission(Permission::DELETE_TICKET);
        $this->validateCsrfToken($data, "/tecnico/chamados");

        $ticket = Ticket::find((int)($data["id"] ?? 0));
        if (!$ticket) {
            Message::error("Chamado não encontrado ou não existe.");
            redirect("/tecnico/chamados");
        }

        $connection = Connection::getInstance();

        try {
            // Exclusão lógica + registro no histórico (auditoria)
            $connection->beginTransaction();
            TicketHistory::register(
                $ticket->getId(),
                (int)Auth::user()->id,
                $ticket->getStatus(),
                $ticket->getStatus(),
                "Chamado excluído"
            );
            $ticket->delete();
            $connection->commit();

        } catch (\Throwable $exception) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            error_log("[SIGETI] Falha ao excluir chamado #{$ticket->getId()}: " . $exception->getMessage());
            Message::error("Não foi possível excluir o chamado. Tente novamente.");
            redirect("/tecnico/chamados");
        }

        Message::success("Chamado excluído com sucesso!");
        redirect("/tecnico/chamados");
    }

    private function registerHistory(
        Ticket $ticket,
        string $fromStatus,
        string $toStatus,
        ?int   $fromAssignee,
        ?int   $toAssignee
    ): void
    {
        $notes = [];

        if ($toAssignee !== $fromAssignee) {
            $notes[] = $toAssignee
                ? "Responsável: " . (User::find($toAssignee)?->getName() ?? "#{$toAssignee}")
                : "Responsável removido";
        }

        if ($toStatus === $fromStatus && !$notes) {
            return;
        }

        TicketHistory::register(
            $ticket->getId(),
            (int)Auth::user()->id,
            $fromStatus,
            $toStatus,
            $notes ? implode("; ", $notes) : null
        );
    }
}
