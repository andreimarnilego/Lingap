-- =====================================================================
-- LINGAP  -  RELIEF OPERATION: DISTRIBUTIONS, STUBS AND ANNOUNCEMENTS
--                                                         PostgreSQL 14+
-- Paste the WHOLE file into a Query Tool on lingap_db (connected as postgres)
-- and run it once with F5 (do not highlight part of it). It is safe to run again.
--
-- It adds:
--   * stubs.sent_at  -> a stub is only visible to the resident after "Distribute stub"
--   * Family Representative eligibility for new stubs; existing stub recipients keep their records
--   * rules + audit triggers for stubs, distributions and announcements
--   * functions: distributions list, family representatives, resident's own stubs,
--     announcements list, relief operation report and stub transaction log
--   * procedures: create/delete distribution, generate stubs, send stubs,
--     claim stub, create/delete announcement
--   * permissions for the guest/resident/admin roles
--
-- REQUIREMENT: database/lingap_setup.sql must have been run before
-- (users, roles and the audit trigger function). The team's distributions,
-- stubs and announcements tables must exist. This script checks that.
-- =====================================================================

-- ---------- check the requirements ----------
DO $$
BEGIN
    IF to_regclass('public.users') IS NULL
       OR to_regclass('public.distributions') IS NULL
       OR to_regclass('public.stubs') IS NULL
       OR to_regclass('public.announcements') IS NULL THEN
        RAISE EXCEPTION 'Missing tables: users, distributions, stubs and announcements must exist. Run the team''s original table script and database/lingap_setup.sql first.';
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_proc WHERE proname = 'trg_fn_audit') THEN
        RAISE EXCEPTION 'Run database/lingap_setup.sql first: the audit trigger function is missing.';
    END IF;
    IF (SELECT count(*) FROM pg_roles WHERE rolname IN ('role_guest','role_resident','role_admin')) < 3 THEN
        RAISE EXCEPTION 'Run database/lingap_setup.sql first: the roles role_guest, role_resident and role_admin are missing.';
    END IF;
    -- one stub per resident per distribution (unique index below)
    IF EXISTS (SELECT 1 FROM stubs GROUP BY user_id, distribution_id HAVING count(*) > 1) THEN
        RAISE EXCEPTION 'The stubs table has more than one stub for the same resident and distribution. Delete the duplicates first: SELECT user_id, distribution_id, count(*) FROM stubs GROUP BY 1,2 HAVING count(*) > 1;';
    END IF;
END $$;

-- ---------- stubs: "released to the resident" flag + uniqueness ----------
DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM information_schema.columns
                    WHERE table_schema = 'public' AND table_name = 'stubs' AND column_name = 'sent_at') THEN
        ALTER TABLE stubs ADD COLUMN sent_at timestamptz;
        -- stubs that existed before this feature were already visible to residents
        UPDATE stubs SET sent_at = now();
    END IF;
END $$;

-- Preserve existing stub recipients as Family Representatives.
UPDATE users
   SET role = 'family_rep'
 WHERE role = 'resident'
   AND id IN (SELECT DISTINCT user_id FROM stubs);

CREATE UNIQUE INDEX IF NOT EXISTS uq_stubs_user_distribution ON stubs (user_id, distribution_id);
CREATE INDEX IF NOT EXISTS idx_stubs_distribution ON stubs (distribution_id, status);
CREATE INDEX IF NOT EXISTS idx_stubs_user         ON stubs (user_id);

-- ---------- triggers ----------
CREATE OR REPLACE FUNCTION trg_fn_stub_rules() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
    IF OLD.status = 'claimed' AND NEW.status IS DISTINCT FROM 'claimed' THEN
        RAISE EXCEPTION 'A claimed stub cannot be changed back';
    END IF;
    IF OLD.sent_at IS NOT NULL AND NEW.sent_at IS NULL THEN
        RAISE EXCEPTION 'A distributed stub cannot be taken back';
    END IF;
    IF NEW.status = 'claimed' AND OLD.status IS DISTINCT FROM 'claimed' THEN
        IF NEW.sent_at IS NULL THEN
            RAISE EXCEPTION 'This stub has not been distributed to the resident yet';
        END IF;
        NEW.claimed_at := now();
    END IF;
    RETURN NEW;
