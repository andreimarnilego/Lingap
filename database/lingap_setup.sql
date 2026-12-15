ALTER TABLE users
  ADD COLUMN IF NOT EXISTS profile_pic varchar(255),
  ADD COLUMN IF NOT EXISTS role       varchar(20) NOT NULL DEFAULT 'resident',
  ADD COLUMN IF NOT EXISTS created_at timestamptz NOT NULL DEFAULT now(),
  ADD COLUMN IF NOT EXISTS first_name varchar(100),
  ADD COLUMN IF NOT EXISTS middle_name varchar(100),
  ADD COLUMN IF NOT EXISTS last_name varchar(100),
  ADD COLUMN IF NOT EXISTS name_suffix varchar(30),
  ADD COLUMN IF NOT EXISTS date_of_birth date,
  ADD COLUMN IF NOT EXISTS birth_city varchar(100),
  ADD COLUMN IF NOT EXISTS birth_province varchar(100),
  ADD COLUMN IF NOT EXISTS sex_gender varchar(30),
  ADD COLUMN IF NOT EXISTS civil_status varchar(30),
  ADD COLUMN IF NOT EXISTS citizenship varchar(100),
  ADD COLUMN IF NOT EXISTS house_lot_unit varchar(120),
  ADD COLUMN IF NOT EXISTS block_building varchar(120),
  ADD COLUMN IF NOT EXISTS street_name varchar(120),
  ADD COLUMN IF NOT EXISTS purok_zone_sitio varchar(120),
  ADD COLUMN IF NOT EXISTS subdivision_village varchar(120),
  ADD COLUMN IF NOT EXISTS barangay varchar(100),
  ADD COLUMN IF NOT EXISTS city_municipality varchar(100),
  ADD COLUMN IF NOT EXISTS province varchar(100),
  ADD COLUMN IF NOT EXISTS moved_in date,
  ADD COLUMN IF NOT EXISTS residency_tenure varchar(30),
  ADD COLUMN IF NOT EXISTS household_head_landlord varchar(200);

ALTER TABLE users DROP CONSTRAINT IF EXISTS chk_users_role;
ALTER TABLE users ADD CONSTRAINT chk_users_role CHECK (role IN ('resident','family_rep','admin'));

DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'chk_users_sex_gender') THEN
        ALTER TABLE users ADD CONSTRAINT chk_users_sex_gender
            CHECK (sex_gender IS NULL OR sex_gender IN ('Male','Female','Other','Prefer not to say'));
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'chk_users_civil_status') THEN
        ALTER TABLE users ADD CONSTRAINT chk_users_civil_status
            CHECK (civil_status IS NULL OR civil_status IN ('Single','Married','Widowed','Separated','Divorced','Annulled'));
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'chk_users_residency_tenure') THEN
        ALTER TABLE users ADD CONSTRAINT chk_users_residency_tenure
            CHECK (residency_tenure IS NULL OR residency_tenure IN ('Homeowner','Tenant/Renter','Boarder','Living with relatives'));
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'chk_users_status') THEN
        ALTER TABLE users ADD CONSTRAINT chk_users_status CHECK (status IN ('pending','approved','denied'));
    END IF;
END $$;

CREATE TABLE IF NOT EXISTS resident_directory (
    resident_id serial PRIMARY KEY,
    user_id int UNIQUE REFERENCES users(id) ON DELETE SET NULL,
    fullname varchar(350) NOT NULL,
    first_name varchar(100),
    middle_name varchar(100),
    last_name varchar(100),
    name_suffix varchar(30),
    date_of_birth date,
    birth_city varchar(100),
    birth_province varchar(100),
    sex_gender varchar(30),
    civil_status varchar(30),
    citizenship varchar(100),
    house_lot_unit varchar(120),
    block_building varchar(120),
    street_name varchar(120),
    purok_zone_sitio varchar(120),
    subdivision_village varchar(120),
    barangay varchar(100),
    city_municipality varchar(100),
    province varchar(100),
    moved_in date,
    residency_tenure varchar(30),
    household_head_landlord varchar(200),
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT chk_resident_directory_sex_gender
        CHECK (sex_gender IS NULL OR sex_gender IN ('Male','Female','Other','Prefer not to say')),
    CONSTRAINT chk_resident_directory_civil_status
        CHECK (civil_status IS NULL OR civil_status IN ('Single','Married','Widowed','Separated','Divorced','Annulled')),
    CONSTRAINT chk_resident_directory_tenure
        CHECK (residency_tenure IS NULL OR residency_tenure IN ('Homeowner','Tenant/Renter','Boarder','Living with relatives'))
);

INSERT INTO resident_directory (
    user_id, fullname, first_name, middle_name, last_name, name_suffix, date_of_birth,
    birth_city, birth_province, sex_gender, civil_status, citizenship,
    house_lot_unit, block_building, street_name, purok_zone_sitio, subdivision_village,
    barangay, city_municipality, province, moved_in, residency_tenure, household_head_landlord
)
SELECT u.id, u.fullname, u.first_name, u.middle_name, u.last_name, u.name_suffix, u.date_of_birth,
       u.birth_city, u.birth_province, u.sex_gender, u.civil_status, u.citizenship,
       u.house_lot_unit, u.block_building, u.street_name, u.purok_zone_sitio, u.subdivision_village,
       u.barangay, u.city_municipality, u.province, u.moved_in, u.residency_tenure, u.household_head_landlord
FROM users u
WHERE u.role IN ('resident', 'family_rep')
ON CONFLICT (user_id) DO NOTHING;

CREATE INDEX IF NOT EXISTS idx_resident_directory_last_name
    ON resident_directory (lower(last_name) text_pattern_ops);

CREATE TABLE IF NOT EXISTS relief_types (
    type_id   serial PRIMARY KEY,
    type_name varchar(60) NOT NULL UNIQUE,
    unit      varchar(20) NOT NULL
);

