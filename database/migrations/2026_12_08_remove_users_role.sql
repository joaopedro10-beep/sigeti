-- Remove a coluna legada users.role ('professor' / 'tecnico').
-- O perfil do usuário passa a ser definido exclusivamente por users.role_id (FK para roles),
-- e o comportamento (solicitante, atende chamados, página inicial) vem das permissões do perfil.
--
-- Antes de rodar: faça backup do banco.
--   mysqldump -u root -p sigeti_cax > backup_antes_remover_role.sql

ALTER TABLE users DROP COLUMN role;
