-- Executar por administrador conectado à base dedicada. Provisionar senhas via \password.
-- Execute novamente após restauração sem ACLs, com os objetos no papel de migração.
\set ON_ERROR_STOP on
BEGIN;

DO $roles$
BEGIN
    IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'contabil_migracao') THEN
        CREATE ROLE contabil_migracao NOLOGIN;
    END IF;
    IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'contabil_app') THEN
        CREATE ROLE contabil_app NOLOGIN;
    END IF;
    IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'contabil_backup') THEN
        CREATE ROLE contabil_backup NOLOGIN;
    END IF;
END;
$roles$;

SELECT current_database() AS deploy_db \gset
REVOKE ALL ON DATABASE :"deploy_db" FROM PUBLIC;
GRANT CONNECT ON DATABASE :"deploy_db" TO contabil_migracao, contabil_app, contabil_backup;

REVOKE ALL ON SCHEMA public FROM PUBLIC;
GRANT USAGE, CREATE ON SCHEMA public TO contabil_migracao;
GRANT USAGE ON SCHEMA public TO contabil_app, contabil_backup;

GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO contabil_app;
GRANT USAGE ON ALL SEQUENCES IN SCHEMA public TO contabil_app;
GRANT SELECT ON ALL TABLES IN SCHEMA public TO contabil_backup;
GRANT SELECT ON ALL SEQUENCES IN SCHEMA public TO contabil_backup;

ALTER DEFAULT PRIVILEGES FOR ROLE contabil_migracao IN SCHEMA public
    GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO contabil_app;
ALTER DEFAULT PRIVILEGES FOR ROLE contabil_migracao IN SCHEMA public
    GRANT USAGE ON SEQUENCES TO contabil_app;
ALTER DEFAULT PRIVILEGES FOR ROLE contabil_migracao IN SCHEMA public
    GRANT SELECT ON TABLES TO contabil_backup;
ALTER DEFAULT PRIVILEGES FOR ROLE contabil_migracao IN SCHEMA public
    GRANT SELECT ON SEQUENCES TO contabil_backup;

COMMIT;
