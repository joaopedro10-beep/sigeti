<?php

namespace App\Core;

use League\Plates\Engine;

abstract class Controller
{
    protected ?Engine $view = null;

    public function __construct(string $pathView = "Web")
    {
        $this->view = new Engine(__DIR__ . "/../Views/" . $pathView, "php");

        // Telas compartilhadas (usuários, escolas, categorias, chamados) usam o
        // layout/menu da área do usuário logado: $this->layout($appLayout ?? ...)
        $this->view->addData(["appLayout" => self::layoutForCurrentUser()]);
    }

    protected static function layoutForCurrentUser(): string
    {
        return match (Auth::check() ? Auth::home() : null) {
            "/admin/dashboard" => "admin/app",
            "/professor/dashboard" => "teacher/app",
            default => "technician/app",
        };
    }

    /**
     * Lê o filtro de status da URL (/chamados/{status}). Slug inválido redireciona para $listRoute.
     *
     * @return array{status: ?string, view: array} status do banco e variáveis para a listagem
     */
    protected function ticketStatusFilter(?array $data, string $listRoute): array
    {
        $slug = $data["status"] ?? null;
        if ($slug === null) {
            return ["status" => null, "view" => []];
        }

        $status = \App\Models\Ticket\Ticket::statusFromSlug($slug);
        if (!$status) {
            Message::warning("Filtro de chamados inválido.");
            redirect($listRoute);
        }

        return ["status" => $status, "view" => [
            "submenu" => $status,
            "statusLabel" => \App\Models\Ticket\Ticket::statusLabel($status),
        ]];
    }

    /** Chamados por página nas listagens */
    protected const TICKETS_PER_PAGE = 15;

    /**
     * Monta a listagem paginada de chamados (busca ?q=, página ?page=).
     *
     * @return array variáveis para a view: tickets, pagination, search, listPath
     */
    protected function paginatedTickets(array $filters, string $listPath): array
    {
        $search = self::searchTerm();
        $filters["search"] = $search;

        $ticketModel = new \App\Models\Ticket\Ticket();
        $pagination = Pagination::fromRequest($ticketModel->countList($filters), static::TICKETS_PER_PAGE);

        return [
            "tickets" => $ticketModel->paginatedList($filters, $pagination->limit(), $pagination->offset()),
            "pagination" => $pagination,
            "search" => $search,
            "listPath" => $listPath,
        ];
    }

    /** Chamados listados nos dashboards (os demais ficam na lista paginada) */
    protected const DASHBOARD_TICKETS = 10;

    /** Registros por página nas listagens de cadastros */
    protected const RECORDS_PER_PAGE = 15;

    /**
     * Listagem paginada de um cadastro (busca ?q=, página ?page=).
     *
     * @param string[] $columns colunas pesquisadas
     * @return array variáveis para a view: items, pagination, search, listPath
     */
    protected function paginatedRecords(AbstractModel $model, array $columns, string $orderBy, string $listPath): array
    {
        $search = self::searchTerm();
        $pagination = Pagination::fromRequest($model->searchCount($columns, $search), static::RECORDS_PER_PAGE);

        return [
            "items" => $model->searchPaginated($columns, $search, $orderBy, $pagination->limit(), $pagination->offset()),
            "pagination" => $pagination,
            "search" => $search,
            "listPath" => $listPath,
        ];
    }

    /** Termo de busca de ?q= (aparado, até 100 caracteres). */
    protected static function searchTerm(): string
    {
        return mb_substr(trim((string)filter_input(INPUT_GET, "q")), 0, 100);
    }

    protected function validateCsrfToken(?array $data, string $route): void
    {
        if (!$data || !csrf_verify($data['_csrf'] ?? null)) {
            Message::error("Token de segurança inválido");
            redirect($route);
        }
    }
}