CREATE TABLE IF NOT EXISTS relief_stock (                      -- inventory
    type_id    int PRIMARY KEY REFERENCES relief_types(type_id),
    stock_qty  int NOT NULL CHECK (stock_qty >= 0),
    updated_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS relief_events (                     -- the disaster / program being responded to
    event_id   serial PRIMARY KEY,
    event_name varchar(100) NOT NULL UNIQUE,
    started_on date NOT NULL
);

-- Transactional table: will hold 1,000,000+ rows
CREATE TABLE IF NOT EXISTS aid_requests (
    request_id     bigserial PRIMARY KEY,
    user_id        int NOT NULL REFERENCES users(id),
    type_id        int NOT NULL REFERENCES relief_types(type_id),
    event_id       int NOT NULL REFERENCES relief_events(event_id),
    household_size int NOT NULL CHECK (household_size BETWEEN 1 AND 30),
    details        varchar(255),
    quantity       int NOT NULL DEFAULT 1 CHECK (quantity > 0),
    status         varchar(15) NOT NULL DEFAULT 'Pending'
                   CHECK (status IN ('Pending','Approved','Distributed','Denied')),
    requested_at   timestamptz NOT NULL DEFAULT now(),
    processed_at   timestamptz,
    processed_by   int REFERENCES users(id),
    deny_reason    varchar(100)
);

CREATE TABLE IF NOT EXISTS emergency_requests (
    id          serial PRIMARY KEY,
    user_id     int NOT NULL REFERENCES users(id),
    need_type   varchar(50) NOT NULL,
    urgency     varchar(20) NOT NULL,
    description text NOT NULL,
    location    varchar(255) NOT NULL,
    contact     varchar(20) NOT NULL,
    status      varchar(20) NOT NULL DEFAULT 'pending',
    admin_note  text,
    created_at  timestamp NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS feedback (
    feedback_id bigserial PRIMARY KEY,
    user_id     int NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    category    varchar(100) NOT NULL,
    message     text NOT NULL,
    reply       text,
    created_at  timestamptz NOT NULL DEFAULT now()
);

ALTER TABLE feedback ADD COLUMN IF NOT EXISTS feedback_id bigserial;
ALTER TABLE feedback ADD COLUMN IF NOT EXISTS reply text;
ALTER TABLE feedback ALTER COLUMN reply TYPE text USING reply::text;
CREATE UNIQUE INDEX IF NOT EXISTS uq_feedback_feedback_id ON feedback (feedback_id);
CREATE INDEX IF NOT EXISTS idx_feedback_created_at ON feedback (created_at DESC, feedback_id DESC);

CREATE TABLE IF NOT EXISTS audit_log (
    audit_id   bigserial PRIMARY KEY,
    table_name text NOT NULL,
    action     text NOT NULL,
    record_id  text,
    old_data   jsonb,
    new_data   jsonb,
    changed_by text NOT NULL,
    changed_at timestamptz NOT NULL DEFAULT now()
);

-- ---------------------------------------------------------------------
-- 1. STARTER DATA  (small lookup rows only, safe to re-run)
-- ---------------------------------------------------------------------
INSERT INTO relief_types (type_name, unit) VALUES
 ('Food Pack','pack'), ('Drinking Water','gallon'), ('Hygiene Kit','kit'),
 ('Medical Assistance','set'), ('Shelter Kit','kit')
ON CONFLICT (type_name) DO NOTHING;

-- stock starts at 0; record donations on the admin Donations page to raise it
INSERT INTO relief_stock (type_id, stock_qty)
SELECT type_id, 0 FROM relief_types
ON CONFLICT (type_id) DO NOTHING;

INSERT INTO relief_events (event_name, started_on) VALUES
 ('Typhoon Relief 2024', '2024-09-20'), ('Taal Ashfall Response', '2025-01-12'),
 ('Flood Response 2025', '2025-08-03'), ('Fire Victims Assistance', '2025-11-15'),
 ('Monthly Community Pantry', '2026-01-05')
ON CONFLICT (event_name) DO NOTHING;

-- Admin account (login: admin@lingap.test / Admin@12345 -- change it!)
INSERT INTO users (fullname, email, password, address, phone, status, role)
VALUES ('Barangay Admin', 'admin@lingap.test', '$2y$10$caLzTOrnjUe.cEixkWwfEuQGjgr6AVTGuzeJFqFiylN.MEfTlnSIa',
        'Brgy. San Roque Hall, Sto. Tomas, Batangas', '09170000000', 'approved', 'admin')
ON CONFLICT (email) DO NOTHING;


-- ---------------------------------------------------------------------
-- 2. INDEXES
-- ---------------------------------------------------------------------
CREATE INDEX IF NOT EXISTS idx_users_fullname      ON users (lower(fullname) text_pattern_ops);   -- prefix search / sorting by name
CREATE INDEX IF NOT EXISTS idx_users_status_date   ON users (status, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_req_user            ON aid_requests (user_id);
CREATE INDEX IF NOT EXISTS idx_req_status_date     ON aid_requests (status, requested_at DESC);
CREATE INDEX IF NOT EXISTS idx_req_date            ON aid_requests (requested_at DESC);
CREATE INDEX IF NOT EXISTS idx_req_type            ON aid_requests (type_id);
CREATE INDEX IF NOT EXISTS idx_req_event           ON aid_requests (event_id);
CREATE INDEX IF NOT EXISTS idx_emergency_status_date ON emergency_requests (status, created_at DESC);
ANALYZE;

-- Proof (screenshot before/after creating idx_req_user):
--   EXPLAIN (ANALYZE, BUFFERS) SELECT * FROM aid_requests WHERE user_id = 100;

-- ---------------------------------------------------------------------
-- 3. FUNCTIONS (data retrieval)
-- ---------------------------------------------------------------------

-- Login lookup (the PHP app verifies the password hash with password_verify)
DROP FUNCTION IF EXISTS fn_get_user_for_login(text);
CREATE OR REPLACE FUNCTION fn_get_user_for_login(p_email text)
RETURNS TABLE (id int, fullname text, password text, role text, status text,
               deny_reason text, profile_pic text)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public AS $$
    SELECT u.id, u.fullname::text, u.password::text, u.role::text, u.status::text,
           u.deny_reason::text, u.profile_pic::text
    FROM users u WHERE u.email = lower(trim(p_email));
$$;

CREATE OR REPLACE FUNCTION fn_relief_types()
RETURNS TABLE (type_id int, type_name text, unit text, stock_qty int)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public AS $$
    SELECT t.type_id, t.type_name::text, t.unit::text, s.stock_qty
    FROM relief_types t JOIN relief_stock s USING (type_id) ORDER BY t.type_name;
$$;

CREATE OR REPLACE FUNCTION fn_relief_events()
RETURNS TABLE (event_id int, event_name text)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public AS $$
    SELECT event_id, event_name::text FROM relief_events ORDER BY started_on DESC;
$$;

-- Resident: only MY requests, filter by status, sort newest/oldest/status/type
CREATE OR REPLACE FUNCTION fn_my_requests(
    p_user_id int, p_status text DEFAULT NULL, p_sort text DEFAULT 'newest',
    p_limit int DEFAULT 10, p_offset int DEFAULT 0)
RETURNS TABLE (request_id bigint, type_name text, event_name text, household_size int,
               quantity int, status text, requested_at timestamptz,
               processed_at timestamptz, deny_reason text)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public AS $$
    SELECT cr.request_id, t.type_name::text, e.event_name::text, cr.household_size,
           cr.quantity, cr.status::text, cr.requested_at, cr.processed_at, cr.deny_reason::text
    FROM aid_requests cr
    JOIN relief_types t  ON t.type_id  = cr.type_id
    JOIN relief_events e ON e.event_id = cr.event_id
    WHERE cr.user_id = p_user_id
      AND (p_status IS NULL OR cr.status = p_status)
    ORDER BY CASE WHEN p_sort = 'oldest' THEN cr.requested_at END ASC,
             CASE WHEN p_sort = 'status' THEN cr.status END ASC,
             CASE WHEN p_sort = 'type'   THEN t.type_name END ASC,
             cr.requested_at DESC, cr.request_id DESC
    LIMIT least(greatest(p_limit,1),100) OFFSET greatest(p_offset,0);
$$;

-- Admin: search / filter / sort across ALL requests (dynamic SQL so the
-- ORDER BY can use the indexes even with 1,000,000+ rows)
CREATE OR REPLACE FUNCTION fn_search_requests(
    p_search text DEFAULT NULL, p_status text DEFAULT NULL,
    p_type_id int DEFAULT NULL, p_event_id int DEFAULT NULL,
    p_from date DEFAULT NULL,   p_to date DEFAULT NULL,
    p_sort_by text DEFAULT 'date',      -- date | status | type | name
    p_sort_dir text DEFAULT 'DESC',
    p_limit int DEFAULT 20, p_offset int DEFAULT 0)
RETURNS TABLE (request_id bigint, user_id int, resident_name text, address text,
               type_name text, event_name text, household_size int, quantity int,
               status text, requested_at timestamptz, processed_at timestamptz, deny_reason text)
LANGUAGE plpgsql STABLE SECURITY DEFINER SET search_path = public AS $$
DECLARE
    v_sort text := CASE lower(p_sort_by) WHEN 'status' THEN 'cr.status'
                        WHEN 'type' THEN 't.type_name' WHEN 'name' THEN 'u.fullname'
                        ELSE 'cr.requested_at' END;           -- whitelist
    v_dir  text := CASE WHEN upper(p_sort_dir) = 'ASC' THEN 'ASC' ELSE 'DESC' END;
BEGIN
    RETURN QUERY EXECUTE format($q$
        SELECT cr.request_id, cr.user_id, u.fullname::text, u.address::text,
               t.type_name::text, e.event_name::text, cr.household_size, cr.quantity,
               cr.status::text, cr.requested_at, cr.processed_at, cr.deny_reason::text
        FROM aid_requests cr
        JOIN users u         ON u.id = cr.user_id
        JOIN relief_types t  ON t.type_id = cr.type_id
        JOIN relief_events e ON e.event_id = cr.event_id
        WHERE ($1 IS NULL OR u.fullname ILIKE '%%' || $1 || '%%')
          AND ($2 IS NULL OR cr.status = $2)
          AND ($3 IS NULL OR cr.type_id = $3)
          AND ($4 IS NULL OR cr.event_id = $4)
          AND ($5 IS NULL OR cr.requested_at >= $5)
          AND ($6 IS NULL OR cr.requested_at <  $6 + 1)
        ORDER BY %s %s, cr.request_id DESC
        LIMIT $7 OFFSET $8
    $q$, v_sort, v_dir)
    USING nullif(trim(p_search),''), p_status, p_type_id, p_event_id, p_from, p_to,
          least(greatest(p_limit,1),100), greatest(p_offset,0);
END $$;

-- Admin: emergency assistance requests submitted from resident/emergency.php
CREATE OR REPLACE FUNCTION fn_admin_emergency_requests(
    p_search text DEFAULT NULL, p_status text DEFAULT NULL, p_urgency text DEFAULT NULL,
    p_from date DEFAULT NULL, p_to date DEFAULT NULL,
    p_sort_by text DEFAULT 'date', p_sort_dir text DEFAULT 'DESC',
    p_limit int DEFAULT 20, p_offset int DEFAULT 0)
RETURNS TABLE (
    request_id int, user_id int, resident_name text, need_type text, urgency text,
    description text, location text, contact text, status text, admin_note text,
    created_at timestamp, total_count bigint)
LANGUAGE plpgsql STABLE SECURITY DEFINER SET search_path = public AS $$
DECLARE
    v_sort text := CASE lower(p_sort_by)
        WHEN 'status' THEN 'lower(er.status)'
        WHEN 'urgency' THEN 'er.urgency'
        WHEN 'resident' THEN 'u.fullname'
        ELSE 'er.created_at'
    END;
    v_dir text := CASE WHEN upper(p_sort_dir) = 'ASC' THEN 'ASC' ELSE 'DESC' END;
BEGIN
    RETURN QUERY EXECUTE format($q$
        SELECT er.id, er.user_id, u.fullname::text, er.need_type::text, er.urgency::text,
               er.description::text, er.location::text, er.contact::text, er.status::text,
               er.admin_note::text, er.created_at, count(*) OVER ()
        FROM emergency_requests er
        JOIN users u ON u.id = er.user_id
        WHERE ($1 IS NULL OR u.fullname ILIKE '%%' || $1 || '%%'
               OR er.need_type ILIKE '%%' || $1 || '%%'
               OR er.description ILIKE '%%' || $1 || '%%'
               OR er.location ILIKE '%%' || $1 || '%%'
               OR er.contact ILIKE '%%' || $1 || '%%')
          AND ($2 IS NULL OR lower(er.status) = lower($2))
          AND ($3 IS NULL OR lower(er.urgency) = lower($3))
          AND ($4 IS NULL OR er.created_at >= $4)
          AND ($5 IS NULL OR er.created_at < $5 + 1)
        ORDER BY %s %s, er.id DESC
        LIMIT $6 OFFSET $7
    $q$, v_sort, v_dir)
    USING nullif(trim(p_search), ''), p_status, p_urgency, p_from, p_to,
          least(greatest(p_limit, 1), 100), greatest(p_offset, 0);
END $$;

-- Admin: resident accounts (approval queue), with total count for paging
DROP FUNCTION IF EXISTS fn_search_users(text, text, text, text, integer, integer);
CREATE FUNCTION fn_search_users(
    p_search text DEFAULT NULL, p_status text DEFAULT NULL,
    p_sort_by text DEFAULT 'date', p_sort_dir text DEFAULT 'DESC',
    p_limit int DEFAULT 20, p_offset int DEFAULT 0)
RETURNS TABLE (
    id int, fullname text, email text, address text, phone text, id_photo text, role text,
    status text, deny_reason text, created_at timestamptz,
    first_name text, middle_name text, last_name text, name_suffix text,
    date_of_birth date, birth_city text, birth_province text, sex_gender text,
    civil_status text, citizenship text, house_lot_unit text, block_building text,
    street_name text, purok_zone_sitio text, subdivision_village text, barangay text,
    city_municipality text, province text, moved_in date, residency_tenure text,
    household_head_landlord text, total_count bigint)
LANGUAGE plpgsql STABLE SECURITY DEFINER SET search_path = public AS $$
DECLARE
    v_sort text := CASE lower(p_sort_by) WHEN 'name' THEN 'u.fullname'
                        WHEN 'status' THEN 'u.status' ELSE 'u.created_at' END;
    v_dir  text := CASE WHEN upper(p_sort_dir) = 'ASC' THEN 'ASC' ELSE 'DESC' END;
BEGIN
    RETURN QUERY EXECUTE format($q$
        SELECT u.id, u.fullname::text, u.email::text, u.address::text, u.phone::text,
               u.id_photo::text, u.role::text, u.status::text, u.deny_reason::text, u.created_at,
               u.first_name::text, u.middle_name::text, u.last_name::text, u.name_suffix::text,
               u.date_of_birth, u.birth_city::text, u.birth_province::text, u.sex_gender::text,
               u.civil_status::text, u.citizenship::text, u.house_lot_unit::text, u.block_building::text,
               u.street_name::text, u.purok_zone_sitio::text, u.subdivision_village::text, u.barangay::text,
               u.city_municipality::text, u.province::text, u.moved_in, u.residency_tenure::text,
               u.household_head_landlord::text,
               count(*) OVER ()
        FROM users u
        WHERE u.role IN ('resident', 'family_rep')
          AND ($1 IS NULL OR u.fullname ILIKE '%%' || $1 || '%%')
          AND ($2 IS NULL OR u.status = $2)
        ORDER BY %s %s, u.id
        LIMIT $3 OFFSET $4
    $q$, v_sort, v_dir)
    USING nullif(trim(p_search),''), p_status, least(greatest(p_limit,1),100), greatest(p_offset,0);
END $$;

DROP FUNCTION IF EXISTS fn_resident_details(int);
CREATE FUNCTION fn_resident_details(p_resident_id int)
RETURNS TABLE (
    resident_id int, user_id int, fullname text, first_name text, middle_name text,
    last_name text, name_suffix text, date_of_birth date, birth_city text,
    birth_province text, sex_gender text, civil_status text, citizenship text,
    house_lot_unit text, block_building text, street_name text, purok_zone_sitio text,
    subdivision_village text, barangay text, city_municipality text, province text,
    moved_in date, residency_tenure text, household_head_landlord text)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public AS $$
    SELECT d.resident_id, d.user_id, d.fullname::text, d.first_name::text, d.middle_name::text,
           d.last_name::text, d.name_suffix::text, d.date_of_birth, d.birth_city::text,
           d.birth_province::text, d.sex_gender::text, d.civil_status::text,
           d.citizenship::text, d.house_lot_unit::text, d.block_building::text,
           d.street_name::text, d.purok_zone_sitio::text, d.subdivision_village::text,
           d.barangay::text, d.city_municipality::text, d.province::text, d.moved_in,
           d.residency_tenure::text, d.household_head_landlord::text
    FROM resident_directory d
    WHERE d.resident_id = p_resident_id;
$$;

CREATE OR REPLACE FUNCTION fn_search_residents(
    p_search text DEFAULT NULL, p_sort_by text DEFAULT 'name', p_sort_dir text DEFAULT 'ASC',
    p_limit int DEFAULT 20, p_offset int DEFAULT 0)
RETURNS TABLE (
    resident_id int, fullname text, first_name text, middle_name text, last_name text,
    name_suffix text, date_of_birth date, birth_city text, birth_province text,
    sex_gender text, civil_status text, citizenship text, house_lot_unit text,
    block_building text, street_name text, purok_zone_sitio text,
    subdivision_village text, barangay text, city_municipality text, province text,
    moved_in date, residency_tenure text, household_head_landlord text, total_count bigint)
LANGUAGE plpgsql STABLE SECURITY DEFINER SET search_path = public AS $$
DECLARE
    v_sort text := CASE lower(p_sort_by) WHEN 'date' THEN 'd.created_at' ELSE 'd.fullname' END;
    v_dir text := CASE WHEN upper(p_sort_dir) = 'DESC' THEN 'DESC' ELSE 'ASC' END;
BEGIN
    RETURN QUERY EXECUTE format($q$
        SELECT d.resident_id, d.fullname::text, d.first_name::text, d.middle_name::text,
               d.last_name::text, d.name_suffix::text, d.date_of_birth, d.birth_city::text,
               d.birth_province::text, d.sex_gender::text, d.civil_status::text,
               d.citizenship::text, d.house_lot_unit::text, d.block_building::text,
               d.street_name::text, d.purok_zone_sitio::text, d.subdivision_village::text,
               d.barangay::text, d.city_municipality::text, d.province::text, d.moved_in,
               d.residency_tenure::text, d.household_head_landlord::text, count(*) OVER ()
        FROM resident_directory d
        WHERE ($1 IS NULL OR d.fullname ILIKE '%%' || $1 || '%%')
        ORDER BY %s %s, d.resident_id
        LIMIT $2 OFFSET $3
    $q$, v_sort, v_dir)
    USING nullif(trim(p_search),''), least(greatest(p_limit,1),100), greatest(p_offset,0);
END $$;

-- Admin report
CREATE OR REPLACE FUNCTION fn_request_report(p_from date, p_to date)
RETURNS TABLE (type_name text, status text, total_requests bigint, total_quantity bigint)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public AS $$
    SELECT t.type_name::text, cr.status::text, count(*), sum(cr.quantity)::bigint
    FROM aid_requests cr JOIN relief_types t ON t.type_id = cr.type_id
    WHERE cr.requested_at >= p_from AND cr.requested_at < p_to + 1
    GROUP BY t.type_name, cr.status ORDER BY t.type_name, cr.status;
$$;

CREATE OR REPLACE FUNCTION fn_emergency_request_report(p_from date, p_to date)
RETURNS TABLE (need_type text, urgency text, status text, total_requests bigint)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public AS $$
    SELECT er.need_type::text, er.urgency::text, lower(er.status)::text, count(*)
    FROM emergency_requests er
    WHERE er.created_at >= p_from AND er.created_at < p_to + 1
    GROUP BY er.need_type, er.urgency, lower(er.status)
    ORDER BY er.need_type, er.urgency, lower(er.status);
$$;

CREATE OR REPLACE FUNCTION fn_admin_feedback(
    p_search text DEFAULT NULL, p_status text DEFAULT NULL,
    p_limit int DEFAULT 20, p_offset int DEFAULT 0)
RETURNS TABLE (
    feedback_id bigint, user_id int, resident_name text, category text,
    message text, reply text, created_at text, total_count bigint)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public AS $$
    SELECT f.feedback_id::bigint, f.user_id, u.fullname::text, f.category::text,
           f.message::text, f.reply::text, f.created_at::text, count(*) OVER ()
    FROM feedback f
    JOIN users u ON u.id = f.user_id
    WHERE (p_search IS NULL
           OR u.fullname ILIKE '%' || p_search || '%'
           OR f.category ILIKE '%' || p_search || '%'
           OR f.message ILIKE '%' || p_search || '%')
      AND (p_status IS NULL
           OR (p_status = 'pending' AND coalesce(trim(f.reply), '') = '')
           OR (p_status = 'replied' AND coalesce(trim(f.reply), '') <> ''))
    ORDER BY f.created_at DESC, f.feedback_id DESC
    LIMIT least(greatest(p_limit, 1), 100) OFFSET greatest(p_offset, 0);
$$;

-- ---------------------------------------------------------------------
-- 4. STORED PROCEDURES (C_UD). Do not COMMIT inside: the caller's
--    transaction keeps each CALL atomic.
-- ---------------------------------------------------------------------
CREATE OR REPLACE PROCEDURE sp_register_user(
    IN p_fullname text, IN p_email text, IN p_password_hash text, IN p_address text,
    IN p_phone text, IN p_id_photo text, INOUT p_user_id int)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
BEGIN
    IF coalesce(trim(p_fullname),'') = '' THEN RAISE EXCEPTION 'Full name is required'; END IF;
    IF p_email !~ '^[^@\s]+@[^@\s]+\.[^@\s]+$' THEN RAISE EXCEPTION 'Invalid email address'; END IF;
    IF coalesce(p_password_hash,'') = '' THEN RAISE EXCEPTION 'Password is required'; END IF;
    IF p_phone !~ '^[0-9+]{7,15}$' THEN RAISE EXCEPTION 'Invalid phone number'; END IF;

    INSERT INTO users (fullname, email, password, address, phone, id_photo, status, role)
    VALUES (trim(p_fullname), lower(trim(p_email)), p_password_hash, trim(p_address),
            p_phone, p_id_photo, 'pending', 'resident')
    RETURNING id INTO p_user_id;
EXCEPTION
    WHEN unique_violation THEN RAISE EXCEPTION 'Email is already registered';
END $$;

CREATE OR REPLACE PROCEDURE sp_update_profile(
    IN p_user_id int, IN p_fullname text, IN p_address text, IN p_phone text)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
BEGIN
    IF coalesce(trim(p_fullname),'') = '' THEN RAISE EXCEPTION 'Full name is required'; END IF;
    IF p_phone !~ '^[0-9+]{7,15}$' THEN RAISE EXCEPTION 'Invalid phone number'; END IF;
    UPDATE users SET fullname = trim(p_fullname), address = trim(p_address), phone = p_phone
     WHERE id = p_user_id;
    IF NOT FOUND THEN RAISE EXCEPTION 'User % not found', p_user_id; END IF;
END $$;

CREATE OR REPLACE PROCEDURE sp_review_user(
    IN p_user_id int, IN p_status text, IN p_deny_reason text)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
BEGIN
    IF p_status NOT IN ('approved','denied') THEN
        RAISE EXCEPTION 'Status must be approved or denied';
    END IF;
    UPDATE users
       SET status = p_status,
           deny_reason = CASE WHEN p_status = 'denied' THEN left(trim(p_deny_reason), 50) END
     WHERE id = p_user_id AND role IN ('resident', 'family_rep');
    IF NOT FOUND THEN RAISE EXCEPTION 'Resident account % not found', p_user_id; END IF;
END $$;

CREATE OR REPLACE PROCEDURE sp_reply_feedback(
    IN p_feedback_id bigint, IN p_reply text)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
BEGIN
    IF coalesce(trim(p_reply), '') = '' THEN
        RAISE EXCEPTION 'A reply is required';
    END IF;
    IF length(trim(p_reply)) > 2000 THEN
        RAISE EXCEPTION 'Reply is too long (2000 characters max)';
    END IF;

    UPDATE feedback
       SET reply = trim(p_reply)
     WHERE feedback_id = p_feedback_id;
    IF NOT FOUND THEN RAISE EXCEPTION 'Feedback % not found', p_feedback_id; END IF;
END $$;

CREATE OR REPLACE PROCEDURE sp_update_user_role(IN p_user_id int, IN p_role text)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
BEGIN
    IF p_role IS NULL OR p_role NOT IN ('resident', 'family_rep') THEN
        RAISE EXCEPTION 'Role must be resident or family_rep';
    END IF;
    UPDATE users
       SET role = p_role
     WHERE id = p_user_id
       AND status = 'approved'
       AND role IN ('resident', 'family_rep');
    IF NOT FOUND THEN
        RAISE EXCEPTION 'Approved resident account % not found', p_user_id;
    END IF;
END $$;

DROP PROCEDURE IF EXISTS sp_update_resident_details(int,text,text,text,text,date,text,text,text,text,text,text,text,text,text,text,text,text,text,date,text,text);
CREATE OR REPLACE PROCEDURE sp_save_resident_details(
    IN p_resident_id int, IN p_first_name text, IN p_middle_name text, IN p_last_name text,
    IN p_name_suffix text, IN p_date_of_birth date, IN p_birth_city text,
    IN p_birth_province text, IN p_sex_gender text, IN p_civil_status text,
    IN p_citizenship text, IN p_house_lot_unit text, IN p_block_building text,
    IN p_street_name text, IN p_purok_zone_sitio text, IN p_subdivision_village text,
    IN p_barangay text, IN p_city_municipality text, IN p_province text,
    IN p_moved_in date, IN p_residency_tenure text, IN p_household_head_landlord text)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
DECLARE
    v_fullname text;
    v_address text;
    v_user_id int;
BEGIN
    IF coalesce(trim(p_first_name), '') = '' OR coalesce(trim(p_last_name), '') = '' THEN
        RAISE EXCEPTION 'First name and last name are required';
    END IF;
    IF p_date_of_birth IS NULL OR p_date_of_birth > CURRENT_DATE THEN
        RAISE EXCEPTION 'Enter a valid date of birth';
    END IF;
    IF coalesce(trim(p_birth_city), '') = '' OR coalesce(trim(p_birth_province), '') = '' THEN
        RAISE EXCEPTION 'City and province of birth are required';
    END IF;
    IF p_sex_gender IS NULL OR p_sex_gender NOT IN ('Male','Female','Other','Prefer not to say') THEN
        RAISE EXCEPTION 'Select a valid sex or gender';
    END IF;
    IF p_civil_status IS NULL OR p_civil_status NOT IN ('Single','Married','Widowed','Separated','Divorced','Annulled') THEN
        RAISE EXCEPTION 'Select a valid civil status';
    END IF;
    IF coalesce(trim(p_citizenship), '') = '' THEN
        RAISE EXCEPTION 'Citizenship or nationality is required';
    END IF;
    IF coalesce(trim(p_house_lot_unit), '') = ''
       OR coalesce(trim(p_street_name), '') = ''
       OR coalesce(trim(p_barangay), '') = ''
       OR coalesce(trim(p_city_municipality), '') = ''
       OR coalesce(trim(p_province), '') = '' THEN
        RAISE EXCEPTION 'House or unit, street, barangay, city or municipality, and province are required';
    END IF;
    IF p_moved_in IS NULL OR p_moved_in > CURRENT_DATE THEN
        RAISE EXCEPTION 'Enter a valid month and year moved in';
    END IF;
    IF p_residency_tenure IS NULL OR p_residency_tenure NOT IN ('Homeowner','Tenant/Renter','Boarder','Living with relatives') THEN
        RAISE EXCEPTION 'Select a valid residency status';
    END IF;
    IF coalesce(trim(p_household_head_landlord), '') = '' THEN
        RAISE EXCEPTION 'Household head or landlord name is required';
    END IF;

    v_fullname := concat_ws(' ', trim(p_first_name), nullif(trim(coalesce(p_middle_name, '')), ''),
                            trim(p_last_name), nullif(trim(coalesce(p_name_suffix, '')), ''));
    v_address := concat_ws(', ', trim(p_house_lot_unit),
                           nullif(trim(coalesce(p_block_building, '')), ''),
                           trim(p_street_name),
                           nullif(trim(coalesce(p_purok_zone_sitio, '')), ''),
                           nullif(trim(coalesce(p_subdivision_village, '')), ''),
                           trim(p_barangay), trim(p_city_municipality), trim(p_province));

    IF p_resident_id IS NULL THEN
        INSERT INTO resident_directory (
            fullname, first_name, middle_name, last_name, name_suffix, date_of_birth,
            birth_city, birth_province, sex_gender, civil_status, citizenship,
            house_lot_unit, block_building, street_name, purok_zone_sitio, subdivision_village,
            barangay, city_municipality, province, moved_in, residency_tenure, household_head_landlord
        ) VALUES (
            v_fullname, trim(p_first_name), nullif(trim(coalesce(p_middle_name, '')), ''),
            trim(p_last_name), nullif(trim(coalesce(p_name_suffix, '')), ''), p_date_of_birth,
            trim(p_birth_city), trim(p_birth_province), p_sex_gender, p_civil_status,
            trim(p_citizenship), trim(p_house_lot_unit), nullif(trim(coalesce(p_block_building, '')), ''),
            trim(p_street_name), nullif(trim(coalesce(p_purok_zone_sitio, '')), ''),
            nullif(trim(coalesce(p_subdivision_village, '')), ''), trim(p_barangay),
            trim(p_city_municipality), trim(p_province), p_moved_in, p_residency_tenure,
            trim(p_household_head_landlord)
        );
    ELSE
        UPDATE resident_directory
           SET fullname = v_fullname,
               first_name = trim(p_first_name),
               middle_name = nullif(trim(coalesce(p_middle_name, '')), ''),
               last_name = trim(p_last_name),
               name_suffix = nullif(trim(coalesce(p_name_suffix, '')), ''),
               date_of_birth = p_date_of_birth,
               birth_city = trim(p_birth_city),
               birth_province = trim(p_birth_province),
               sex_gender = p_sex_gender,
               civil_status = p_civil_status,
               citizenship = trim(p_citizenship),
               house_lot_unit = trim(p_house_lot_unit),
               block_building = nullif(trim(coalesce(p_block_building, '')), ''),
               street_name = trim(p_street_name),
               purok_zone_sitio = nullif(trim(coalesce(p_purok_zone_sitio, '')), ''),
               subdivision_village = nullif(trim(coalesce(p_subdivision_village, '')), ''),
               barangay = trim(p_barangay),
               city_municipality = trim(p_city_municipality),
               province = trim(p_province),
               moved_in = p_moved_in,
               residency_tenure = p_residency_tenure,
               household_head_landlord = trim(p_household_head_landlord),
               updated_at = now()
         WHERE resident_id = p_resident_id
         RETURNING user_id INTO v_user_id;
        IF NOT FOUND THEN
            RAISE EXCEPTION 'Resident record % not found', p_resident_id;
        END IF;
        IF v_user_id IS NOT NULL THEN
            UPDATE users SET fullname = v_fullname, address = v_address WHERE id = v_user_id;
        END IF;
    END IF;
END $$;

CREATE OR REPLACE PROCEDURE sp_delete_user(IN p_user_id int)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
BEGIN
    DELETE FROM users WHERE id = p_user_id AND role IN ('resident', 'family_rep');
    IF NOT FOUND THEN RAISE EXCEPTION 'Resident account % not found', p_user_id; END IF;
EXCEPTION
    WHEN foreign_key_violation THEN
        RAISE EXCEPTION 'Cannot delete resident %: has aid requests on record', p_user_id;
END $$;

CREATE OR REPLACE PROCEDURE sp_create_aid_request(
    IN p_user_id int, IN p_type_id int, IN p_event_id int,
    IN p_household_size int, IN p_details text, INOUT p_request_id bigint)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
DECLARE v_status text;
BEGIN
    SELECT status INTO v_status FROM users WHERE id = p_user_id AND role IN ('resident', 'family_rep');
    IF NOT FOUND THEN RAISE EXCEPTION 'Resident account not found'; END IF;
    IF v_status <> 'approved' THEN
        RAISE EXCEPTION 'Your account must be approved before you can request aid';
    END IF;
    IF p_household_size IS NULL OR p_household_size NOT BETWEEN 1 AND 30 THEN
        RAISE EXCEPTION 'Household size must be between 1 and 30';
    END IF;
    IF EXISTS (SELECT 1 FROM aid_requests
                WHERE user_id = p_user_id AND type_id = p_type_id AND event_id = p_event_id
                  AND status IN ('Pending','Approved')) THEN
        RAISE EXCEPTION 'You already have an active request for this aid and event';
    END IF;

    INSERT INTO aid_requests (user_id, type_id, event_id, household_size, details)
    VALUES (p_user_id, p_type_id, p_event_id, p_household_size, left(trim(p_details),255))
    RETURNING request_id INTO p_request_id;          -- quantity/status set by trigger
EXCEPTION
    WHEN foreign_key_violation THEN RAISE EXCEPTION 'Invalid aid type or event';
END $$;

CREATE OR REPLACE PROCEDURE sp_update_request_status(
    IN p_request_id bigint, IN p_status text, IN p_admin_id int, IN p_deny_reason text)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
BEGIN
    UPDATE aid_requests
       SET status = p_status, processed_by = p_admin_id,
           deny_reason = CASE WHEN p_status = 'Denied' THEN left(trim(p_deny_reason),100) END
     WHERE request_id = p_request_id;
    IF NOT FOUND THEN RAISE EXCEPTION 'Request % not found', p_request_id; END IF;
EXCEPTION
    WHEN check_violation THEN
        RAISE EXCEPTION 'Status must be Pending, Approved, Distributed or Denied';
END $$;

CREATE OR REPLACE PROCEDURE sp_update_emergency_request(
    IN p_request_id int, IN p_status text, IN p_admin_note text)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
DECLARE
    v_current_status text;
    v_status text := lower(trim(coalesce(p_status, '')));
BEGIN
    IF v_status NOT IN ('pending', 'in progress', 'resolved') THEN
        RAISE EXCEPTION 'Status must be Pending, In Progress or Resolved';
    END IF;
    IF length(trim(coalesce(p_admin_note, ''))) > 2000 THEN
        RAISE EXCEPTION 'Barangay note is too long (2000 characters max)';
    END IF;

    SELECT lower(status) INTO v_current_status
      FROM emergency_requests
     WHERE id = p_request_id
     FOR UPDATE;
    IF NOT FOUND THEN RAISE EXCEPTION 'Emergency request % not found', p_request_id; END IF;
    IF v_current_status NOT IN ('pending', 'in progress', 'resolved') THEN
        RAISE EXCEPTION 'Emergency request has an unsupported status';
    END IF;
    IF v_current_status = 'resolved' AND v_status <> 'resolved' THEN
        RAISE EXCEPTION 'A resolved emergency request cannot be reopened';
    END IF;
    IF v_current_status = 'in progress' AND v_status = 'pending' THEN
        RAISE EXCEPTION 'An in-progress emergency request cannot return to pending';
    END IF;

    UPDATE emergency_requests
       SET status = v_status, admin_note = nullif(trim(p_admin_note), '')
     WHERE id = p_request_id;
END $$;

CREATE OR REPLACE PROCEDURE sp_cancel_request(IN p_request_id bigint, IN p_user_id int)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
BEGIN
    DELETE FROM aid_requests
     WHERE request_id = p_request_id AND user_id = p_user_id AND status = 'Pending';
    IF NOT FOUND THEN
        RAISE EXCEPTION 'Request not found, not yours, or already being processed';
    END IF;
END $$;

CREATE OR REPLACE PROCEDURE sp_restock(IN p_type_id int, IN p_qty int)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
BEGIN
    IF p_qty IS NULL OR p_qty <= 0 THEN RAISE EXCEPTION 'Quantity must be positive'; END IF;
    UPDATE relief_stock SET stock_qty = stock_qty + p_qty, updated_at = now()
     WHERE type_id = p_type_id;
    IF NOT FOUND THEN RAISE EXCEPTION 'Relief type % not found', p_type_id; END IF;
END $$;

-- ---------------------------------------------------------------------
-- 6. TRIGGERS
-- ---------------------------------------------------------------------

-- 6a. Audit log (password hashes are stripped from the logged JSON)
CREATE OR REPLACE FUNCTION trg_fn_audit() RETURNS trigger
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
DECLARE v_key text := TG_ARGV[0];
BEGIN
    IF TG_OP = 'INSERT' THEN
        INSERT INTO audit_log (table_name, action, record_id, new_data, changed_by)
        VALUES (TG_TABLE_NAME, 'INSERT', to_jsonb(NEW)->>v_key, to_jsonb(NEW) - 'password', session_user);
        RETURN NEW;
    ELSIF TG_OP = 'UPDATE' THEN
        INSERT INTO audit_log (table_name, action, record_id, old_data, new_data, changed_by)
        VALUES (TG_TABLE_NAME, 'UPDATE', to_jsonb(NEW)->>v_key,
                to_jsonb(OLD) - 'password', to_jsonb(NEW) - 'password', session_user);
        RETURN NEW;
    ELSE
        INSERT INTO audit_log (table_name, action, record_id, old_data, changed_by)
        VALUES (TG_TABLE_NAME, 'DELETE', to_jsonb(OLD)->>v_key, to_jsonb(OLD) - 'password', session_user);
        RETURN OLD;
    END IF;
END $$;

DROP TRIGGER IF EXISTS trg_audit_users ON users;
CREATE TRIGGER trg_audit_users     AFTER INSERT OR UPDATE OR DELETE ON users
    FOR EACH ROW EXECUTE FUNCTION trg_fn_audit('id');
DROP TRIGGER IF EXISTS trg_audit_resident_directory ON resident_directory;
CREATE TRIGGER trg_audit_resident_directory AFTER INSERT OR UPDATE OR DELETE ON resident_directory
    FOR EACH ROW EXECUTE FUNCTION trg_fn_audit('resident_id');
DROP TRIGGER IF EXISTS trg_audit_requests ON aid_requests;
CREATE TRIGGER trg_audit_requests  AFTER INSERT OR UPDATE OR DELETE ON aid_requests
    FOR EACH ROW EXECUTE FUNCTION trg_fn_audit('request_id');
DROP TRIGGER IF EXISTS trg_audit_emergency_requests ON emergency_requests;
CREATE TRIGGER trg_audit_emergency_requests AFTER INSERT OR UPDATE OR DELETE ON emergency_requests
    FOR EACH ROW EXECUTE FUNCTION trg_fn_audit('id');
DROP TRIGGER IF EXISTS trg_audit_stock ON relief_stock;
CREATE TRIGGER trg_audit_stock     AFTER UPDATE ON relief_stock
    FOR EACH ROW EXECUTE FUNCTION trg_fn_audit('type_id');

-- 6b. Users: a denial needs a reason; approval clears it
CREATE OR REPLACE FUNCTION trg_fn_users_rules() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
    IF NEW.status IS DISTINCT FROM OLD.status THEN
        IF NEW.status = 'denied' AND coalesce(trim(NEW.deny_reason),'') = '' THEN
            RAISE EXCEPTION 'A reason is required when denying an account';
        END IF;
        IF NEW.status = 'approved' THEN NEW.deny_reason := NULL; END IF;
    END IF;
    RETURN NEW;
END $$;

DROP TRIGGER IF EXISTS trg_users_rules ON users;
CREATE TRIGGER trg_users_rules BEFORE UPDATE ON users
    FOR EACH ROW EXECUTE FUNCTION trg_fn_users_rules();

-- 6c. Requests: auto quantity (1 pack per 4 members), legal status flow,
--     and automatic stock deduction when aid is Distributed
CREATE OR REPLACE FUNCTION trg_fn_request_rules() RETURNS trigger
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
BEGIN
    IF TG_OP = 'INSERT' THEN
        NEW.status       := 'Pending';
        NEW.requested_at := now();
        NEW.quantity     := greatest(1, ceil(NEW.household_size / 4.0))::int;
        NEW.processed_at := NULL;  NEW.processed_by := NULL;
        RETURN NEW;
    END IF;

    IF NEW.status IS DISTINCT FROM OLD.status THEN
        IF OLD.status IN ('Distributed','Denied') THEN
            RAISE EXCEPTION 'Request % is already % and cannot be changed', OLD.request_id, OLD.status;
        ELSIF OLD.status = 'Pending' AND NEW.status NOT IN ('Approved','Denied') THEN
            RAISE EXCEPTION 'A pending request can only be approved or denied';
        ELSIF OLD.status = 'Approved' AND NEW.status NOT IN ('Distributed','Denied') THEN
            RAISE EXCEPTION 'An approved request can only be distributed or denied';
        END IF;
        IF NEW.status = 'Denied' AND coalesce(trim(NEW.deny_reason),'') = '' THEN
            RAISE EXCEPTION 'A reason is required when denying a request';
        END IF;

        NEW.processed_at := now();

        IF NEW.status = 'Distributed' THEN              -- inventory adjustment
            UPDATE relief_stock SET stock_qty = stock_qty - NEW.quantity, updated_at = now()
             WHERE type_id = NEW.type_id AND stock_qty >= NEW.quantity;
            IF NOT FOUND THEN
                RAISE EXCEPTION 'Insufficient stock to distribute this request';
            END IF;
        END IF;
    END IF;
    RETURN NEW;
END $$;

DROP TRIGGER IF EXISTS trg_request_rules ON aid_requests;
CREATE TRIGGER trg_request_rules BEFORE INSERT OR UPDATE ON aid_requests
    FOR EACH ROW EXECUTE FUNCTION trg_fn_request_rules();

-- ---------------------------------------------------------------------
-- 5. ROLES, GRANT, REVOKE  (no direct table access for anyone)
-- ---------------------------------------------------------------------
REVOKE ALL ON ALL TABLES    IN SCHEMA public FROM PUBLIC;
REVOKE ALL ON ALL SEQUENCES IN SCHEMA public FROM PUBLIC;
REVOKE EXECUTE ON ALL FUNCTIONS  IN SCHEMA public FROM PUBLIC;
REVOKE EXECUTE ON ALL PROCEDURES IN SCHEMA public FROM PUBLIC;
ALTER DEFAULT PRIVILEGES IN SCHEMA public REVOKE EXECUTE ON ROUTINES FROM PUBLIC;

-- Roles are created only if they do not exist yet (roles are shared by the whole
-- PostgreSQL server). An existing role keeps its current password.
DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'role_guest') THEN
        CREATE ROLE role_guest NOLOGIN;      -- not logged in: register + login only
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'role_resident') THEN
        CREATE ROLE role_resident NOLOGIN;   -- residents
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'role_admin') THEN
        CREATE ROLE role_admin NOLOGIN;      -- barangay staff
    END IF;

    -- Login roles the PHP app connects with (CHANGE THE PASSWORDS)
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'app_guest') THEN
        CREATE ROLE app_guest LOGIN PASSWORD 'ChangeMe_Guest1' IN ROLE role_guest;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'app_resident') THEN
        CREATE ROLE app_resident LOGIN PASSWORD 'ChangeMe_Resident1' IN ROLE role_resident;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'app_admin') THEN
        CREATE ROLE app_admin LOGIN PASSWORD 'ChangeMe_Admin1' IN ROLE role_admin;
    END IF;
