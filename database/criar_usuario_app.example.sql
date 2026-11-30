-- Usuário do banco com privilégio mínimo para a aplicação.
-- Copie este arquivo, troque TROQUE_ESTA_SENHA e execute como root, DEPOIS do schema.sql.
-- Não versione a cópia com a senha real.

CREATE USER IF NOT EXISTS 'chamados_app'@'localhost' IDENTIFIED BY 'TROQUE_ESTA_SENHA';

GRANT SELECT, INSERT                 ON chamados.users          TO 'chamados_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON chamados.tickets        TO 'chamados_app'@'localhost';
GRANT SELECT, INSERT, DELETE         ON chamados.login_attempts TO 'chamados_app'@'localhost';
-- A aplicação não pode alterar nem apagar o registro de auditoria.
GRANT SELECT, INSERT                 ON chamados.audit_log      TO 'chamados_app'@'localhost';
