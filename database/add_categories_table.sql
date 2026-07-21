-- Run this in phpMyAdmin if categories table doesn't exist yet
USE store_management;

CREATE TABLE IF NOT EXISTS categories (
    id   INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
);

-- Add new columns to items if they don't exist yet
ALTER TABLE items
    ADD COLUMN IF NOT EXISTS buy_price   DECIMAL(10,2) DEFAULT 0,
    ADD COLUMN IF NOT EXISTS sell_price  DECIMAL(10,2) DEFAULT 0,
    ADD COLUMN IF NOT EXISTS total_price DECIMAL(10,2) DEFAULT 0,
    ADD COLUMN IF NOT EXISTS remaining   INT           DEFAULT 0;

-- Seed some default categories (skip if already exist)
INSERT IGNORE INTO categories (name) VALUES
('አሻንጉሊት'),
('ጋሪ'),
('ፒያኖ'),
('መኪና'),
('ሪሞት'),
('እቃቃ'),
('ታብሌት'),
('ሳውንድ'),
('ጊታር'),
('ብሎክ'),
('ዳክዪ'),
('ሌላ');