END $$;

GRANT USAGE ON SCHEMA public TO role_guest, role_resident, role_admin;

-- Guest
GRANT EXECUTE ON FUNCTION  fn_get_user_for_login(text) TO role_guest;
GRANT EXECUTE ON PROCEDURE sp_register_user(text,text,text,text,text,text,int) TO role_guest;

-- Resident
GRANT EXECUTE ON FUNCTION  fn_relief_types()  TO role_resident;
GRANT EXECUTE ON FUNCTION  fn_relief_events() TO role_resident;
GRANT EXECUTE ON FUNCTION  fn_my_requests(int,text,text,int,int) TO role_resident;
GRANT EXECUTE ON PROCEDURE sp_create_aid_request(int,int,int,int,text,bigint) TO role_resident;
GRANT EXECUTE ON PROCEDURE sp_cancel_request(bigint,int)                      TO role_resident;
GRANT EXECUTE ON PROCEDURE sp_update_profile(int,text,text,text)              TO role_resident;

-- Admin (inherits resident + guest)
GRANT role_resident TO role_admin;
GRANT EXECUTE ON FUNCTION  fn_search_requests(text,text,int,int,date,date,text,text,int,int) TO role_admin;
REVOKE ALL ON FUNCTION fn_admin_emergency_requests(text,text,text,date,date,text,text,int,int) FROM PUBLIC;
GRANT EXECUTE ON FUNCTION fn_admin_emergency_requests(text,text,text,date,date,text,text,int,int) TO role_admin;
GRANT EXECUTE ON FUNCTION  fn_search_users(text,text,text,text,int,int)                      TO role_admin;
GRANT EXECUTE ON FUNCTION  fn_search_residents(text,text,text,int,int)                      TO role_admin;
GRANT EXECUTE ON FUNCTION  fn_resident_details(int)                                          TO role_admin;
GRANT EXECUTE ON FUNCTION  fn_request_report(date,date)                                      TO role_admin;
REVOKE ALL ON FUNCTION fn_emergency_request_report(date,date) FROM PUBLIC;
GRANT EXECUTE ON FUNCTION fn_emergency_request_report(date,date) TO role_admin;
REVOKE ALL ON FUNCTION fn_admin_feedback(text,text,int,int) FROM PUBLIC;
GRANT EXECUTE ON FUNCTION fn_admin_feedback(text,text,int,int) TO role_admin;
REVOKE ALL ON PROCEDURE sp_reply_feedback(bigint,text) FROM PUBLIC;
GRANT EXECUTE ON PROCEDURE sp_reply_feedback(bigint,text) TO role_admin;
GRANT EXECUTE ON PROCEDURE sp_update_request_status(bigint,text,int,text) TO role_admin;
REVOKE ALL ON PROCEDURE sp_update_emergency_request(int,text,text) FROM PUBLIC;
GRANT EXECUTE ON PROCEDURE sp_update_emergency_request(int,text,text) TO role_admin;
GRANT EXECUTE ON PROCEDURE sp_review_user(int,text,text)                  TO role_admin;
GRANT EXECUTE ON PROCEDURE sp_update_user_role(int,text)                  TO role_admin;
GRANT EXECUTE ON PROCEDURE sp_save_resident_details(int,text,text,text,text,date,text,text,text,text,text,text,text,text,text,text,text,text,text,date,text,text) TO role_admin;
GRANT EXECUTE ON PROCEDURE sp_delete_user(int)                            TO role_admin;
GRANT EXECUTE ON PROCEDURE sp_restock(int,int)                            TO role_admin;
GRANT SELECT ON audit_log TO role_admin;

