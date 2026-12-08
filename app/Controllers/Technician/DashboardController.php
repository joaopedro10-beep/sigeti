<?php

namespace App\Controllers\Technician;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Permission;
use App\Models\Ticket\Ticket;
use App\Models\User;

class DashboardController extends Controller
{
    public function __construct()
    {
        parent::__construct("App");
        Auth::requirePermission(Permission::VIEW_TECHNICIAN_DASHBOARD);

    }

    public function index():void
    {
        Auth::requirePermission(Permission::VIEW_TECHNICIAN_DASHBOARD);

        $ticketsModel = new Ticket();

        // Ano exibido: ?ano=AAAA (apenas anos que possuem chamados); padrão = ano atual
        $currentYear = (int)date("Y");
        $availableYears = $ticketsModel->availableYears();

        if (!in_array($currentYear, $availableYears, true)) {
            array_unshift($availableYears, $currentYear);
        }

        $year = filter_input(INPUT_GET, "ano", FILTER_VALIDATE_INT);
        $year = in_array($year, $availableYears, true) ? $year : $currentYear;

        echo $this->view->render("technician/dashboard", [
            "tickets" => $ticketsModel->ticketsOrderedByStatusPriorityAndOpeningDate(null, self::DASHBOARD_TICKETS),
            "dashboardTicketsLimit" => self::DASHBOARD_TICKETS,
            "year" => $year,
            "availableYears" => $availableYears,
            "quantityTicketsByMonth" => $ticketsModel->countTicketsByMonth(null, $year),
            "quantityTicketsByCategory" => $ticketsModel->countTicketsByCategory(null, $year),
            "quantityTicketsByStatus" => $ticketsModel->countTicketsByStatus(null, $year),
            "avgResolutionDays" => $ticketsModel->avgResolutionDaysByMonthCurrentYear($year),
            "ticketsByPriorityAndStatus" => $ticketsModel->countByPriorityAndStatusCurrentYear($year)
        ]);
    }
}