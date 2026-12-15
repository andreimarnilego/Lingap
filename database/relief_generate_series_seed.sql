-- Lingap relief demo seed: 1,000,000 claimant/distribution stub records.
--
-- Run only against a disposable demo/test database, never production.
-- Before running: verify the selected database and change the confirmation
-- below from 'NO' to 'YES'. If the confirmation is left as 'NO', the script
-- aborts before inserting data.
--
-- Paste/execute the entire file in one database-client session. If any
-- statement fails, issue ROLLBACK before retrying. This file is intentionally
-- not idempotent; use a fresh/reset demo database for another seed run.
--
-- The existing audit triggers will write a large audit_log history for these
-- inserts and updates. Allow sufficient disk space and load time.

BEGIN;

SET LOCAL lingap.seed_demo_confirmation = 'YES';

DO $$
DECLARE
    v_code_base bigint;
BEGIN
    IF current_setting('lingap.seed_demo_confirmation', true) IS DISTINCT FROM 'YES' THEN
        RAISE EXCEPTION
            'Seed aborted. Verify this is a disposable demo database, then change the confirmation to YES.';
    END IF;

    IF to_regclass('public.users') IS NULL
       OR to_regclass('public.distributions') IS NULL
       OR to_regclass('public.stubs') IS NULL THEN
        RAISE EXCEPTION
            'Required tables are missing. Apply the Lingap schema and database/lingap_stub.sql first.';
    END IF;

    IF EXISTS (
        SELECT 1
        FROM (VALUES
            ('users', 'id'), ('users', 'fullname'), ('users', 'email'),
            ('users', 'password'), ('users', 'address'), ('users', 'phone'),
            ('users', 'status'), ('users', 'role'),
            ('distributions', 'id'), ('distributions', 'title'),
            ('distributions', 'schedule'), ('distributions', 'location'),
            ('stubs', 'user_id'), ('stubs', 'distribution_id'), ('stubs', 'code'),
            ('stubs', 'status'), ('stubs', 'sent_at'), ('stubs', 'claimed_at')
        ) AS required(table_name, column_name)
        LEFT JOIN information_schema.columns AS actual
          ON actual.table_schema = 'public'
         AND actual.table_name = required.table_name
         AND actual.column_name = required.column_name
        WHERE actual.column_name IS NULL
    ) THEN
        RAISE EXCEPTION
            'Required Lingap columns are missing. Apply the schema and database/lingap_stub.sql first.';
    END IF;

    IF to_regclass('public.uq_stubs_user_distribution') IS NULL THEN
        RAISE EXCEPTION
            'The unique claimant/distribution constraint is missing. Apply database/lingap_stub.sql first.';
    END IF;

    IF to_regprocedure('public.fn_distribution_report(date,date)') IS NULL
       OR to_regprocedure('public.fn_distribution_stub_log(date,date,integer,integer)') IS NULL THEN
        RAISE EXCEPTION
            'Relief report functions are missing. Apply database/lingap_stub.sql first.';
    END IF;

    IF EXISTS (
        SELECT 1 FROM public.users
        WHERE email LIKE 'demo-family-%@example.invalid'
    ) OR EXISTS (
        SELECT 1 FROM public.distributions
        WHERE title LIKE 'DEMO Relief Distribution %'
    ) THEN
        RAISE EXCEPTION
            'Demo seed rows already exist. Use a fresh/reset demo database; this script does not delete data.';
    END IF;

    SELECT coalesce(max(substring(code FROM '^SR-(\d+)$')::bigint), 0)
    INTO v_code_base
    FROM public.stubs
    WHERE code ~ '^SR-\d+$';

    IF v_code_base + 1000000::bigint > 99999999999999999::bigint THEN
        RAISE EXCEPTION
            'There is not enough room in stubs.code (varchar(20)) for one million more SR codes.';
    END IF;
END $$;

-- Fix the four-digit padding edge case before future admin-generated stubs.
-- Existing grants are retained by CREATE OR REPLACE.
CREATE OR REPLACE PROCEDURE public.sp_generate_stubs(
    IN p_distribution_id int,
    IN p_user_ids int[],
    INOUT p_created int)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
DECLARE
    v_base bigint;
