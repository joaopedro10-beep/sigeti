<?php

namespace App\Controllers\Teacher;

use App\Core\Auth;
use App\Core\Connection;
use App\Core\Controller;
use App\Core\Message;
use App\Core\Permission;
use App\Models\Category;
use App\Models\School;
use App\Models\SchoolUser;
use App\Models\Ticket\Ticket;
use App\Models\Ticket\TicketHistory;
use App\Models\User;

class TicketController extends Controller
{
    public function __construct()
    {
        parent::__construct("App");
        Auth::requirePermission(Permission::OPEN_TICKET);
    }

    public function index(?array $data = null): void
    {
        $filter = $this->ticketStatusFilter($data, "/professor/chamados");

        $listPath = "/professor/chamados" . (!empty($data["status"]) ? "/" . $data["status"] : "");
        $schools = SchoolUser::linksByUser(Auth::user()->id);

        echo $this->view->render("teacher/ticket/index", [
            // Professor vê apenas os chamados que ele abriu
            ...$this->paginatedTickets(
                ["status" => $filter["status"], "opened_by" => (int)Auth::user()->id],
                $listPath
            ),
            "schools" => $schools,
            ...$filter["view"],
        ]);
        clear_old();
    }

    public function create(?array $data): void
    {
        $categories = Category::all();
        $links = SchoolUser::linksByUser(Auth::user()->id);
        $schools = [];
        foreach ($links as $link) {
            $schools[] = School::find($link->getSchoolId());
        }
        echo $this->view->render("teacher/ticket/create", [
            "categories" => $categories,
            "schools" => $schools
        ]);

    }

    public function store(?array $data): void
    {
        $this->validateCsrfToken($data, "/professor/chamados/cadastrar");

        $loggedUser = User::find(Auth::user()->id);
        $userSchools = $loggedUser->schoolUserLinks();

        if (empty($userSchools)) {
            Message::warning("Você não está vinculado a nenhuma escola. Contacte o administrador.");
            redirect("/professor/chamados/cadastrar");
            return;
        }

        if (count($userSchools) === 1) {

            $schoolId = $userSchools[0]->getSchoolId();

        } else {

            if (!(int)($data["school_id"] ?? 0)) {
                Message::warning("Selecione a escola para o chamado.");
                redirect("/professor/chamados/cadastrar");
                return;
            }

            $schoolIds = [];

            /** @var SchoolUser $link */
            foreach ($userSchools as $link) {
                $schoolIds[] = $link->getSchoolId();
            }

            if (!in_array((int)$data['school_id'], $schoolIds, true)) {
                Message::warning("A escola selecionada não pertence ao seu vínculo.");
                redirect("/professor/chamados/cadastrar");
                return;
            }

            $schoolId = (int)$data["school_id"];
        }

        $ticket = new Ticket();

        $payload = [
            "title" => $data["title"] ?? null,
            "description" => $data["description"] ?? null,
            "school_id" => $schoolId,
            "category_id" => (int)($data["category_id"] ?? 0) ?: null,
            "opened_by" => $loggedUser->getId(),
            "status" => Ticket::OPEN,
            "priority" => Ticket::MEAN,
        ];

        $errors = array_merge(
            $ticket->validate($payload),
            $ticket->validateBusinessRulesForTeacher($payload)
        );

        if ($errors) {

            flash_old($data);

            foreach ($errors as $error) {
                Message::warning($error);
            }
            redirect("/professor/chamados/cadastrar");
            return;
        }

        $connection = Connection::getInstance();

        try {
            $connection->beginTransaction();

            $ticket->fill($payload);
            $ticket->setOpenedAt();
            $ticket->save();

            TicketHistory::register($ticket->getId(), $loggedUser->getId(), null, Ticket::OPEN, "Chamado aberto.");

            $connection->commit();

        } catch (\InvalidArgumentException $invalidArgumentException) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }

            flash_old($data);
            Message::error($invalidArgumentException->getMessage());
            redirect("/professor/chamados/cadastrar");
            return;
        }

        Message::success("Chamado aberto com sucesso.");
        redirect("/professor/chamados/" . $ticket->getId() . "/comentarios");
    }
}