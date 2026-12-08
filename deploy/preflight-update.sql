-- Pemeriksaan SEBELUM update (hanya membaca). Jalankan sebagai postgres pada db_magang.
-- Berhenti dengan pesan jelas jika data akan membuat migrasi gagal di tengah jalan.
\set ON_ERROR_STOP on
DO $$
DECLARE
    sudah_jalan_generator boolean;
    sudah_jalan_divisi boolean;
    n bigint;
BEGIN
    SELECT EXISTS (SELECT 1 FROM simasta.migrations WHERE migration = '2026_11_30_035633_remove_certificate_generator_fields')
        INTO sudah_jalan_generator;
    SELECT EXISTS (SELECT 1 FROM simasta.migrations WHERE migration = '2026_12_01_030341_migrate_divisi_data_to_unified_tim_kerjas')
        INTO sudah_jalan_divisi;

    IF NOT sudah_jalan_generator AND to_regclass('simasta.sertifikat_templates') IS NOT NULL THEN
        SELECT count(*) INTO n FROM simasta.sertifikat_templates;
        IF n > 0 THEN
            RAISE EXCEPTION 'Masih ada % template sertifikat lama (sertifikat_templates). Migrasi penghapusan generator akan berhenti.', n;
        END IF;
        SELECT count(*) INTO n FROM simasta.sertifikats WHERE template_id IS NOT NULL;
        IF n > 0 THEN
            RAISE EXCEPTION 'Ada % sertifikat yang masih memakai template generator.', n;
        END IF;
    END IF;

    IF NOT sudah_jalan_divisi AND to_regclass('simasta.divisis') IS NOT NULL THEN
        SELECT count(*) INTO n FROM (SELECT divisi_id FROM simasta.tim_kerjas WHERE divisi_id IS NOT NULL
            GROUP BY divisi_id HAVING count(*) > 1) x;
        IF n > 0 THEN RAISE EXCEPTION '% divisi memiliki lebih dari satu tim kerja; perlu pemetaan manual.', n; END IF;

        SELECT count(*) INTO n FROM (SELECT lower(btrim(nama)) FROM simasta.divisis GROUP BY 1 HAVING count(*) > 1) x;
        IF n > 0 THEN RAISE EXCEPTION 'Ada % nama divisi kembar.', n; END IF;

        SELECT count(*) INTO n FROM simasta.divisis WHERE length(nama) > 150;
        IF n > 0 THEN RAISE EXCEPTION 'Ada % nama divisi lebih dari 150 karakter.', n; END IF;

        SELECT count(*) INTO n FROM simasta.pengajuans p
            LEFT JOIN simasta.tim_kerjas t ON t.id = p.tim_kerja_id
            WHERE p.tim_kerja_id IS NOT NULL AND (t.id IS NULL OR t.divisi_id IS DISTINCT FROM p.divisi_id);
        IF n > 0 THEN RAISE EXCEPTION 'Ada % pengajuan dengan tim kerja yang tidak cocok dengan divisinya.', n; END IF;
    END IF;

    SELECT count(*) INTO n FROM presensi.users
        WHERE email = 'aiskan@gmail.com' AND simasta_user_id NOT IN (
            SELECT id FROM simasta.users WHERE lower(btrim(email)) = 'aiskan@gmail.com');
    IF n > 0 THEN
        RAISE EXCEPTION 'Email aiskan@gmail.com sudah dipakai akun Presensi lain; akun uji tidak dapat dibuat.';
    END IF;

    RAISE NOTICE 'Pemeriksaan data aman untuk migrasi.';
END $$;