-- More REVOKEs: only our roles may connect or create objects
REVOKE CREATE ON SCHEMA public FROM PUBLIC;
DO $$
BEGIN   -- applies to the CURRENT database, so the script is safe on lingap_db or lingap_test
    EXECUTE format('REVOKE ALL ON DATABASE %I FROM PUBLIC', current_database());
    EXECUTE format('GRANT CONNECT ON DATABASE %I TO role_guest, role_resident, role_admin', current_database());
END $$;

-- Admin dashboard statistics (fast: small counts + one index-backed count)
CREATE OR REPLACE FUNCTION fn_admin_stats()
RETURNS TABLE (residents bigint, pending_accounts bigint, pending_requests bigint, stock_units bigint)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public AS $$
    SELECT (SELECT count(*) FROM users WHERE role IN ('resident', 'family_rep') AND status = 'approved'),
           (SELECT count(*) FROM users WHERE role IN ('resident', 'family_rep') AND status = 'pending'),
           (SELECT count(*) FROM emergency_requests WHERE lower(status) = 'pending'),
           (SELECT coalesce(sum(stock_qty), 0) FROM relief_stock)::bigint;
$$;
REVOKE EXECUTE ON FUNCTION fn_admin_stats() FROM PUBLIC;
GRANT  EXECUTE ON FUNCTION fn_admin_stats() TO role_admin;

