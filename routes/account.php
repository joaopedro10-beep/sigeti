<?php
/*
|--------------------------------------------------------------------------
| Conta do usuário logado (qualquer perfil)
|--------------------------------------------------------------------------
*/
$router->group("/conta");
$router->get("/perfil", "AccountController@profile");
$router->post("/perfil", "AccountController@updateProfile");
$router->get("/seguranca", "AccountController@security");
$router->post("/seguranca", "AccountController@updatePassword");
