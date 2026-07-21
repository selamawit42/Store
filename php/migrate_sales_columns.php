<?php
include "config.php";

$msgs = [];

// Add unit_price column if missing
$r = mysqli_query($conn, "SHOW COLUMNS FROM sales LIKE 'unit_price'");
if (mysqli_num_rows($r) === 0) {
    if (mysqli_query($conn, "ALTER TABLE sales ADD COLUMN unit_price DECIMAL(10,2) DEFAULT 0 AFTER total_price")) {
        $msgs[] = "✅ Added column: unit_price";
    } else {
        $msgs[] = "❌ Failed to add unit_price: " . mysqli_error($conn);
    }
} else {
    $msgs[] = "ℹ️ Column unit_price already exists.";
}

// Add orig_price column if missing
$r = mysqli_query($conn, "SHOW COLUMNS FROM sales LIKE 'orig_price'");
if (mysqli_num_rows($r) === 0) {
    if (mysqli_query($conn, "ALTER TABLE sales ADD COLUMN orig_price DECIMAL(10,2) DEFAULT 0 AFTER unit_price")) {
        $msgs[] = "✅ Added column: orig_price";
    } else {
        $msgs[] = "❌ Failed to add orig_price: " . mysqli_error($conn);
    }
} else {
    $msgs[] = "ℹ️ Column orig_price already exists.";
}

// Back-fill unit_price from total_price/quantity for existing rows that have 0
mysqli_query($conn,
    "UPDATE sales SET unit_price = ROUND(total_price / quantity, 2)
     WHERE (unit_price IS NULL OR unit_price = 0) AND quantity > 0"
);
$msgs[] = "✅ Back-filled unit_price for existing rows.";

echo "<pre>" . implode("\n", $msgs) . "\n\nDone. You can delete this file now.</pre>";
?>
