-- Run this in phpMyAdmin to fix existing rows where total_price is 0
-- but selling_price and quantity are available
USE store_management;

UPDATE items
SET total_price = quantity * selling_price
WHERE total_price = 0
  AND selling_price > 0
  AND quantity > 0;
