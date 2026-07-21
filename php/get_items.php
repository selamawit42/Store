<?php

ob_start();
include "config.php";
ob_clean();

header('Content-Type: application/json');

$result = mysqli_query($conn,
    "SELECT id, name, category, quantity, buying_price, selling_price, total_price, remaining, created_at
     FROM items
     ORDER BY id ASC"
);

if (!$result) {
    echo json_encode(['error' => mysqli_error($conn)]);
    exit;
}

$items = [];

while ($row = mysqli_fetch_assoc($result)) {
    $items[] = $row;
}

echo json_encode($items);
?>
