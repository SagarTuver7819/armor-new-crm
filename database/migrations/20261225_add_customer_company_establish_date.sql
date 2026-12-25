-- Optional company establish date on customer (Add/Edit Customer form).
ALTER TABLE customer
    ADD COLUMN IF NOT EXISTS company_establish_date DATE NULL DEFAULT NULL AFTER firm_name;
