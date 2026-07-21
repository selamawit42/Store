USE store_management;

-- unit_price  = actual price charged per item (what employee entered)
-- orig_price  = DB selling_price at time of sale (for discount calculation)
ALTER TABLE sales
    ADD COLUMN IF NOT EXISTS unit_price  DECIMAL(10,2) DEFAULT 0,
    ADD COLUMN IF NOT EXISTS orig_price  DECIMAL(10,2) DEFAULT 0;
