-- =====================================================================
-- LINGAP  -  ALL DONATION CHANGES IN ONE SCRIPT           PostgreSQL 14+
--
-- Paste the WHOLE file into a Query Tool on lingap_db (connected as postgres)
-- and run it once with F5 (do not highlight part of it). It is safe to run again.
--
-- Part A  Physical / recorded donations: relief_donations table, trigger that
--         raises the relief inventory, admin procedure + functions.
-- Part B  Website donations: the team's donations + donation_items tables
--         (created only if missing), admin review columns, triggers,
--         functions and procedures (submit, accept/decline, receive into
--         the inventory) and the public thank-you lookup.
--
-- REQUIREMENT: database/lingap_setup.sql must have been run before
-- (it creates users, relief_types, relief_stock, the audit trigger function
-- and the roles). This script checks that and stops with a clear message.
-- =====================================================================

-- ---------- check the requirements ----------
DO $$
BEGIN
    IF to_regclass('public.users') IS NULL
       OR to_regclass('public.relief_types') IS NULL
       OR to_regclass('public.relief_stock') IS NULL THEN
        RAISE EXCEPTION 'Run database/lingap_setup.sql first: users, relief_types or relief_stock is missing.';
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_proc WHERE proname = 'trg_fn_audit') THEN
        RAISE EXCEPTION 'Run database/lingap_setup.sql first: the audit trigger function is missing.';
    END IF;
    IF (SELECT count(*) FROM pg_roles WHERE rolname IN ('role_guest','role_resident','role_admin')) < 3 THEN
        RAISE EXCEPTION 'Run database/lingap_setup.sql first: the roles role_guest, role_resident and role_admin are missing.';
    END IF;
END $$;

-- =====================================================================
-- PART A  -  RECORDED DONATIONS AND INVENTORY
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

-- =====================================================================
-- PART B  -  WEBSITE DONATIONS
-- =====================================================================

-- Guard: the old test table from the earlier donations.sql has other columns
DO $$
BEGIN
    IF EXISTS (SELECT 1 FROM information_schema.columns
                WHERE table_schema = 'public' AND table_name = 'donations' AND column_name = 'received_at')
       AND NOT EXISTS (SELECT 1 FROM information_schema.columns
                WHERE table_schema = 'public' AND table_name = 'donations' AND column_name = 'donor_type') THEN
        RAISE EXCEPTION 'An old test table "donations" exists (from the earlier donations.sql). Run DROP TABLE donations; first, then run this script again.';
    END IF;
END $$;

CREATE TABLE IF NOT EXISTS donations (
    id               serial PRIMARY KEY,
    donor_name       varchar(100) NOT NULL,
    donor_type       varchar(20)  NOT NULL,
    organization     varchar(150),
    email            varchar(100) NOT NULL,
    phone            varchar(20)  NOT NULL,
    note             text,
    method           varchar(20)  NOT NULL,
    dropoff_location varchar(150),
    pickup_address   varchar(255),
    preferred_date   date         NOT NULL,
    preferred_time   varchar(20)  NOT NULL,
    status           varchar(20)  DEFAULT 'pending',
    created_at       timestamp    DEFAULT now()
);

CREATE TABLE IF NOT EXISTS donation_items (
    id             serial PRIMARY KEY,
    donation_id    int REFERENCES donations(id) ON DELETE CASCADE,
    category       varchar(30) NOT NULL,
    sub_categories varchar(255),
    quantity       int         NOT NULL,
    unit           varchar(20) NOT NULL,
    details        text
);

-- admin review columns (added to the team's table, nothing removed)
ALTER TABLE donations
    ADD COLUMN IF NOT EXISTS admin_note   text,
    ADD COLUMN IF NOT EXISTS processed_at timestamptz,
    ADD COLUMN IF NOT EXISTS processed_by int REFERENCES users(id);

-- link: which inventory records came from which website donation
ALTER TABLE relief_donations
    ADD COLUMN IF NOT EXISTS source_donation_id int REFERENCES donations(id) ON DELETE SET NULL;

DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'chk_donations_status') THEN
        ALTER TABLE donations ADD CONSTRAINT chk_donations_status
            CHECK (status IN ('pending','accepted','declined','received'));
    END IF;
END $$;