BEGIN
    IF NOT EXISTS (SELECT 1 FROM distributions WHERE id = p_distribution_id) THEN
        RAISE EXCEPTION 'Distribution % not found', p_distribution_id;
    END IF;

    PERFORM pg_advisory_xact_lock(4201);

    SELECT coalesce(max(substring(code FROM '^SR-(\d+)$')::bigint), 0)
    INTO v_base
    FROM stubs
    WHERE code ~ '^SR-\d+$';

    WITH eligible AS (
        SELECT u.id
        FROM users AS u
        WHERE u.role = 'family_rep'
          AND u.status = 'approved'
          AND (p_user_ids IS NULL OR u.id = ANY (p_user_ids))
          AND NOT EXISTS (
              SELECT 1
              FROM stubs AS s
              WHERE s.user_id = u.id
                AND s.distribution_id = p_distribution_id
          )
    ),
    numbered AS (
        SELECT id, v_base + row_number() OVER (ORDER BY id) AS code_number
        FROM eligible
    )
    INSERT INTO stubs (user_id, distribution_id, code)
    SELECT id,
           p_distribution_id,
           'SR-' || lpad(code_number::text, greatest(4, length(code_number::text)), '0')
    FROM numbered;

    GET DIAGNOSTICS p_created = ROW_COUNT;
EXCEPTION
    WHEN unique_violation THEN
        RAISE EXCEPTION 'Stub numbers clashed, please try again';
END $$;

CREATE TEMP TABLE demo_user_map (
    seq integer PRIMARY KEY,
    user_id integer UNIQUE NOT NULL
);

WITH inserted_users AS (
    INSERT INTO public.users (fullname, email, password, address, phone, status, role)
    SELECT 'Demo Family Rep ' || lpad(g.n::text, 5, '0'),
           'demo-family-' || lpad(g.n::text, 5, '0') || '@example.invalid',
           '!demo-seed-disabled!',
           'Purok ' || ((g.n - 1) % 20 + 1)::text || ', Brgy. San Roque (demo)',
           '0999' || lpad(g.n::text, 7, '0'),
           'approved',
           'family_rep'
    FROM generate_series(1, 10000) AS g(n)
    RETURNING id, email
)
INSERT INTO pg_temp.demo_user_map (seq, user_id)
SELECT substring(email FROM 'demo-family-([0-9]+)@')::integer, id
FROM inserted_users;

CREATE TEMP TABLE demo_distribution_map (
    seq integer PRIMARY KEY,
    distribution_id integer UNIQUE NOT NULL
);

WITH inserted_distributions AS (
    INSERT INTO public.distributions (title, schedule, location)
    SELECT 'DEMO Relief Distribution ' || lpad(g.n::text, 3, '0'),
           current_date::timestamp - interval '100 days'
               + (g.n - 1) * interval '1 day' + interval '8 hours',
           'Brgy. San Roque, Purok ' || ((g.n - 1) % 20 + 1)::text
    FROM generate_series(1, 100) AS g(n)
    RETURNING id, title
)
INSERT INTO pg_temp.demo_distribution_map (seq, distribution_id)
SELECT substring(title FROM 'DEMO Relief Distribution ([0-9]+)')::integer, id
FROM inserted_distributions;

DO $$
BEGIN
    IF (SELECT count(*) FROM pg_temp.demo_user_map) <> 10000 THEN
        RAISE EXCEPTION 'Expected 10,000 synthetic users.';
    END IF;
    IF (SELECT count(*) FROM pg_temp.demo_distribution_map) <> 100 THEN
        RAISE EXCEPTION 'Expected 100 synthetic distributions.';
    END IF;
END $$;

-- One row per generated user/distribution pair: 10,000 x 100 = 1,000,000.
-- Codes start after the largest existing numeric SR code and grow past 4 digits.
WITH code_base AS (
    SELECT coalesce(max(substring(code FROM '^SR-(\d+)$')::bigint), 0) AS last_code
    FROM public.stubs
    WHERE code ~ '^SR-\d+$'
),
generated_pairs AS (
    SELECT um.user_id,
           dm.distribution_id,
           row_number() OVER (ORDER BY d.n, u.n)::bigint AS pair_no
    FROM generate_series(1, 10000) AS u(n)
    JOIN pg_temp.demo_user_map AS um ON um.seq = u.n
    CROSS JOIN generate_series(1, 100) AS d(n)
    JOIN pg_temp.demo_distribution_map AS dm ON dm.seq = d.n
),
seed_rows AS (
    SELECT p.user_id,
           p.distribution_id,
           b.last_code + p.pair_no AS code_number
    FROM generated_pairs AS p
    CROSS JOIN code_base AS b
)
INSERT INTO public.stubs (user_id, distribution_id, code)
SELECT user_id,
       distribution_id,
       'SR-' || lpad(
           code_number::text,
           greatest(4, length(code_number::text)),
           '0'
       )