END $$;

DROP TRIGGER IF EXISTS trg_stub_rules ON stubs;
CREATE TRIGGER trg_stub_rules BEFORE UPDATE ON stubs
    FOR EACH ROW EXECUTE FUNCTION trg_fn_stub_rules();

DROP TRIGGER IF EXISTS trg_audit_stubs ON stubs;
CREATE TRIGGER trg_audit_stubs AFTER INSERT OR UPDATE OR DELETE ON stubs
    FOR EACH ROW EXECUTE FUNCTION trg_fn_audit('id');

DROP TRIGGER IF EXISTS trg_audit_distributions ON distributions;
CREATE TRIGGER trg_audit_distributions AFTER INSERT OR UPDATE OR DELETE ON distributions
    FOR EACH ROW EXECUTE FUNCTION trg_fn_audit('id');

DROP TRIGGER IF EXISTS trg_audit_announcements ON announcements;
CREATE TRIGGER trg_audit_announcements AFTER INSERT OR UPDATE OR DELETE ON announcements
    FOR EACH ROW EXECUTE FUNCTION trg_fn_audit('id');

-- ---------- functions ----------
CREATE OR REPLACE FUNCTION fn_list_distributions()
RETURNS TABLE (id int, title text, schedule timestamp, location text,
               stubs_total bigint, stubs_sent bigint, stubs_claimed bigint)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public AS $$
    SELECT d.id, d.title::text, d.schedule, d.location::text,
           count(s.id),
           count(s.id) FILTER (WHERE s.sent_at IS NOT NULL),
           count(s.id) FILTER (WHERE s.status = 'claimed')
    FROM distributions d
    LEFT JOIN stubs s ON s.distribution_id = d.id
    GROUP BY d.id
    ORDER BY d.schedule DESC, d.id DESC;
$$;

-- Family Representatives are the approved resident accounts eligible for stubs.
CREATE OR REPLACE FUNCTION fn_family_reps(
    p_distribution_id int, p_search text DEFAULT NULL, p_filter text DEFAULT NULL,
    p_limit int DEFAULT 15, p_offset int DEFAULT 0)
RETURNS TABLE (user_id int, fullname text, address text, phone text,
               stub_code text, stub_status text, sent_at timestamptz,
               claimed_at timestamp, total_count bigint)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public AS $$
    SELECT u.id, u.fullname::text, u.address::text, u.phone::text,
           s.code::text, s.status::text, s.sent_at, s.claimed_at, count(*) OVER ()
    FROM users u
    LEFT JOIN stubs s ON s.user_id = u.id AND s.distribution_id = p_distribution_id
    WHERE (u.role = 'family_rep' OR s.id IS NOT NULL) AND u.status = 'approved'
      AND (p_search IS NULL OR u.fullname ILIKE '%' || p_search || '%')
      AND (p_filter IS NULL
           OR (p_filter = 'nostub'  AND s.id IS NULL)
           OR (p_filter = 'unsent'  AND s.id IS NOT NULL AND s.sent_at IS NULL)
           OR (p_filter = 'sent'    AND s.sent_at IS NOT NULL AND s.status <> 'claimed')
           OR (p_filter = 'claimed' AND s.status = 'claimed'))
    ORDER BY u.fullname, u.id
    LIMIT least(greatest(p_limit,1),100) OFFSET greatest(p_offset,0);
$$;

-- what a resident may see: only stubs that were distributed to them
CREATE OR REPLACE FUNCTION fn_my_stubs(p_user_id int)
RETURNS TABLE (id int, code text, status text, claimed_at timestamp,
               title text, schedule timestamp, location text)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public AS $$
    SELECT s.id, s.code::text, s.status::text, s.claimed_at,
           d.title::text, d.schedule, d.location::text
    FROM stubs s
    JOIN distributions d ON d.id = s.distribution_id
    WHERE s.user_id = p_user_id AND s.sent_at IS NOT NULL
    ORDER BY d.schedule DESC;