CREATE INDEX IF NOT EXISTS idx_donations_status_date ON donations (status, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_donation_items_donation ON donation_items (donation_id);

-- ---------- triggers ----------
CREATE OR REPLACE FUNCTION trg_fn_donation_rules() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
    IF NEW.status IS DISTINCT FROM OLD.status THEN
        IF OLD.status IN ('received','declined') THEN
            RAISE EXCEPTION 'Donation #% is already % and cannot be changed', OLD.id, OLD.status;
        ELSIF OLD.status = 'pending' AND NEW.status NOT IN ('accepted','declined') THEN
            RAISE EXCEPTION 'A pending donation can only be accepted or declined';
        ELSIF OLD.status = 'accepted' AND NEW.status NOT IN ('received','declined') THEN
            RAISE EXCEPTION 'An accepted donation can only be received or declined';
        END IF;
    END IF;
    RETURN NEW;
END $$;

DROP TRIGGER IF EXISTS trg_donation_rules ON donations;
CREATE TRIGGER trg_donation_rules BEFORE UPDATE ON donations
    FOR EACH ROW EXECUTE FUNCTION trg_fn_donation_rules();

DROP TRIGGER IF EXISTS trg_audit_donation_offers ON donations;
CREATE TRIGGER trg_audit_donation_offers AFTER INSERT OR UPDATE OR DELETE ON donations
    FOR EACH ROW EXECUTE FUNCTION trg_fn_audit('id');

-- ---------- functions ----------
CREATE OR REPLACE FUNCTION fn_list_donation_offers(
    p_status text DEFAULT NULL, p_search text DEFAULT NULL,
    p_limit int DEFAULT 10, p_offset int DEFAULT 0)
RETURNS TABLE (id int, donor_name text, donor_type text, organization text, email text,
               phone text, method text, dropoff_location text, pickup_address text,
               preferred_date date, preferred_time text, status text, created_at timestamp,
               item_count bigint, total_qty bigint, total_count bigint)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public AS $$
    SELECT d.id, d.donor_name::text, d.donor_type::text, d.organization::text, d.email::text,
           d.phone::text, d.method::text, d.dropoff_location::text, d.pickup_address::text,
           d.preferred_date, d.preferred_time::text, d.status::text, d.created_at,
           coalesce(i.cnt, 0), coalesce(i.qty, 0), count(*) OVER ()
    FROM donations d
    LEFT JOIN (SELECT di.donation_id, count(*) AS cnt, sum(di.quantity)::bigint AS qty
                 FROM donation_items di GROUP BY di.donation_id) i ON i.donation_id = d.id
    WHERE (p_status IS NULL OR d.status = p_status)
      AND (p_search IS NULL OR d.donor_name ILIKE '%' || p_search || '%'
                            OR d.organization ILIKE '%' || p_search || '%')
    ORDER BY d.created_at DESC, d.id DESC
    LIMIT least(greatest(p_limit,1),100) OFFSET greatest(p_offset,0);
$$;

CREATE OR REPLACE FUNCTION fn_get_donation_offer(p_id int)
RETURNS TABLE (id int, donor_name text, donor_type text, organization text, email text,
               phone text, note text, method text, dropoff_location text, pickup_address text,
               preferred_date date, preferred_time text, status text, admin_note text,
               created_at timestamp, processed_at timestamptz)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public AS $$
    SELECT d.id, d.donor_name::text, d.donor_type::text, d.organization::text, d.email::text,
           d.phone::text, d.note, d.method::text, d.dropoff_location::text, d.pickup_address::text,
           d.preferred_date, d.preferred_time::text, d.status::text, d.admin_note,
           d.created_at, d.processed_at
    FROM donations d WHERE d.id = p_id;
$$;

-- items of one donation + a suggested inventory type (admin can change it)
CREATE OR REPLACE FUNCTION fn_donation_offer_items(p_donation_id int)
RETURNS TABLE (id int, category text, sub_categories text, quantity int, unit text,
               details text, suggested_type_id int)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public AS $$
    SELECT i.id, i.category::text, i.sub_categories::text, i.quantity, i.unit::text, i.details,
           (SELECT t.type_id FROM relief_types t
             WHERE t.type_name = CASE
                   WHEN i.category ILIKE '%food%' OR i.category ILIKE '%grocer%' THEN 'Food Pack'
                   WHEN i.category ILIKE '%water%' OR i.category ILIKE '%drink%'  THEN 'Drinking Water'
                   WHEN i.category ILIKE '%hygien%'                               THEN 'Hygiene Kit'
                   WHEN i.category ILIKE '%medic%' OR i.category ILIKE '%health%' THEN 'Medical Assistance'
                   WHEN i.category ILIKE '%shelter%' OR i.category ILIKE '%cloth%'
                        OR i.category ILIKE '%blanket%'                           THEN 'Shelter Kit'
                   END)
    FROM donation_items i
    WHERE i.donation_id = p_donation_id
    ORDER BY i.id;
$$;

CREATE OR REPLACE PROCEDURE sp_submit_donation(
    IN p_donor_name text, IN p_donor_type text, IN p_organization text, IN p_email text,
    IN p_phone text, IN p_note text, IN p_method text, IN p_dropoff text, IN p_pickup text,
    IN p_date date, IN p_time text, IN p_items jsonb, INOUT p_id int)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
DECLARE e jsonb;
BEGIN
    IF coalesce(trim(p_donor_name),'') = '' THEN RAISE EXCEPTION 'Donor name is required'; END IF;
    IF coalesce(trim(p_donor_type),'') = '' THEN RAISE EXCEPTION 'Donor type is required'; END IF;
    IF p_email !~ '^[^@\s]+@[^@\s]+\.[^@\s]+$' THEN RAISE EXCEPTION 'Invalid email address'; END IF;
    IF p_phone !~ '^[0-9+ -]{7,20}$' THEN RAISE EXCEPTION 'Invalid phone number'; END IF;
    IF coalesce(trim(p_method),'') = '' THEN RAISE EXCEPTION 'Drop-off or pick-up method is required'; END IF;
    IF p_date IS NULL OR p_date < current_date THEN RAISE EXCEPTION 'Preferred date cannot be in the past'; END IF;
    IF coalesce(trim(p_time),'') = '' THEN RAISE EXCEPTION 'Preferred time is required'; END IF;
    IF p_items IS NULL OR jsonb_typeof(p_items) <> 'array' OR jsonb_array_length(p_items) = 0 THEN
        RAISE EXCEPTION 'Add at least one item to donate';
    END IF;

    FOR e IN SELECT * FROM jsonb_array_elements(p_items) LOOP
        IF coalesce(trim(e->>'category'),'') = '' OR length(e->>'category') > 30 THEN
            RAISE EXCEPTION 'Each item needs a category (30 characters max)';
        END IF;
        IF coalesce(trim(e->>'unit'),'') = '' OR length(e->>'unit') > 20 THEN
            RAISE EXCEPTION 'Each item needs a unit (20 characters max)';
        END IF;
        IF (e->>'quantity')::int NOT BETWEEN 1 AND 100000 THEN
            RAISE EXCEPTION 'Item quantity must be between 1 and 100,000';
        END IF;
    END LOOP;

    INSERT INTO donations (donor_name, donor_type, organization, email, phone, note, method,
                           dropoff_location, pickup_address, preferred_date, preferred_time)
    VALUES (trim(p_donor_name), trim(p_donor_type), nullif(trim(p_organization),''), lower(trim(p_email)),
            trim(p_phone), nullif(trim(p_note),''), trim(p_method), nullif(trim(p_dropoff),''),
            nullif(trim(p_pickup),''), p_date, trim(p_time))
    RETURNING id INTO p_id;

    INSERT INTO donation_items (donation_id, category, sub_categories, quantity, unit, details)
    SELECT p_id, trim(x->>'category'), left(x->>'sub_categories', 255), (x->>'quantity')::int,
           trim(x->>'unit'), nullif(trim(x->>'details'),'')
    FROM jsonb_array_elements(p_items) x;
EXCEPTION
    WHEN invalid_text_representation THEN RAISE EXCEPTION 'Item quantity must be a whole number';
    WHEN string_data_right_truncation THEN RAISE EXCEPTION 'One of the fields is too long';
END $$;

-- Admin: accept or decline an offer
CREATE OR REPLACE PROCEDURE sp_review_donation(
    IN p_id int, IN p_status text, IN p_note text, IN p_admin_id int)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
BEGIN
    IF p_status NOT IN ('accepted','declined') THEN
        RAISE EXCEPTION 'Status must be accepted or declined';
    END IF;
    IF p_status = 'declined' AND coalesce(trim(p_note),'') = '' THEN
        RAISE EXCEPTION 'A reason is required when declining a donation';
    END IF;
    UPDATE donations
       SET status = p_status, admin_note = nullif(trim(p_note),''),
           processed_at = now(), processed_by = p_admin_id
     WHERE id = p_id;
    IF NOT FOUND THEN RAISE EXCEPTION 'Donation % not found', p_id; END IF;
END $$;

-- Admin: the items arrived. p_items = [{"item_id":1,"type_id":2,"quantity":20}, ...]
-- type_id empty/null = this item is not added to the inventory.
-- Each recorded item raises relief_stock through the relief_donations trigger.
CREATE OR REPLACE PROCEDURE sp_receive_donation(
    IN p_id int, IN p_admin_id int, IN p_items jsonb, INOUT p_recorded int)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
DECLARE
    v_status text;
    v_donor  text;
    r        record;
BEGIN
    SELECT d.status, left(coalesce(nullif(d.organization,''), d.donor_name), 100)
      INTO v_status, v_donor FROM donations d WHERE d.id = p_id;
    IF NOT FOUND THEN RAISE EXCEPTION 'Donation % not found', p_id; END IF;
    IF v_status <> 'accepted' THEN
        RAISE EXCEPTION 'Only an accepted donation can be marked as received (this one is %)', v_status;
    END IF;
    IF p_items IS NULL OR jsonb_typeof(p_items) <> 'array' THEN
        RAISE EXCEPTION 'No items were sent';
    END IF;

    p_recorded := 0;
    FOR r IN SELECT (e->>'item_id')::int AS item_id,
                    nullif(e->>'type_id','')::int AS type_id,
                    (e->>'quantity')::int AS qty
               FROM jsonb_array_elements(p_items) e LOOP
        CONTINUE WHEN r.type_id IS NULL;                      -- skipped item
        IF r.qty IS NULL OR r.qty < 1 OR r.qty > 100000 THEN
            RAISE EXCEPTION 'Quantity must be between 1 and 100,000';
        END IF;
        IF NOT EXISTS (SELECT 1 FROM donation_items WHERE id = r.item_id AND donation_id = p_id) THEN
            RAISE EXCEPTION 'Item % does not belong to donation %', r.item_id, p_id;
        END IF;
        INSERT INTO relief_donations (donor_name, type_id, quantity, notes, received_by, source_donation_id)
        VALUES (v_donor, r.type_id, r.qty, 'Website donation #' || p_id, p_admin_id, p_id);
        p_recorded := p_recorded + 1;
    END LOOP;

    IF p_recorded = 0 THEN
        RAISE EXCEPTION 'Choose an inventory type for at least one item';
    END IF;

    UPDATE donations SET status = 'received', processed_at = now(), processed_by = p_admin_id
     WHERE id = p_id;
EXCEPTION
    WHEN invalid_text_representation THEN RAISE EXCEPTION 'Item data is not valid';
    WHEN foreign_key_violation THEN RAISE EXCEPTION 'Invalid inventory type';
END $$;

-- Public "thank you" page after the donate form: show only that donation's hand-over details
CREATE OR REPLACE FUNCTION fn_donation_receipt(p_id int)
RETURNS TABLE (id int, method text, dropoff_location text, preferred_date date, preferred_time text)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public AS $$
    SELECT d.id, d.method::text, d.dropoff_location::text, d.preferred_date, d.preferred_time::text
    FROM donations d WHERE d.id = p_id;
$$;

REVOKE EXECUTE ON FUNCTION  fn_list_donation_offers(text,text,int,int) FROM PUBLIC;
REVOKE EXECUTE ON FUNCTION  fn_get_donation_offer(int)                 FROM PUBLIC;
REVOKE EXECUTE ON FUNCTION  fn_donation_offer_items(int)               FROM PUBLIC;
REVOKE EXECUTE ON PROCEDURE sp_submit_donation(text,text,text,text,text,text,text,text,text,date,text,jsonb,int) FROM PUBLIC;
REVOKE EXECUTE ON PROCEDURE sp_review_donation(int,text,text,int)      FROM PUBLIC;
REVOKE EXECUTE ON PROCEDURE sp_receive_donation(int,int,jsonb,int)     FROM PUBLIC;

GRANT EXECUTE ON PROCEDURE sp_submit_donation(text,text,text,text,text,text,text,text,text,date,text,jsonb,int)
    TO role_guest, role_resident;


GRANT EXECUTE ON FUNCTION  fn_list_donation_offers(text,text,int,int) TO role_admin;
GRANT EXECUTE ON FUNCTION  fn_get_donation_offer(int)                 TO role_admin;
GRANT EXECUTE ON FUNCTION  fn_donation_offer_items(int)               TO role_admin;
GRANT EXECUTE ON PROCEDURE sp_review_donation(int,text,text,int)      TO role_admin;
GRANT EXECUTE ON PROCEDURE sp_receive_donation(int,int,jsonb,int)     TO role_admin;

REVOKE EXECUTE ON FUNCTION fn_donation_receipt(int) FROM PUBLIC;
GRANT  EXECUTE ON FUNCTION fn_donation_receipt(int) TO role_guest, role_resident;

