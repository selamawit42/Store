<?php

ob_start();
include "config.php";
ob_clean();

header('Content-Type: application/json');

$name          = trim($_POST['name']           ?? '');
$category      = trim($_POST['category']       ?? '');
$quantity      = intval($_POST['quantity']      ?? 0);
$buying_price  = floatval($_POST['buy_price']  ?? 0);
$selling_price = floatval($_POST['sell_price'] ?? 0);
$total_price   = floatval($_POST['total_price'] ?? 0);

// Auto-calculate total if not provided
if ($total_price <= 0 && $selling_price > 0 && $quantity > 0) {
    $total_price = $selling_price * $quantity;
}

// remaining = quantity on creation (no sales yet)
$remaining = $quantity;

if (empty($name)) {
    echo json_encode(['success' => false, 'message' => 'Item name is required.']);
    exit;
}

$stmt = mysqli_prepare($conn,
    "INSERT INTO items (name, category, quantity, buying_price, selling_price, total_price, remaining)
     VALUES (?, ?, ?, ?, ?, ?, ?)"
);
mysqli_stmt_bind_param($stmt, 'ssiiddi',
    $name, $category, $quantity,
    $buying_price, $selling_price, $total_price,
    $remaining
);

if (mysqli_stmt_execute($stmt)) {
    echo json_encode(['success' => true, 'message' => 'Item added successfully.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error: ' . mysqli_error($conn)]);
}
?>
