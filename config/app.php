<?php

use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(__DIR__ . "/../");
$dotenv->load();

define("APP_URL", $_ENV['APP_URL'] ?? "http://localhost/sigeti_cax");
define("APP_NAME", $_ENV['APP_NAME'] ?? "SIGETI - Sistema de Gestão de Chamados de TI");

define("APP_TIMEZONE", $_ENV['APP_TIMEZONE'] ?? "America/Sao_Paulo");
date_default_timezone_set(APP_TIMEZONE);

// Ambiente: "local"/"development" exibem detalhes de erros; qualquer outro valor (ex.: "production") os oculta
define("APP_ENV", $_ENV['APP_ENV'] ?? "production");
define("APP_DEBUG", in_array(APP_ENV, ["local", "development"], true));

// Minutos sem atividade até a sessão do usuário logado ser encerrada
define("SESSION_IDLE_MINUTES", max(1, (int)($_ENV['SESSION_IDLE_MINUTES'] ?? 30)));

// Perfil (roles.id) atribuído a quem se cadastra pela tela pública. Padrão: 4 = Solicitante.
define("DEFAULT_ROLE_ID", (int)($_ENV['DEFAULT_ROLE_ID'] ?? 4));

// Quantidade máxima de anexos por chamado
define("TICKET_MAX_ATTACHMENTS", (int)($_ENV['TICKET_MAX_ATTACHMENTS'] ?? 5));

define("DB_CONNECTION", $_ENV['DB_CONNECTION'] ?? "yourdbsql");
define("DB_HOST", $_ENV['DB_HOST'] ?? "yourhost.com");
define("DB_PORT", $_ENV['DB_PORT'] ?? "9999");
define("DB_DATABASE", $_ENV['DB_DATABASE'] ?? "dbname");
define("DB_USERNAME", $_ENV['DB_USERNAME'] ?? "user");
define("DB_PASSWORD", $_ENV['DB_PASSWORD'] ?? "password");
define("DB_CHARSET", $_ENV['DB_CHARSET'] ?? "utf8mb4");

define("EMAIL_SEND", $_ENV['EMAIL_SEND'] ?? "contato@sigeti.com.br");
define("EMAIL_NAME", $_ENV['EMAIL_NAME'] ?? "Equipe Técnica do SIGETI");
define("SMTP_HOST", $_ENV['SMTP_HOST'] ?? "smtp.sendgrid.net");
define("SMTP_PORT", (int)($_ENV['SMTP_PORT'] ?? 465));
define("USERNAME_SENDGRID", $_ENV['USERNAME_SENDGRID'] ?? "apikey");
define("PASSWORD_SENDGRID", $_ENV['PASSWORD_SENDGRID'] ?? "secret");

define("APP_DEVELOPER", $_ENV['APP_DEVELOPER'] ?? "Curso Técnico em Informática Para Internet");



