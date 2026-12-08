-- SIGETI — estrutura do banco + dados básicos (perfis e permissões).
-- Uso: crie o banco (ex.: CREATE DATABASE sigeti_cax CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;)
-- e importe:  mysql -u USUARIO -p sigeti_cax < database/schema.sql
-- Depois crie o primeiro administrador (role_id = 1) diretamente no banco ou pelo cadastro + ajuste de perfil.


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `departments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `code` varchar(20) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `address` varchar(200) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_departments_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permissions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `label` varchar(150) NOT NULL,
  `group_name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_permissions_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `role_permissions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `role_id` int(10) unsigned NOT NULL,
  `permission_id` int(10) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_role_permission` (`role_id`,`permission_id`),
  KEY `fk_role_permissions_perm` (`permission_id`),
  CONSTRAINT `fk_role_permissions_perm` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_role_permissions_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `is_protected` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_roles_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `school_users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `shift` enum('manha','tarde','integral') NOT NULL DEFAULT 'integral',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_school_user_shift` (`school_id`,`user_id`,`shift`),
  KEY `idx_school_users_school` (`school_id`),
  KEY `idx_school_users_user` (`user_id`),
  CONSTRAINT `fk_school_users_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_school_users_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `schools` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `code` varchar(8) NOT NULL,
  `address` varchar(150) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_schools_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ticket_attachments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ticket_id` int(10) unsigned NOT NULL,
  `uploaded_by` int(10) unsigned NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `stored_name` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `mime_type` varchar(100) NOT NULL,
  `file_size` int(10) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_ticket_attachments_ticket` (`ticket_id`),
  KEY `fk_ticket_attachments_user` (`uploaded_by`),
  CONSTRAINT `fk_ticket_attachments_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ticket_attachments_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ticket_history` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ticket_id` int(10) unsigned NOT NULL,
  `changed_by` int(10) unsigned NOT NULL,
  `from_status` varchar(50) DEFAULT NULL,
  `to_status` varchar(50) NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `changed_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_ticket_history_ticket` (`ticket_id`),
  KEY `fk_ticket_history_user` (`changed_by`),
  CONSTRAINT `fk_ticket_history_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ticket_history_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tickets` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `school_id` int(10) unsigned NOT NULL,
  `category_id` int(10) unsigned NOT NULL,
  `opened_by` int(10) unsigned NOT NULL,
  `assigned_to` int(10) unsigned DEFAULT NULL,
  `status` enum('aberto','em_andamento','aguardando','resolvido','finalizado','arquivado') NOT NULL DEFAULT 'aberto',
  `priority` enum('baixa','media','alta') NOT NULL DEFAULT 'media',
  `opened_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `closed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tickets_school` (`school_id`),
  KEY `idx_tickets_category` (`category_id`),
  KEY `idx_tickets_opened_by` (`opened_by`),
  KEY `idx_tickets_assigned` (`assigned_to`),
  KEY `idx_tickets_status` (`status`),
  KEY `idx_tickets_priority` (`priority`),
  KEY `idx_tickets_opened_at` (`opened_at`),
  CONSTRAINT `fk_tickets_assigned` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_tickets_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_tickets_opened_by` FOREIGN KEY (`opened_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_tickets_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tickets_comments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ticket_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `comment` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_comments_ticket` (`ticket_id`),
  KEY `idx_comments_user` (`user_id`),
  CONSTRAINT `fk_comments_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_comments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_departments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `department_id` int(10) unsigned NOT NULL,
  `shift` enum('manha','tarde','noite','integral','nao_aplicavel') NOT NULL DEFAULT 'nao_aplicavel',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_department_shift` (`user_id`,`department_id`,`shift`),
  KEY `fk_user_departments_dept` (`department_id`),
  CONSTRAINT `fk_user_departments_dept` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_user_departments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_profiles` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `avatar_path` varchar(500) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `extension` varchar(10) DEFAULT NULL,
  `gender` enum('masculino','feminino','nao_binario','prefiro_nao_informar') DEFAULT NULL,
  `birth_date` date DEFAULT NULL,
  `job_title` varchar(100) DEFAULT NULL,
  `registration` varchar(50) DEFAULT NULL,
  `specialty` varchar(100) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `country` varchar(100) DEFAULT 'Brasil',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_profiles_user` (`user_id`),
  CONSTRAINT `fk_user_profiles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `document` varchar(11) DEFAULT NULL,
  `role_id` int(10) unsigned NOT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `status` enum('registrado','ativo','inativo') NOT NULL DEFAULT 'registrado',
  `reset_token` varchar(64) DEFAULT NULL,
  `reset_expires_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  UNIQUE KEY `uq_users_document` (`document`),
  KEY `fk_users_role` (`role_id`),
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;


-- Dados básicos

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` (`id`, `name`, `description`, `is_protected`, `created_at`, `updated_at`, `deleted_at`) VALUES (1,'Administrador','Acesso total ao sistema. Gerencia perfis, usuários e configurações.',1,'2026-05-11 17:44:35','2026-05-11 17:44:35',NULL);
INSERT INTO `roles` (`id`, `name`, `description`, `is_protected`, `created_at`, `updated_at`, `deleted_at`) VALUES (2,'Técnico','Atende e gerencia chamados. Acessa o dashboard técnico.',0,'2026-05-11 17:44:35','2026-05-11 17:44:35',NULL);
INSERT INTO `roles` (`id`, `name`, `description`, `is_protected`, `created_at`, `updated_at`, `deleted_at`) VALUES (3,'Gestor','Acompanha chamados e relatórios sem abrir ou fechar chamados.',0,'2026-05-11 17:44:35','2026-05-11 17:44:35',NULL);
INSERT INTO `roles` (`id`, `name`, `description`, `is_protected`, `created_at`, `updated_at`, `deleted_at`) VALUES (4,'Solicitante','Abre chamados e acompanha o andamento dos seus próprios chamados.',0,'2026-05-11 17:44:35','2026-05-11 17:44:35',NULL);
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `permissions` WRITE;
/*!40000 ALTER TABLE `permissions` DISABLE KEYS */;
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (1,'abrir_chamado','Abrir novo chamado','Chamados','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (2,'ver_meus_chamados','Ver meus chamados','Chamados','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (3,'comentar_chamado','Comentar em chamado','Chamados','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (4,'anexar_arquivo_chamado','Anexar arquivo em chamado','Chamados','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (5,'confirmar_resolucao','Confirmar resolução de chamado','Chamados','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (6,'reabrir_chamado','Reabrir chamado encerrado','Chamados','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (7,'ver_todos_chamados','Ver todos os chamados','Chamados','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (8,'atribuir_chamado','Atribuir chamado a um técnico','Chamados','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (9,'assumir_chamado','Assumir chamado para si','Chamados','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (10,'editar_chamado','Editar dados do chamado','Chamados','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (11,'fechar_chamado','Fechar chamado','Chamados','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (12,'arquivar_chamado','Arquivar chamado','Chamados','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (13,'excluir_chamado','Excluir chamado','Chamados','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (14,'ver_historico_chamado','Ver histórico de alterações do chamado','Chamados','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (15,'editar_proprio_comentario','Editar o próprio comentário','Comentários','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (16,'excluir_proprio_comentario','Excluir o próprio comentário','Comentários','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (17,'excluir_qualquer_comentario','Excluir comentário de qualquer usuário','Comentários','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (18,'excluir_proprio_anexo','Excluir anexo enviado por si mesmo','Anexos','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (19,'excluir_qualquer_anexo','Excluir anexo de qualquer usuário','Anexos','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (20,'baixar_anexo','Baixar arquivos anexados','Anexos','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (21,'ver_dashboard_solicitante','Ver dashboard do solicitante','Dashboard','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (22,'ver_dashboard_tecnico','Ver dashboard técnico com métricas gerais','Dashboard','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (23,'ver_dashboard_gestor','Ver dashboard gerencial com visão ampla','Dashboard','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (24,'ver_relatorios','Ver relatórios do sistema','Relatórios','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (25,'exportar_relatorios','Exportar relatórios em PDF ou Excel','Relatórios','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (26,'ver_usuarios','Ver lista de usuários','Usuários','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (27,'criar_usuario','Criar novo usuário','Usuários','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (28,'editar_usuario','Editar dados de usuário','Usuários','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (29,'ativar_inativar_usuario','Ativar ou inativar usuário','Usuários','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (30,'excluir_usuario','Excluir usuário','Usuários','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (31,'redefinir_senha_usuario','Redefinir senha de outro usuário','Usuários','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (32,'ver_ultimo_acesso_usuario','Ver último acesso dos usuários','Usuários','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (33,'ver_perfis','Ver lista de perfis','Perfis','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (34,'criar_perfil','Criar novo perfil','Perfis','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (35,'editar_perfil','Editar nome e descrição de perfil','Perfis','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (36,'excluir_perfil','Excluir perfil','Perfis','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (37,'gerenciar_permissoes_perfil','Atribuir e remover permissões de perfil','Perfis','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (38,'ver_departamentos','Ver lista de departamentos','Departamentos','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (39,'criar_departamento','Criar novo departamento','Departamentos','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (40,'editar_departamento','Editar departamento','Departamentos','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (41,'excluir_departamento','Excluir departamento','Departamentos','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (42,'vincular_usuario_departamento','Vincular usuário a departamento','Departamentos','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (43,'desvincular_usuario_departamento','Desvincular usuário de departamento','Departamentos','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (44,'ver_categorias','Ver lista de categorias','Categorias','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (45,'criar_categoria','Criar nova categoria de chamado','Categorias','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (46,'editar_categoria','Editar categoria de chamado','Categorias','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (47,'excluir_categoria','Excluir categoria de chamado','Categorias','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (48,'ver_escolas','Ver lista de escolas','Escolas','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (49,'criar_escola','Criar nova escola','Escolas','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (50,'editar_escola','Editar escola','Escolas','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (51,'excluir_escola','Excluir escola','Escolas','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (52,'editar_proprio_perfil','Editar nome e foto do próprio perfil','Perfil pessoal','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (53,'alterar_propria_senha','Alterar a própria senha','Perfil pessoal','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (54,'ver_log_sistema','Ver log de atividades do sistema','Sistema','2026-05-11 17:40:43');
INSERT INTO `permissions` (`id`, `name`, `label`, `group_name`, `created_at`) VALUES (55,'gerenciar_sessoes','Ver e encerrar sessões ativas','Sistema','2026-05-11 17:40:43');
/*!40000 ALTER TABLE `permissions` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `role_permissions` WRITE;
/*!40000 ALTER TABLE `role_permissions` DISABLE KEYS */;
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (1,1,1,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (2,1,53,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (3,1,4,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (4,1,12,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (5,1,9,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (6,1,29,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (7,1,8,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (8,1,20,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (9,1,3,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (10,1,5,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (11,1,45,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (12,1,39,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (13,1,49,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (14,1,34,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (15,1,27,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (16,1,43,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (17,1,46,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (18,1,10,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (19,1,40,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (20,1,50,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (21,1,35,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (22,1,15,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (23,1,52,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (24,1,28,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (25,1,47,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (26,1,13,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (27,1,41,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (28,1,51,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (29,1,36,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (30,1,18,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (31,1,16,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (32,1,19,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (33,1,17,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (34,1,30,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (35,1,25,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (36,1,11,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (37,1,37,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (38,1,55,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (39,1,6,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (40,1,31,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (41,1,44,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (42,1,23,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (43,1,21,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (44,1,22,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (45,1,38,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (46,1,48,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (47,1,14,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (48,1,54,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (49,1,2,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (50,1,33,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (51,1,24,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (52,1,7,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (53,1,32,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (54,1,26,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (55,1,42,'2026-05-11 17:44:41');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (64,2,53,'2026-05-11 17:44:47');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (65,2,12,'2026-05-11 17:44:47');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (66,2,9,'2026-05-11 17:44:47');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (67,2,8,'2026-05-11 17:44:47');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (68,2,20,'2026-05-11 17:44:47');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (69,2,3,'2026-05-11 17:44:47');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (70,2,45,'2026-05-11 17:44:47');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (71,2,46,'2026-05-11 17:44:47');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (72,2,10,'2026-05-11 17:44:47');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (73,2,15,'2026-05-11 17:44:47');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (74,2,52,'2026-05-11 17:44:47');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (75,2,47,'2026-05-11 17:44:47');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (76,2,13,'2026-05-11 17:44:47');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (77,2,16,'2026-05-11 17:44:47');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (78,2,19,'2026-05-11 17:44:47');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (79,2,17,'2026-05-11 17:44:47');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (80,2,11,'2026-05-11 17:44:47');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (81,2,44,'2026-05-11 17:44:47');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (82,2,22,'2026-05-11 17:44:47');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (83,2,38,'2026-05-11 17:44:47');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (84,2,48,'2026-05-11 17:44:47');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (85,2,14,'2026-05-11 17:44:47');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (86,2,24,'2026-05-11 17:44:47');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (87,2,7,'2026-05-11 17:44:47');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (95,3,53,'2026-05-11 17:44:55');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (96,3,20,'2026-05-11 17:44:55');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (97,3,3,'2026-05-11 17:44:55');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (98,3,52,'2026-05-11 17:44:55');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (99,3,25,'2026-05-11 17:44:55');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (100,3,44,'2026-05-11 17:44:55');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (101,3,23,'2026-05-11 17:44:55');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (102,3,22,'2026-05-11 17:44:55');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (103,3,38,'2026-05-11 17:44:55');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (104,3,48,'2026-05-11 17:44:55');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (105,3,14,'2026-05-11 17:44:55');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (106,3,24,'2026-05-11 17:44:55');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (107,3,7,'2026-05-11 17:44:55');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (108,3,32,'2026-05-11 17:44:55');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (109,3,26,'2026-05-11 17:44:55');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (110,4,1,'2026-05-11 17:45:00');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (111,4,53,'2026-05-11 17:45:00');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (112,4,4,'2026-05-11 17:45:00');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (113,4,20,'2026-05-11 17:45:00');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (114,4,3,'2026-05-11 17:45:00');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (115,4,5,'2026-05-11 17:45:00');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (116,4,15,'2026-05-11 17:45:00');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (117,4,52,'2026-05-11 17:45:00');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (118,4,18,'2026-05-11 17:45:00');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (119,4,16,'2026-05-11 17:45:00');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (120,4,6,'2026-05-11 17:45:00');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (121,4,21,'2026-05-11 17:45:00');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (122,4,14,'2026-05-11 17:45:00');
INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`, `created_at`) VALUES (123,4,2,'2026-05-11 17:45:00');
/*!40000 ALTER TABLE `role_permissions` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

