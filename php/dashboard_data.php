<?php

ob_start();
include "config.php";
ob_clean();

header('Content-Type: application/json');

// ── Total items ──────────────────────────────────
$r = mysqli_query($conn, "SELECT COUNT(*) AS total FROM items");
$total_items = mysqli_fetch_assoc($r)['total'] ?? 0;

// ── Total employees ──────────────────────────────
$r = mysqli_query($conn, "SELECT COUNT(*) AS total FROM employees");
$total_employees = mysqli_fetch_assoc($r)['total'] ?? 0;

// ── Low stock (quantity < 3) ─────────────────────
$r = mysqli_query($conn, "SELECT COUNT(*) AS total FROM items WHERE quantity < 3 AND quantity > 0");
$low_stock = mysqli_fetch_assoc($r)['total'] ?? 0;

// ── Today's total sales revenue ─────────────────
$r = mysqli_query($conn,
    "SELECT COALESCE(SUM(total_price), 0) AS total
     FROM sales
     WHERE DATE(sale_date) = CURDATE()"
);
$sales_today = mysqli_fetch_assoc($r)['total'] ?? 0;

// ── Today's number of transactions ──────────────
$r = mysqli_query($conn,
    "SELECT COUNT(*) AS total
     FROM sales
     WHERE DATE(sale_date) = CURDATE()"
);
$sales_count_today = mysqli_fetch_assoc($r)['total'] ?? 0;

// ── Last 7 days chart data ───────────────────────
$labels = [];
$chart_data = [];

for ($i = 6; $i >= 0; $i--) {
    $date  = date('Y-m-d', strtotime("-$i days"));
    $label = date('M d',   strtotime("-$i days"));
    $labels[] = $label;

    $r = mysqli_query($conn,
        "SELECT COALESCE(SUM(total_price), 0) AS total
         FROM sales
         WHERE DATE(sale_date) = '$date'"
    );
    $chart_data[] = (float)(mysqli_fetch_assoc($r)['total'] ?? 0);
}

// ── Today's sales detail table ───────────────────
$salesQuery = "SELECT s.id, i.name AS item_name, i.category,
        s.quantity,
        IFNULL(s.unit_price, ROUND(s.total_price / s.quantity, 2)) AS unit_price,
        IFNULL(s.orig_price, IFNULL(s.unit_price, ROUND(s.total_price / s.quantity, 2))) AS orig_price,
        s.total_price, s.sale_date,
        COALESCE(CONCAT(e.name, ' (', e.username, ')'),'—') AS sold_by,
        CASE WHEN IFNULL(s.orig_price, 0) > IFNULL(s.unit_price, 0) AND IFNULL(s.unit_price, 0) > 0
             THEN ROUND((IFNULL(s.orig_price, 0) - IFNULL(s.unit_price, 0)) * s.quantity, 2)
             ELSE 0 END AS discount
 FROM sales s
 JOIN items i ON s.item_id = i.id
 LEFT JOIN employees e ON s.employee_id = e.id
 WHERE DATE(s.sale_date) = CURDATE()
 ORDER BY s.sale_date DESC";

$r = mysqli_query($conn, $salesQuery);
if (!$r) {
    // Column might not exist — fallback to simple query
    $r = mysqli_query($conn,
        "SELECT s.id, i.name AS item_name, i.category,
                s.quantity,
                ROUND(s.total_price / s.quantity, 2) AS unit_price,
                ROUND(s.total_price / s.quantity, 2) AS orig_price,
                s.total_price, s.sale_date,
                COALESCE(CONCAT(e.name, ' (', e.username, ')'),'—') AS sold_by,
                0 AS discount
         FROM sales s
         JOIN items i ON s.item_id = i.id
         LEFT JOIN employees e ON s.employee_id = e.id
         WHERE DATE(s.sale_date) = CURDATE()
         ORDER BY s.sale_date DESC"
    );
}

$today_sales    = [];
$total_discount = 0;
if ($r) {
    while ($row = mysqli_fetch_assoc($r)) {
        $total_discount += (float)$row['discount'];
        $today_sales[]   = $row;
    }
}

echo json_encode([
    'total_items'       => (int)$total_items,
    'total_employees'   => (int)$total_employees,
    'low_stock'         => (int)$low_stock,
    'sales_today'       => number_format((float)$sales_today, 2),
    'sales_count_today' => (int)$sales_count_today,
    'sales_graph'       => ['labels' => $labels, 'data' => $chart_data],
    'today_sales'       => $today_sales,
    'total_discount'    => round($total_discount, 2),
]);
?>