-- =====================================================================
-- DONATIONS patch for Lingap (table is named relief_donations so it cannot clash with an existing 'donations' table)  (run once on the same database as lingap_db.sql)
-- Adds: donations table, trigger that raises relief stock, retrieval
-- functions, a create procedure, and admin-only grants.
-- =====================================================================

CREATE TABLE IF NOT EXISTS relief_donations (
    donation_id bigserial PRIMARY KEY,
    donor_name  varchar(100) NOT NULL,
    type_id     int NOT NULL REFERENCES relief_types(type_id),
    quantity    int NOT NULL CHECK (quantity > 0),
    notes       varchar(255),
    received_by int REFERENCES users(id),
    received_at timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX IF NOT EXISTS idx_relief_donations_date ON relief_donations (received_at DESC);
CREATE INDEX IF NOT EXISTS idx_relief_donations_type ON relief_donations (type_id);

-- Trigger: every donation automatically increases the relief inventory
CREATE OR REPLACE FUNCTION trg_fn_donation_stock() RETURNS trigger
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
BEGIN
    UPDATE relief_stock
       SET stock_qty = stock_qty + NEW.quantity, updated_at = now()
     WHERE type_id = NEW.type_id;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'No inventory row for aid type %', NEW.type_id;
    END IF;
    RETURN NEW;
END $$;

DROP TRIGGER IF EXISTS trg_donation_stock ON relief_donations;
CREATE TRIGGER trg_donation_stock AFTER INSERT ON relief_donations
    FOR EACH ROW EXECUTE FUNCTION trg_fn_donation_stock();

DROP TRIGGER IF EXISTS trg_audit_donations ON relief_donations;
CREATE TRIGGER trg_audit_donations AFTER INSERT OR UPDATE OR DELETE ON relief_donations
    FOR EACH ROW EXECUTE FUNCTION trg_fn_audit('donation_id');

-- Procedure: record a donation (validation + friendly errors)
CREATE OR REPLACE PROCEDURE sp_add_donation(
    IN p_donor text, IN p_type_id int, IN p_qty int, IN p_notes text,
    IN p_admin_id int, INOUT p_donation_id bigint)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
BEGIN
    IF coalesce(trim(p_donor),'') = '' THEN RAISE EXCEPTION 'Donor name is required'; END IF;
    IF p_qty IS NULL OR p_qty < 1 OR p_qty > 100000 THEN
        RAISE EXCEPTION 'Quantity must be between 1 and 100,000';
    END IF;
    INSERT INTO relief_donations (donor_name, type_id, quantity, notes, received_by)
    VALUES (trim(p_donor), p_type_id, p_qty, left(trim(p_notes),255), p_admin_id)
    RETURNING donation_id INTO p_donation_id;
EXCEPTION
    WHEN foreign_key_violation THEN RAISE EXCEPTION 'Invalid aid type';
END $$;

-- Function: donation list with search / filter, paginated
CREATE OR REPLACE FUNCTION fn_list_donations(
    p_search text DEFAULT NULL, p_type_id int DEFAULT NULL,
    p_from date DEFAULT NULL,   p_to date DEFAULT NULL,
    p_limit int DEFAULT 15,     p_offset int DEFAULT 0)
RETURNS TABLE (donation_id bigint, donor_name text, type_name text, unit text,
               quantity int, notes text, received_by_name text, received_at timestamptz)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public AS $$
    SELECT d.donation_id, d.donor_name::text, t.type_name::text, t.unit::text,
           d.quantity, d.notes::text, u.fullname::text, d.received_at
    FROM relief_donations d
    JOIN relief_types t ON t.type_id = d.type_id
    LEFT JOIN users u   ON u.id = d.received_by
    WHERE (p_search  IS NULL OR d.donor_name ILIKE '%' || p_search || '%')
      AND (p_type_id IS NULL OR d.type_id = p_type_id)
      AND (p_from    IS NULL OR d.received_at >= p_from)
      AND (p_to      IS NULL OR d.received_at <  p_to + 1)
    ORDER BY d.received_at DESC, d.donation_id DESC
    LIMIT least(greatest(p_limit,1),100) OFFSET greatest(p_offset,0);
$$;

-- Function: donation report per aid type
CREATE OR REPLACE FUNCTION fn_donation_report(p_from date, p_to date)
RETURNS TABLE (type_name text, unit text, donations bigint, total_quantity bigint)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public AS $$
    SELECT t.type_name::text, t.unit::text, count(d.donation_id), coalesce(sum(d.quantity),0)::bigint
    FROM relief_types t
    LEFT JOIN relief_donations d ON d.type_id = t.type_id
         AND d.received_at >= p_from AND d.received_at < p_to + 1
    GROUP BY t.type_id, t.type_name, t.unit
    ORDER BY t.type_name;
$$;

-- Admin only
REVOKE EXECUTE ON PROCEDURE sp_add_donation(text,int,int,text,int,bigint) FROM PUBLIC;
REVOKE EXECUTE ON FUNCTION  fn_list_donations(text,int,date,date,int,int) FROM PUBLIC;
REVOKE EXECUTE ON FUNCTION  fn_donation_report(date,date)                 FROM PUBLIC;
GRANT  EXECUTE ON PROCEDURE sp_add_donation(text,int,int,text,int,bigint) TO role_admin;
GRANT  EXECUTE ON FUNCTION  fn_list_donations(text,int,date,date,int,int) TO role_admin;
GRANT  EXECUTE ON FUNCTION  fn_donation_report(date,date)                 TO role_admin;

-- ---------------------------------------------------------------------
-- DONE. Next steps
--   1. Put the same app_* passwords in shared/config.local.php
--   2. Log in at auth/login.php with admin@lingap.test / Admin@12345
--   3. Admin > Donations: record donations to fill the inventory
-- ---------------------------------------------------------------------
