<?php

namespace App\Controllers\Technician;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Message;
use App\Core\Permission;
use App\Models\Ticket\Ticket;
use App\Models\Ticket\TicketComment;
use App\Models\User;

class TicketCommentController extends Controller
{
 public function __construct()
 {
     parent::__construct("App");
     // Área do técnico: acessa chamados de qualquer usuário, então exige ver todos os chamados
     Auth::requirePermission(Permission::VIEW_ALL_TICKETS);
     Auth::requirePermission(Permission::COMMENT_TICKET);
 }
    public function index(?array $data):void
    {
        $ticket = Ticket::find((int)$data["ticket_id"]);

        if (!$ticket) {
            Message::warning("Ticket não encontrado");
            redirect("/tecnico/chamados");
            return;
        }

        $comments = TicketComment::commentsByTickets((int)$data["ticket_id"]);

       echo $this->view->render("technician/tickets/comments",[
           "ticket" => $ticket,
           "comments" => $comments
       ]);
       clear_old();
    }


    public function store(?array $data): void
    {
        $ticketId = (int)($data["ticket_id"] ?? 0);

        $this->validateCsrfToken($data, "/tecnico/chamados/{$ticketId}/comentarios");

        $ticket = Ticket::find($ticketId);

        if (!$ticket) {
            Message::warning("Chamado não encontrado ou não existe.");
            redirect("/tecnico/chamados");
            return;
        }

        $comment = new TicketComment();

        $payload = [
            "ticket_id" => $ticketId,
            "user_id" => Auth::user()->id,
            "comment" => $data["comment"] ?? null,
        ];

        $errors = array_merge(
            $comment->validate($payload),
            $comment->validateBusinessRules($payload)
        );

        if ($errors) {

            flash_old($data);

            foreach ($errors as $error) {
                Message::warning($error);
            }

            redirect("/tecnico/chamados/{$ticketId}/comentarios");
            return;
        }

        try {
            $comment->fill($payload);
            $comment->save();
        } catch (\InvalidArgumentException $e) {
            Message::error($e->getMessage());
            redirect("/tecnico/chamados/{$ticketId}/comentarios");
            return;
        }

        Message::success("Comentário adicionado com sucesso.");
        redirect("/tecnico/chamados/{$ticketId}/comentarios");
    }

    public function destroy(?array $data): void
    {
        $ticketId = (int)($data["ticket_id"] ?? 0);
        $backTo = "/tecnico/chamados/{$ticketId}/comentarios";
        $this->validateCsrfToken($data, $backTo);

        $comment = TicketComment::find((int)($data["id"] ?? 0));

        // O comentário precisa existir e pertencer ao chamado da URL
        if (!$comment || $comment->getTicketId() !== $ticketId) {
            Message::warning("Comentário não encontrado.");
            redirect($backTo);
        }

        $isOwn = $comment->getUserId() === (int)Auth::user()->id;
        $canDelete = Auth::hasPermission(Permission::DELETE_ANY_COMMENT)
            || ($isOwn && Auth::hasPermission(Permission::DELETE_OWN_COMMENT));

        if (!$canDelete) {
            Message::error("Você não tem permissão para excluir este comentário.");
            redirect($backTo);
        }

        $comment->delete();

        Message::success("Comentário excluído com sucesso.");
        redirect($backTo);
    }
}