FROM seed_rows;

-- Send 85% of each distribution through Lingap's existing send procedure.
DO $$
DECLARE
    dist record;
    sent_user_ids integer[];
    sent_count integer := 0;
BEGIN
    SELECT array_agg(user_id ORDER BY seq)
    INTO sent_user_ids
    FROM pg_temp.demo_user_map
    WHERE seq % 100 < 85;

    FOR dist IN
        SELECT distribution_id
        FROM pg_temp.demo_distribution_map
        ORDER BY seq
    LOOP
        CALL public.sp_send_stubs(dist.distribution_id, sent_user_ids, sent_count);
    END LOOP;
END $$;

-- Demo-only bulk claim: only sent, currently unclaimed stubs are eligible.
-- The existing trigger stamps claimed_at and the audit trigger records changes.
UPDATE public.stubs AS s
SET status = 'claimed'
FROM pg_temp.demo_user_map AS um
WHERE um.user_id = s.user_id
  AND s.distribution_id IN (
      SELECT distribution_id FROM pg_temp.demo_distribution_map
  )
  AND um.seq % 100 < 60
  AND s.sent_at IS NOT NULL
  AND s.status = 'unclaimed';

-- Fail and roll back the seed if counts or state relationships are incorrect.
DO $$
DECLARE
    v_total bigint;
    v_not_sent bigint;
    v_sent_not_claimed bigint;
    v_claimed bigint;
    v_missing_relationships bigint;
BEGIN
    SELECT count(*),
           count(*) FILTER (WHERE s.sent_at IS NULL AND s.status = 'unclaimed'),
           count(*) FILTER (WHERE s.sent_at IS NOT NULL AND s.status = 'unclaimed'),
           count(*) FILTER (
               WHERE s.status = 'claimed'
                 AND s.sent_at IS NOT NULL
                 AND s.claimed_at IS NOT NULL
           ),
           count(*) FILTER (WHERE u.id IS NULL OR d.id IS NULL)
    INTO v_total, v_not_sent, v_sent_not_claimed, v_claimed, v_missing_relationships
    FROM public.stubs AS s
    JOIN pg_temp.demo_user_map AS um ON um.user_id = s.user_id
    JOIN pg_temp.demo_distribution_map AS dm ON dm.distribution_id = s.distribution_id
    LEFT JOIN public.users AS u ON u.id = s.user_id
    LEFT JOIN public.distributions AS d ON d.id = s.distribution_id;

    IF v_total <> 1000000 THEN
        RAISE EXCEPTION 'Expected 1,000,000 stub rows; found %.', v_total;
    END IF;
    IF v_not_sent <> 150000 OR v_sent_not_claimed <> 250000 OR v_claimed <> 600000 THEN
        RAISE EXCEPTION
            'Unexpected status totals: not sent %, sent-not-claimed %, claimed %.',
            v_not_sent, v_sent_not_claimed, v_claimed;
    END IF;
    IF v_missing_relationships <> 0 THEN
        RAISE EXCEPTION 'Found % stub rows without a valid user/distribution.', v_missing_relationships;
    END IF;
END $$;

COMMIT;

-- Final presentation checks (the temporary ID maps remain for this session).
SELECT current_database() AS loaded_database,
       count(*) AS seeded_stub_rows,
       count(*) FILTER (WHERE s.sent_at IS NULL) AS generated_not_sent,
       count(*) FILTER (WHERE s.sent_at IS NOT NULL AND s.status = 'unclaimed') AS sent_not_claimed,
       count(*) FILTER (WHERE s.status = 'claimed') AS claimed
FROM public.stubs AS s
JOIN pg_temp.demo_user_map AS um ON um.user_id = s.user_id
JOIN pg_temp.demo_distribution_map AS dm ON dm.distribution_id = s.distribution_id;

SELECT *
FROM public.fn_distribution_report(current_date - 100, current_date);

SELECT *
FROM public.fn_distribution_stub_log(current_date - 100, current_date, 50, 0);
