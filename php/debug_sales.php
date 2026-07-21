<?php
ob_start();
session_start();
include "config.php";
ob_clean();
header('Content-Type: application/json');

// Show all sales today with full details
$sql = "SELECT s.*, i.name AS item_name, i.category FROM sales s 
        JOIN items i ON s.item_id = i.id 
        WHERE DATE(s.sale_date) = CURDATE() 
        ORDER BY s.sale_date DESC";
$result = mysqli_query($conn, $sql);
$sales = [];
while ($row = mysqli_fetch_assoc($result)) $sales[] = $row;

// Also show session info
$debug = [
    'session' => [
        'employee' => $_SESSION['employee'] ?? null,
        'admin'    => $_SESSION['admin']    ?? null,
    ],
    'all_sales_today' => $sales,
    'sales_count'     => count($sales),
];

// Check sales table columns
$cols = [];
$r = mysqli_query($conn, "SHOW COLUMNS FROM sales");
while ($row = mysqli_fetch_assoc($r)) $cols[] = $row['Field'];
$debug['sales_columns'] = $cols;

echo json_encode($debug, JSON_PRETTY_PRINT);
?>
