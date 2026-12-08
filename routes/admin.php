<?php

$router->group('/admin');

// Dashboard
$router->get('/dashboard', 'Admin\\DashboardController@index');

// Perfis de acesso
$router->get('/perfis', 'Admin\\RoleController@index');
$router->get('/perfis/cadastrar', 'Admin\\RoleController@create');
$router->post('/perfis/cadastrar', 'Admin\\RoleController@store');
$router->get('/perfis/editar/{id}', 'Admin\\RoleController@edit');
$router->put('/perfis/editar/{id}', 'Admin\\RoleController@update');
$router->delete('/perfis/excluir/{id}', 'Admin\\RoleController@destroy');


// Permissões de perfil
$router->get('/perfis/{id}/permissoes', 'Admin\\RolePermissionController@edit');
$router->post('/perfis/{id}/permissoes', 'Admin\\RolePermissionController@update');


// Usuários: o gerenciamento é compartilhado com a área técnica (/tecnico/usuarios),
// exibido com o menu de quem está logado. Ver routes/technician.php.


// Departamentos
$router->get('/departamentos', 'Admin\\DepartmentController@index');
$router->get('/departamentos/cadastrar', 'Admin\\DepartmentController@create');
$router->post('/departamentos/cadastrar', 'Admin\\DepartmentController@store');
$router->get('/departamentos/editar/{id}', 'Admin\\DepartmentController@edit');
$router->put('/departamentos/editar/{id}', 'Admin\\DepartmentController@update');
$router->delete('/departamentos/excluir/{id}', 'Admin\\DepartmentController@destroy');


// Perfil pessoal e segurança: acessíveis por qualquer usuário autenticado. Ver routes/account.php.