$$;

CREATE OR REPLACE FUNCTION fn_list_announcements(p_limit int DEFAULT 10, p_offset int DEFAULT 0)
RETURNS TABLE (id int, title text, body text, created_at timestamp)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public AS $$
    SELECT a.id, a.title::text, a.body, a.created_at
    FROM announcements a
    ORDER BY a.created_at DESC, a.id DESC
    LIMIT least(greatest(p_limit,1),100) OFFSET greatest(p_offset,0);
$$;

-- relief operation report (log of distributions and what happened to their stubs)
CREATE OR REPLACE FUNCTION fn_distribution_report(p_from date, p_to date)
RETURNS TABLE (id int, title text, schedule timestamp, location text,
               stubs_total bigint, stubs_sent bigint, stubs_claimed bigint, stubs_unclaimed bigint)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public AS $$
    SELECT d.id, d.title::text, d.schedule, d.location::text,
           count(s.id),
           count(s.id) FILTER (WHERE s.sent_at IS NOT NULL),
           count(s.id) FILTER (WHERE s.status = 'claimed'),
           count(s.id) FILTER (WHERE s.sent_at IS NOT NULL AND s.status <> 'claimed')
    FROM distributions d
    LEFT JOIN stubs s ON s.distribution_id = d.id
    WHERE d.schedule >= p_from AND d.schedule < p_to + 1
    GROUP BY d.id
    ORDER BY d.schedule DESC, d.id DESC;
$$;

CREATE OR REPLACE FUNCTION fn_distribution_stub_log(
    p_from date, p_to date, p_limit int DEFAULT 50, p_offset int DEFAULT 0)
RETURNS TABLE (
    distribution_id int, distribution_title text, schedule timestamp, location text,
    stub_id int, stub_code text, resident_name text, resident_phone text,
    stub_status text, sent_at timestamptz, claimed_at timestamp)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public AS $$
    SELECT d.id, d.title::text, d.schedule, d.location::text,
           s.id, s.code::text, u.fullname::text, u.phone::text,
           s.status::text, s.sent_at, s.claimed_at
    FROM distributions d
    LEFT JOIN stubs s ON s.distribution_id = d.id
    LEFT JOIN users u ON u.id = s.user_id
    WHERE d.schedule >= p_from AND d.schedule < p_to + 1
    ORDER BY d.schedule DESC, d.id DESC, s.id
    LIMIT least(greatest(p_limit, 1), 100) OFFSET greatest(p_offset, 0);
$$;

-- ---------- procedures ----------
CREATE OR REPLACE PROCEDURE sp_create_distribution(
    IN p_title text, IN p_schedule timestamp, IN p_location text, INOUT p_id int)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
BEGIN
    IF coalesce(trim(p_title),'') = '' THEN RAISE EXCEPTION 'Title is required'; END IF;
    IF length(trim(p_title)) > 150 THEN RAISE EXCEPTION 'Title is too long (150 characters max)'; END IF;
    IF coalesce(trim(p_location),'') = '' THEN RAISE EXCEPTION 'Location is required'; END IF;
    IF length(trim(p_location)) > 255 THEN RAISE EXCEPTION 'Location is too long (255 characters max)'; END IF;
    IF p_schedule IS NULL THEN RAISE EXCEPTION 'Schedule is required'; END IF;
    INSERT INTO distributions (title, schedule, location)
    VALUES (trim(p_title), p_schedule, trim(p_location))
    RETURNING id INTO p_id;
END $$;

CREATE OR REPLACE PROCEDURE sp_delete_distribution(IN p_id int)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
BEGIN
    DELETE FROM distributions WHERE id = p_id;
    IF NOT FOUND THEN RAISE EXCEPTION 'Distribution % not found', p_id; END IF;
EXCEPTION
    WHEN foreign_key_violation THEN
        RAISE EXCEPTION 'Cannot delete: stubs were already generated for this distribution';
END $$;

-- Generate stubs. p_user_ids = NULL means "every approved Family Representative
-- that does not have a stub for this distribution yet".
CREATE OR REPLACE PROCEDURE sp_generate_stubs(
    IN p_distribution_id int, IN p_user_ids int[], INOUT p_created int)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
