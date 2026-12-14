-- Jalankan sebagai postgres (atau owner schema presensi) pada database db_magang.
-- Memberi SIMASTA hak BACA SAJA pada data kehadiran agar:
--   * logbook mahasiswa terbuka setelah absen masuk hari itu, dan
--   * Monitoring Logbook admin menampilkan hadir / izin / sakit / tidak masuk.
-- Tidak ada hak INSERT/UPDATE/DELETE yang diberikan.
\set ON_ERROR_STOP on
-- Role aplikasi SIMASTA; ganti dengan: psql -v app_role=nama_role ...
\if :{?app_role}
\else
    \set app_role simasta_app
\endif
BEGIN;

DO $$
BEGIN
    IF current_database() <> 'db_magang' THEN
        RAISE EXCEPTION 'Expected database db_magang';
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_namespace WHERE nspname = 'presensi') THEN
        RAISE EXCEPTION 'Schema presensi does not exist';
    END IF;
END $$;

GRANT USAGE ON SCHEMA presensi TO :"app_role";
GRANT SELECT ON presensi.users, presensi.absensi, presensi.izin, presensi.hari_libur TO :"app_role";

COMMIT;

SELECT c.relname AS tabel,
       has_table_privilege(:'app_role', c.oid, 'SELECT') AS bisa_baca
FROM pg_class c
JOIN pg_namespace n ON n.oid = c.relnamespace
WHERE n.nspname = 'presensi' AND c.relname IN ('users', 'absensi', 'izin', 'hari_libur');
