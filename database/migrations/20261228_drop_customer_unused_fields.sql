-- Removes Company Type, Type of Industry, Route and Booking Place from customer.
-- WARNING: this permanently deletes their data. Take a backup first.
-- company_type stays: the Company form and the api/app.php signup still use it.
-- orders.booking_place stays: it belongs to the order.
ALTER TABLE customer
    DROP COLUMN IF EXISTS company_type_id,
    DROP COLUMN IF EXISTS industry_type_id,
    DROP COLUMN IF EXISTS route_id,
    DROP COLUMN IF EXISTS booking_place;

DROP TABLE IF EXISTS industry_type;

UPDATE module SET status = 0 WHERE slug = 'industry-type';
