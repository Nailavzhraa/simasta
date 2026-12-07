-- Jalankan sebagai postgres pada database db_magang.
-- Hanya mengubah owner schema; owner tabel, view, dan database tetap.
\set ON_ERROR_STOP on
BEGIN;

DO $$
BEGIN
    IF current_database() <> 'db_magang' THEN
        RAISE EXCEPTION 'Expected database db_magang';
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'magang')
       OR NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'simasta_app') THEN
        RAISE EXCEPTION 'Required roles magang and simasta_app must already exist';
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_namespace WHERE nspname = 'simasta') THEN
        RAISE EXCEPTION 'Schema simasta does not exist';
    END IF;
END $$;

ALTER SCHEMA simasta OWNER TO magang;
-- Berikan izin SETELAH pergantian owner agar grant owner lama tidak ikut
-- dialihkan menjadi grant owner baru oleh ALTER SCHEMA.
GRANT USAGE, CREATE ON SCHEMA simasta TO simasta_app;

SELECT nspname AS schema_name, pg_get_userbyid(nspowner) AS owner,
       has_schema_privilege('simasta_app', oid, 'USAGE') AS app_can_use,
       has_schema_privilege('simasta_app', oid, 'CREATE') AS app_can_migrate
FROM pg_namespace
WHERE nspname = 'simasta';

COMMIT;
