-- last_login_at era DATE: o login grava data e hora, mas a hora era descartada
-- (a listagem de usuários exibia sempre 00:00). Conversão sem perda: valores
-- existentes passam a ter hora 00:00:00.
ALTER TABLE users MODIFY last_login_at DATETIME NULL DEFAULT NULL;
