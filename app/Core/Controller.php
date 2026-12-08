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

    protected function validateCsrfToken(?array $data, string $route): void
    {
        if (!$data || !csrf_verify($data['_csrf'] ?? null)) {
            Message::error("Token de segurança inválido");
            redirect($route);
        }
    }
}
