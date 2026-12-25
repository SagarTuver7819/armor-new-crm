-- Customer Type master removed: hide it from the menu and role permissions.
-- The customer_type table and customer_type_id columns are kept for existing records.
UPDATE module SET status = 0 WHERE slug = 'customer-type';