DECLARE v_base bigint;
BEGIN
    IF NOT EXISTS (SELECT 1 FROM distributions WHERE id = p_distribution_id) THEN
        RAISE EXCEPTION 'Distribution % not found', p_distribution_id;
    END IF;

    PERFORM pg_advisory_xact_lock(4201);          -- one generator at a time, so numbers never clash
    SELECT coalesce(max(substring(code from '^SR-(\d+)$')::bigint), 0)
      INTO v_base FROM stubs WHERE code ~ '^SR-\d+$';

    WITH eligible AS (
        SELECT u.id
        FROM users u
        WHERE u.role = 'family_rep' AND u.status = 'approved'
          AND (p_user_ids IS NULL OR u.id = ANY (p_user_ids))
          AND NOT EXISTS (SELECT 1 FROM stubs s
                           WHERE s.user_id = u.id AND s.distribution_id = p_distribution_id)
    ),
    numbered AS (
        SELECT id, v_base + row_number() OVER (ORDER BY id) AS code_number
        FROM eligible
    )
    INSERT INTO stubs (user_id, distribution_id, code)
    SELECT id, p_distribution_id,
           'SR-' || lpad(code_number::text, greatest(4, length(code_number::text)), '0')
    FROM numbered;
    GET DIAGNOSTICS p_created = ROW_COUNT;
EXCEPTION
    WHEN unique_violation THEN
        RAISE EXCEPTION 'Stub numbers clashed, please try again';
END $$;

-- "Distribute stub": only now do the stubs become visible on the residents' accounts
CREATE OR REPLACE PROCEDURE sp_send_stubs(
    IN p_distribution_id int, IN p_user_ids int[], INOUT p_sent int)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
BEGIN
    UPDATE stubs
       SET sent_at = now()
     WHERE distribution_id = p_distribution_id
       AND sent_at IS NULL
       AND (p_user_ids IS NULL OR user_id = ANY (p_user_ids));
    GET DIAGNOSTICS p_sent = ROW_COUNT;
END $$;

-- At the distribution site: the admin enters the stub number the resident shows
CREATE OR REPLACE PROCEDURE sp_claim_stub(IN p_code text, INOUT p_fullname text)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
DECLARE
    v_code   text := upper(trim(coalesce(p_code, '')));
    v_id     int;
    v_user   int;
    v_status text;
    v_sent   timestamptz;
BEGIN
    SELECT s.id, s.user_id, s.status, s.sent_at INTO v_id, v_user, v_status, v_sent
      FROM stubs s WHERE s.code = v_code;
    IF NOT FOUND THEN RAISE EXCEPTION 'Stub % not found', v_code; END IF;
    IF v_sent IS NULL THEN RAISE EXCEPTION 'Stub % has not been distributed to the resident yet', v_code; END IF;
    IF v_status = 'claimed' THEN RAISE EXCEPTION 'Stub % was already claimed', v_code; END IF;

    UPDATE stubs SET status = 'claimed' WHERE id = v_id;   -- trigger stamps claimed_at
    SELECT fullname INTO p_fullname FROM users WHERE id = v_user;
END $$;

CREATE OR REPLACE PROCEDURE sp_create_announcement(IN p_title text, IN p_body text, INOUT p_id int)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
BEGIN
    IF coalesce(trim(p_title),'') = '' THEN RAISE EXCEPTION 'Title is required'; END IF;
    IF length(trim(p_title)) > 150 THEN RAISE EXCEPTION 'Title is too long (150 characters max)'; END IF;
    IF coalesce(trim(p_body),'') = '' THEN RAISE EXCEPTION 'Message is required'; END IF;
    INSERT INTO announcements (title, body) VALUES (trim(p_title), trim(p_body))
    RETURNING id INTO p_id;
END $$;

CREATE OR REPLACE PROCEDURE sp_delete_announcement(IN p_id int)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
BEGIN
    DELETE FROM announcements WHERE id = p_id;
    IF NOT FOUND THEN RAISE EXCEPTION 'Announcement % not found', p_id; END IF;
