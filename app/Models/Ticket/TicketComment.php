<?php

namespace App\Models\Ticket;

use App\Core\AbstractModel;
use App\Models\User;

class TicketComment extends AbstractModel
{
    protected string $table = 'tickets_comments';

    /** Tamanho máximo do comentário (a coluna TEXT comporta 65.535 bytes) */
    public const COMMENT_MAX = 5000;

    protected string $primaryKey = 'id';
    protected array $fillable = [
        "ticket_id",
        "user_id",
        "comment"

    ];
    protected array $required = [
        "ticket_id" => "O campo Chamado é obrigatorio",
        "user_id" => "O campo Usuario é obrigatorio",
        "comment" => "O campo comentario é obrigatorio"
    ];

    protected bool $timestamps = true;

    public function getId(): ?int
    {
        return $this->attributes["id"];
    }

    public function setTicketId(int $ticketId): void
    {
        $this->attributes["ticket_id"] = $ticketId;
    }

    public function getTicketId(): int
    {
        return $this->attributes["ticket_id"];
    }

    public function setUserId(int $userId): void
    {
        $this->attributes["user_id"] = $userId;
    }

    public function getUserId(): int
    {
        return $this->attributes["user_id"];
    }

    public function setComment(string $comment): void
    {
        $comment = trim(strip_tags($comment));
        if (mb_strlen($comment) < 20) {
            throw new \InvalidArgumentException("Este campo deve ter pelo menos 20 caracteres");
        }
        if (mb_strlen($comment) > self::COMMENT_MAX) {
            throw new \InvalidArgumentException("O comentário deve ter no máximo " . self::COMMENT_MAX . " caracteres");
        }
        $this->attributes["comment"] = $comment;
    }

    public function getComment(): string
    {
        return $this->attributes["comment"];
    }

    public function getCreatedAT():string
    {
        return $this->attributes["created_at"];
    }

    public function Ticket(): ?Ticket
    {
        return Ticket::find($this->getTicketId());
    }

    public function User(): ?User
    {
        return User::findCached($this->getUserId());
    }


    public function validateBusinessRules(array $data): array
    {
        $errors = [];

//        $statusInvalid = [
//            Ticket::FINISHED,
//            Ticket::ARCHIVED
//        ];

        $ticket = Ticket::find((int)$data['ticket_id']);

//        if (in_array($ticket->getStatus(), $statusInvalid, true)) {
//            $errors[] = "Não é possivel comentar em chamados com status ". $ticket->getStatus();
//        }

        if ($ticket->getStatus() === Ticket::FINISHED || $ticket->getStatus() === Ticket::ARCHIVED) {
            $errors[] = "Não é possivel comentar em chamados com status ". $ticket->getStatus();
        }

        return $errors;
    }

    public static function commentsByTickets(int $ticketId): ?array
    {
           return (new static())
               ->where("ticket_id","=", $ticketId)
               ->orderBy("created_at")
               ->get();
    }
}