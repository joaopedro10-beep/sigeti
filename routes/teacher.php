<?php
$router->group("/professor");
$router->get("/dashboard", "Teacher\\DashboardController@index");
$router->get("/chamados", "Teacher\\TicketController@index");
// Filtro por status (abertos, em-andamento, ...). O router usa a ÚLTIMA rota que casa,
// por isso esta vem ANTES de /chamados/cadastrar, que a sobrepõe.
$router->get("/chamados/{status}", "Teacher\\TicketController@index");
$router->get("/chamados/cadastrar", "Teacher\\TicketController@create");
$router->post("/chamados/cadastrar", "Teacher\\TicketController@store");

$router->get("/chamados/{ticket_id}/comentarios", "Teacher\\TicketCommentController@index");
$router->post("/chamados/{ticket_id}/comentarios", "Teacher\\TicketCommentController@store");
