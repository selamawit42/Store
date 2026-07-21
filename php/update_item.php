<?php

ob_start();
include "config.php";
ob_clean();

header('Content-Type: application/json');

$id            = intval($_POST['id']           ?? 0);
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

if (!$id || empty($name)) {
    echo json_encode(['success' => false, 'message' => 'Invalid data.']);
    exit;
}

// Calculate total sold for this item
$sold_result = mysqli_query($conn,
    "SELECT COALESCE(SUM(quantity), 0) AS total_sold FROM sales WHERE item_id = $id"
);
$sold_row   = mysqli_fetch_assoc($sold_result);
$total_sold = (int)$sold_row['total_sold'];

// remaining = new quantity - already sold
$remaining = max(0, $quantity - $total_sold);

$stmt = mysqli_prepare($conn,
    "UPDATE items SET
        name = ?, category = ?, quantity = ?,
        buying_price = ?, selling_price = ?,
        total_price = ?, remaining = ?
     WHERE id = ?"
);
mysqli_stmt_bind_param($stmt, 'ssiiddii',
    $name, $category, $quantity,
    $buying_price, $selling_price, $total_price,
    $remaining, $id
);

if (mysqli_stmt_execute($stmt)) {
    echo json_encode(['success' => true, 'message' => 'Item updated successfully.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error: ' . mysqli_error($conn)]);
}
?>
