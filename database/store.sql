CREATE DATABASE IF NOT EXISTS store_management;

USE store_management;


-- =========================
-- ADMIN TABLE
-- =========================

CREATE TABLE admins(

id INT AUTO_INCREMENT PRIMARY KEY,

username VARCHAR(100),

password VARCHAR(255),

photo VARCHAR(255) DEFAULT ''

);


INSERT INTO admins(username,password)

VALUES

('admin','1234');



-- =========================
-- EMPLOYEE TABLE
-- =========================

CREATE TABLE employees(

id INT AUTO_INCREMENT PRIMARY KEY,

name VARCHAR(100),

phone VARCHAR(20),

email VARCHAR(100),

username VARCHAR(100),

password VARCHAR(255),

photo VARCHAR(255) DEFAULT '',

created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP

);



-- =========================
-- ITEMS TABLE
-- =========================
-- ተ/ቁ = id | የህቃው አይነት = name | ብዛት = quantity
-- መግዛ ዋጋ = buy_price | መሽጫ ዋጋ = sell_price | ጠቅላላ ዋጋ = total_price | ቀሪ = remaining

CREATE TABLE items(

id         INT AUTO_INCREMENT PRIMARY KEY,
name       VARCHAR(150),
category   VARCHAR(100),
quantity   INT            DEFAULT 0,
buy_price  DECIMAL(10,2)  DEFAULT 0,
sell_price DECIMAL(10,2)  DEFAULT 0,
total_price DECIMAL(10,2) DEFAULT 0,
remaining  INT            DEFAULT 0,
supplier   VARCHAR(150),
description TEXT,
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP

);




-- =========================
-- CATEGORIES TABLE
-- =========================

CREATE TABLE categories(

id   INT AUTO_INCREMENT PRIMARY KEY,
name VARCHAR(100) NOT NULL UNIQUE

);

INSERT INTO categories (name) VALUES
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


-- =========================
-- SALES TABLE
-- =========================

CREATE TABLE sales(

id INT AUTO_INCREMENT PRIMARY KEY,

item_id INT,

employee_id INT,

quantity INT,

total_price DECIMAL(10,2),

sale_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,


FOREIGN KEY(item_id)

REFERENCES items(id),


FOREIGN KEY(employee_id)

REFERENCES employees(id)


);



-- =========================
-- ITEMS DATA  (49 rows)
-- columns: name, category, quantity, buy_price, sell_price, total_price, remaining
-- =========================

INSERT INTO items (name, quantity, buy_price, sell_price, total_price, remaining) VALUES
('ቦርሳ አሻጉሊት',   2,    0,    1200,  0,    0),
('ሙሽሪት',         1,    0,    2000,  0,    0),
('ጥንቸል',          1,    0,    2500,  0,    0),
('ምታወራው',        1,    0,    1100,  0,    0),
('ሲኒ እቃቃ',       1,    0,    0,     0,    0),
('ቦርሳ እቃቃ',      3,    0,    950,   0,    0),
('ድስት እቃቃ',      2,    0,    850,   0,    0),
('ዶክተር እቃቃ',     2,    0,    950,   0,    0),
('ትልቁ ዶክተር እቃቃ', 2,   0,    1100,  0,    0),
('ጎማ ጋሪ',        4,    0,    900,   0,    0),
('ፈረስ ጋሪ',       2,    0,    1100,  0,    0),
('ኢሊኮፍተር የመሬቱ',  2,   0,    1200,  0,    0),
('ቦርድ',           4,    0,    900,   0,    0),
('ፍሩት እቃቃ',      1,    0,    700,   0,    0),
('የወንበር እቃቃ',    1,    0,    1200,  0,    0),
('ሴት ዶክተር',      1,    0,    800,   0,    0),
('የአሻንጉሊት እቃቃ አዲሳ', 1, 0,  1200,  0,    0),
('ትልቁ ሪሞት',      2,    0,    2100,  0,    0),
('የወታደር መኪና',    1,    0,    2300,  0,    0),
('የካርቶኒ ፒያኖ',    2,    0,    1100,  0,    0),
('ፒያኖ የላስቲኩ',    1,    0,    800,   0,    0),
('ባጃጅ ትልቁ',      1,    0,    1300,  0,    0),
('air plan',      3,    0,    1300,  0,    0),
('ባጃጅ ትንሹ',      1,    0,    1200,  0,    0),
('የሪሞት መኪና ትንሽ', 2,   0,    1500,  0,    0),
('ጥቁሩ ፒያኖ',      2,    0,    1300,  0,    0),
('ፈረሰኛው',         1,    0,    2500,  0,    0),
('ትልቅ መኪና',      4,    0,    1700,  0,    0),
('ታብሌት ትልቁ',     2,    0,    1100,  0,    0),
('ታብሌት ትንሸ',     4,    0,    700,   0,    0),
('ሳውንድ እሰፓሊንግ',  1,    0,    2500,  0,    0),
('ኪውብ',           5,    0,    750,   0,    0),
('ጸጉር ያላት አሻንጉሊት', 2,  0,   1000,  0,    0),
('የካርቶኒ ጊታር ትንሽ', 2,   0,   1100,  0,    0),
('የካርቶን ጊታር ትልቅ', 1,   0,   2500,  0,    0),
('የጭስ መኪና',       2,    0,    1200,  0,    0),
('ዶሮ/ላላ',         18,   0,    150,   0,    0),
('ካስ',             2,    0,    200,   0,    0),
('ፒካፕ ትንንሽ መኪና',  8,   250,  500,   2000, 0),
('ዳክዪ ትልቅ',       4,   1200, 1700,  4800, 0),
('ዳክዪ ትንሽ',       2,    0,    1300,  0,    0),
('ምንጣፍ',          3,    0,    1700,  0,    0),
('ጋሪ አሻንጉሊት',    1,   2300, 2700,  2300, 0),
('ገታር ትልቅ',      1,    0,    700,   0,    0),
('ገታር ትንሽ',      1,    0,    550,   0,    0),
('ብሎክ 29',        3,    0,    950,   0,    2),
('ብሎክ 34',        1,    0,    0,     0,    0),
('ብሎከ 88',        2,    0,    2700,  0,    0),
('ዲርተ',           2,   2500, 3000,  5000, 0),
('ስአወንድ ትንሽ',     4,    400,  700,   1600, 0);
