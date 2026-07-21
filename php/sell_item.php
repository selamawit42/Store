<?php

ob_start();
session_start();
include "config.php";
ob_clean();

header('Content-Type: application/json');

$item_id        = intval($_POST['item_id']     ?? 0);
$quantity       = intval($_POST['quantity']    ?? 0);
$custom_price   = floatval($_POST['sell_price'] ?? 0);
$employee_id    = intval($_POST['employee_id'] ?? 0);

// Get employee from session — prefer stored ID, fallback to username lookup
if (!$employee_id) {
    $employee_id = intval($_SESSION['employee_id'] ?? 0);
}
if (!$employee_id && !empty($_SESSION['employee'])) {
    $username = $_SESSION['employee'];
    $s = mysqli_prepare($conn, "SELECT id FROM employees WHERE username = ?");
    mysqli_stmt_bind_param($s, 's', $username);
    mysqli_stmt_execute($s);
    $r = mysqli_fetch_assoc(mysqli_stmt_get_result($s));
    if ($r) {
        $employee_id = (int)$r['id'];
        $_SESSION['employee_id'] = $employee_id;
    }
}

if (!$item_id || $quantity <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid input.']);
    exit;
}

// Get item
$stmt = mysqli_prepare($conn, "SELECT * FROM items WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $item_id);
mysqli_stmt_execute($stmt);
$item = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$item) {
    echo json_encode(['success' => false, 'message' => 'Item not found.']);
    exit;
}

if ($item['quantity'] < $quantity) {
    echo json_encode(['success' => false, 'message' => 'Not enough stock. Available: ' . $item['quantity']]);
    exit;
}

// Use custom price if provided, otherwise use DB selling_price
$unit_price = ($custom_price > 0) ? $custom_price : (float)$item['selling_price'];
$total      = $unit_price * $quantity;
$new_qty    = $item['quantity'] - $quantity;

// Reduce stock
$upd = mysqli_prepare($conn, "UPDATE items SET quantity = ? WHERE id = ?");
mysqli_stmt_bind_param($upd, 'ii', $new_qty, $item_id);
mysqli_stmt_execute($upd);

// Record sale — store unit_price and orig_price for discount tracking
$ins = mysqli_prepare($conn,
    "INSERT INTO sales (item_id, employee_id, quantity, total_price, unit_price, orig_price)
     VALUES (?, ?, ?, ?, ?, ?)"
);
mysqli_stmt_bind_param($ins, 'iiiddd',
    $item_id, $employee_id, $quantity,
    $total, $unit_price, $item['selling_price']
);

if (mysqli_stmt_execute($ins)) {
    echo json_encode([
        'success'    => true,
        'message'    => 'Sale completed successfully.',
        'item_name'  => $item['name'],
        'unit_price' => $unit_price,
        'quantity'   => $quantity,
        'total'      => $total,
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Sale failed: ' . mysqli_error($conn)]);
}
?>
