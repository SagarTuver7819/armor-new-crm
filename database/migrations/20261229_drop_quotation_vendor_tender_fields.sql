-- Removes Vendor No / RFQ No, Tender Code and Tender No from quotation.
-- WARNING: this permanently deletes their data. Take a backup first.
-- Upload the new PHP files before running this: the old quotation form still saves these columns.
-- orders.vendor_code and orders.tender_code stay: they belong to the order.
ALTER TABLE quotation
    DROP COLUMN IF EXISTS vendor_rfq_no,
    DROP COLUMN IF EXISTS tender_code,
    DROP COLUMN IF EXISTS tender_no;
