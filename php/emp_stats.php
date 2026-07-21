<?php
ob_start();
session_start();
include "config.php";
ob_clean();

header('Content-Type: application/json');

// Get employee_id from session
$username = $_SESSION['employee'] ?? '';
$emp_id   = 0;

if ($username) {
    $s = mysqli_prepare($conn, "SELECT id FROM employees WHERE username = ?");
    mysqli_stmt_bind_param($s, 's', $username);
    mysqli_stmt_execute($s);
    $r = mysqli_fetch_assoc(mysqli_stmt_get_result($s));
    if ($r) $emp_id = (int)$r['id'];
}

// ── Today ────────────────────────────────────────
// Use a relaxed filter: show sales by this employee OR unattributed sales (employee_id = 0 / NULL)
$emp_cond = $emp_id
    ? " AND (employee_id = $emp_id OR employee_id = 0 OR employee_id IS NULL)"
    : "";

$r = mysqli_query($conn,
    "SELECT COUNT(*) AS cnt, COALESCE(SUM(total_price),0) AS rev
     FROM sales
     WHERE DATE(sale_date) = CURDATE()
     $emp_cond"
);
$today = mysqli_fetch_assoc($r);


// ── Total items in store ─────────────────────────
$r = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM items WHERE quantity > 0");
$items_available = (int)mysqli_fetch_assoc($r)['cnt'];

// ── Low stock items (quantity <= 5) ──────────────────
$r = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM items WHERE quantity > 0 AND quantity <= 5");
$low_stock_count = (int)mysqli_fetch_assoc($r)['cnt'];

// ── Today's total discount ────────────────────────────
// Uses IFNULL(unit_price) safely in case column doesn't exist yet
$discQuery = "SELECT COALESCE(SUM(
    CASE WHEN IFNULL(s.unit_price, ROUND(s.total_price/s.quantity,2)) < i.selling_price
    THEN (i.selling_price - IFNULL(s.unit_price, ROUND(s.total_price/s.quantity,2))) * s.quantity
    ELSE 0 END
), 0) AS disc
 FROM sales s
 JOIN items i ON s.item_id = i.id
 WHERE DATE(s.sale_date) = CURDATE()" .
($emp_id ? " AND s.employee_id = $emp_id" : "");

$r = mysqli_query($conn, $discQuery);
$today_discount = $r ? (float)mysqli_fetch_assoc($r)['disc'] : 0;

// ── Today's sales detail ─────────────────────────
$r = mysqli_query($conn,
    "SELECT s.id,
            COALESCE(i.name, CONCAT('Item #', s.item_id)) AS item_name,
            COALESCE(i.category, '-') AS category,
            s.quantity, s.total_price, s.sale_date
     FROM sales s
     LEFT JOIN items i ON s.item_id = i.id
     WHERE DATE(s.sale_date) = CURDATE()
     $emp_cond
     ORDER BY s.sale_date DESC"
);
$today_detail = [];
if ($r) while ($row = mysqli_fetch_assoc($r)) $today_detail[] = $row;

echo json_encode([
    'today'           => ['count' => (int)$today['cnt'],  'revenue' => (float)$today['rev']],
    'items_available' => $items_available,
    'today_discount'  => $today_discount,
    'low_stock_count' => $low_stock_count,
    'today_detail'    => $today_detail,
]);
?>