END $$;

-- ---------- permissions ----------
REVOKE EXECUTE ON FUNCTION  fn_list_distributions()                       FROM PUBLIC;
REVOKE EXECUTE ON FUNCTION  fn_family_reps(int,text,text,int,int)         FROM PUBLIC;
REVOKE EXECUTE ON FUNCTION  fn_my_stubs(int)                              FROM PUBLIC;
REVOKE EXECUTE ON FUNCTION  fn_list_announcements(int,int)                FROM PUBLIC;
REVOKE EXECUTE ON FUNCTION  fn_distribution_report(date,date)             FROM PUBLIC;
REVOKE EXECUTE ON FUNCTION  fn_distribution_stub_log(date,date,int,int)   FROM PUBLIC;
REVOKE EXECUTE ON PROCEDURE sp_create_distribution(text,timestamp,text,int) FROM PUBLIC;
REVOKE EXECUTE ON PROCEDURE sp_delete_distribution(int)                   FROM PUBLIC;
REVOKE EXECUTE ON PROCEDURE sp_generate_stubs(int,int[],int)              FROM PUBLIC;
REVOKE EXECUTE ON PROCEDURE sp_send_stubs(int,int[],int)                  FROM PUBLIC;
REVOKE EXECUTE ON PROCEDURE sp_claim_stub(text,text)                      FROM PUBLIC;
REVOKE EXECUTE ON PROCEDURE sp_create_announcement(text,text,int)         FROM PUBLIC;
REVOKE EXECUTE ON PROCEDURE sp_delete_announcement(int)                   FROM PUBLIC;

-- residents: read their own distributed stubs and the announcements
GRANT EXECUTE ON FUNCTION fn_my_stubs(int)                 TO role_resident;
GRANT EXECUTE ON FUNCTION fn_list_announcements(int,int)   TO role_resident;

-- admin (also inherits the resident grants)
GRANT EXECUTE ON FUNCTION  fn_list_distributions()                         TO role_admin;
GRANT EXECUTE ON FUNCTION  fn_family_reps(int,text,text,int,int)           TO role_admin;
GRANT EXECUTE ON FUNCTION  fn_distribution_report(date,date)               TO role_admin;
GRANT EXECUTE ON FUNCTION  fn_distribution_stub_log(date,date,int,int)    TO role_admin;
GRANT EXECUTE ON PROCEDURE sp_create_distribution(text,timestamp,text,int) TO role_admin;
GRANT EXECUTE ON PROCEDURE sp_delete_distribution(int)                     TO role_admin;
GRANT EXECUTE ON PROCEDURE sp_generate_stubs(int,int[],int)                TO role_admin;
GRANT EXECUTE ON PROCEDURE sp_send_stubs(int,int[],int)                    TO role_admin;
GRANT EXECUTE ON PROCEDURE sp_claim_stub(text,text)                        TO role_admin;
GRANT EXECUTE ON PROCEDURE sp_create_announcement(text,text,int)           TO role_admin;
GRANT EXECUTE ON PROCEDURE sp_delete_announcement(int)                     TO role_admin;

-- =====================================================================
-- DONE. Quick checks (run each one on its own):
--   SELECT proname FROM pg_proc WHERE proname IN
--     ('fn_list_distributions','fn_family_reps','fn_my_stubs','fn_list_announcements',
--      'fn_distribution_report','fn_distribution_stub_log',
--      'sp_create_distribution','sp_delete_distribution',
--      'sp_generate_stubs','sp_send_stubs','sp_claim_stub',
--      'sp_create_announcement','sp_delete_announcement');                -- 13 rows
--   SELECT column_name FROM information_schema.columns
--    WHERE table_name = 'stubs' ORDER BY ordinal_position;               -- includes sent_at
--
-- IMPORTANT for the resident pages: stubs generated by the admin are only meant
-- to be visible after "Distribute stub". The resident dashboard must read them with
--   SELECT * FROM fn_my_stubs($1::int)         (not directly from the stubs table)
-- and announcements with   SELECT * FROM fn_list_announcements(10, 0)
-- =====================================================================