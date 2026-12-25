-- Optional Owner's DOB and Date of Marriage Anniversary on customer.
ALTER TABLE customer
    ADD COLUMN IF NOT EXISTS owner_dob DATE NULL DEFAULT NULL AFTER person_name,
    ADD COLUMN IF NOT EXISTS marriage_anniversary_date DATE NULL DEFAULT NULL AFTER owner_dob;
