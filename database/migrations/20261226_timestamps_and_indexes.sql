-- Timestamps and indexes for long-term use. MariaDB. Safe to run more than once.
-- Take a database backup first. No rows are deleted.

-- 1. Tables without updated_at (existing rows get their created_at value)
ALTER TABLE order_items       ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NULL DEFAULT NULL AFTER created_at;
ALTER TABLE quotation_items   ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NULL DEFAULT NULL AFTER created_at;
ALTER TABLE order_attachments ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NULL DEFAULT NULL AFTER created_at;
ALTER TABLE complain_images   ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NULL DEFAULT NULL AFTER created_at;
ALTER TABLE order_payments
    ADD COLUMN IF NOT EXISTS updated_by INT(11) DEFAULT NULL AFTER created_by,
    ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NULL DEFAULT NULL AFTER created_at;

UPDATE order_items       SET updated_at = created_at WHERE updated_at IS NULL;
UPDATE quotation_items   SET updated_at = created_at WHERE updated_at IS NULL;
UPDATE order_attachments SET updated_at = created_at WHERE updated_at IS NULL;
UPDATE complain_images   SET updated_at = created_at WHERE updated_at IS NULL;
UPDATE order_payments    SET updated_at = created_at WHERE updated_at IS NULL;

ALTER TABLE order_items       MODIFY updated_at TIMESTAMP NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp();
ALTER TABLE quotation_items   MODIFY updated_at TIMESTAMP NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp();
ALTER TABLE order_attachments MODIFY updated_at TIMESTAMP NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp();
ALTER TABLE complain_images   MODIFY updated_at TIMESTAMP NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp();
ALTER TABLE order_payments    MODIFY updated_at TIMESTAMP NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp();

-- 2. updated_at exists but did not change by itself on update
ALTER TABLE users            MODIFY updated_at TIMESTAMP NULL DEFAULT current_timestamp() ON UPDATE current_timestamp();
ALTER TABLE roles            MODIFY updated_at TIMESTAMP NULL DEFAULT current_timestamp() ON UPDATE current_timestamp();
ALTER TABLE role_permissions MODIFY updated_at TIMESTAMP NULL DEFAULT current_timestamp() ON UPDATE current_timestamp();
ALTER TABLE module           MODIFY updated_at TIMESTAMP NULL DEFAULT current_timestamp() ON UPDATE current_timestamp();
ALTER TABLE company          MODIFY updated_at TIMESTAMP NULL DEFAULT current_timestamp() ON UPDATE current_timestamp();

-- 3. Location tables: automatic timestamps for new rows, numeric parent ids
--    (old rows with an unknown date stay NULL)
--    Some cities have a blank country: take it from their state first.
UPDATE city INNER JOIN state ON state.id = city.state_id
   SET city.country_id = state.country_id
 WHERE CAST(city.country_id AS CHAR) = '';
--    Cities whose state does not exist have no known country: use 0.
UPDATE city SET country_id = '0' WHERE CAST(country_id AS CHAR) = '';
ALTER TABLE country
    MODIFY created_at TIMESTAMP NULL DEFAULT current_timestamp(),
    MODIFY updated_at TIMESTAMP NULL DEFAULT current_timestamp() ON UPDATE current_timestamp();
ALTER TABLE state
    MODIFY country_id INT(11) NOT NULL,
    MODIFY created_at TIMESTAMP NULL DEFAULT current_timestamp(),
    MODIFY updated_at TIMESTAMP NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    ADD INDEX IF NOT EXISTS idx_country (country_id);
ALTER TABLE city
    MODIFY country_id INT(11) NOT NULL,
    MODIFY state_id INT(11) NOT NULL,
    MODIFY created_at TIMESTAMP NULL DEFAULT current_timestamp(),
    MODIFY updated_at TIMESTAMP NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    ADD INDEX IF NOT EXISTS idx_state (state_id),
    ADD INDEX IF NOT EXISTS idx_country (country_id);

-- 4. Indexes for login, team hierarchy, lists and filters
ALTER TABLE users
    ADD INDEX IF NOT EXISTS idx_username (username),
    ADD INDEX IF NOT EXISTS idx_email (email),
    ADD INDEX IF NOT EXISTS idx_mobile (mobile_no),
    ADD INDEX IF NOT EXISTS idx_app_key (app_key),
    ADD INDEX IF NOT EXISTS idx_role (role_id),
    ADD INDEX IF NOT EXISTS idx_customer (customer_id),
    ADD INDEX IF NOT EXISTS idx_reporting_to (reporting_to),
    ADD INDEX IF NOT EXISTS idx_designation (designation_id);
ALTER TABLE customer
    ADD INDEX IF NOT EXISTS idx_sales_officer (sales_officer_id),
    ADD INDEX IF NOT EXISTS idx_customer_type (customer_type_id),
    ADD INDEX IF NOT EXISTS idx_mobile (mobile_no),
    ADD INDEX IF NOT EXISTS idx_gst (gst_no),
    ADD INDEX IF NOT EXISTS idx_client_code (client_code),
    ADD INDEX IF NOT EXISTS idx_state (state_id),
    ADD INDEX IF NOT EXISTS idx_city (city_id),
    ADD INDEX IF NOT EXISTS idx_zone (zone_id);
ALTER TABLE complain
    ADD INDEX IF NOT EXISTS idx_complain_no (complain_no),
    ADD INDEX IF NOT EXISTS idx_customer (customer_id),
    ADD INDEX IF NOT EXISTS idx_assigned_to (complain_assigned_to),
    ADD INDEX IF NOT EXISTS idx_complain_date (complain_date),
    ADD INDEX IF NOT EXISTS idx_status (status);
ALTER TABLE followup
    ADD INDEX IF NOT EXISTS idx_person_date (sales_person_id, followup_date);
ALTER TABLE orders
    ADD INDEX IF NOT EXISTS idx_quotation (quotation_id);
ALTER TABLE manage_expense
    ADD INDEX IF NOT EXISTS idx_created_at (created_at);
ALTER TABLE leave_request
    ADD INDEX IF NOT EXISTS idx_from_date (from_date);
ALTER TABLE product
    ADD INDEX IF NOT EXISTS idx_category (category_id),
    ADD INDEX IF NOT EXISTS idx_sub_category (sub_category_id);
ALTER TABLE sub_category
    ADD INDEX IF NOT EXISTS idx_category (category_id);
