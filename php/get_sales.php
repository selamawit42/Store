<?php

ob_start();
session_start();
include "config.php";
ob_clean();

header('Content-Type: application/json');

// Use employee_id stored at login — reliable even after session refresh
$emp_id = intval($_SESSION['employee_id'] ?? 0);

// Fallback: resolve from username if id not in session
if (!$emp_id && !empty($_SESSION['employee'])) {
    $username = $_SESSION['employee'];
    $s = mysqli_prepare($conn, "SELECT id FROM employees WHERE username = ?");
    mysqli_stmt_bind_param($s, 's', $username);
    mysqli_stmt_execute($s);
    $r = mysqli_fetch_assoc(mysqli_stmt_get_result($s));
    if ($r) {
        $emp_id = (int)$r['id'];
        $_SESSION['employee_id'] = $emp_id; // cache for next time
    }
}

// Build filter — only this employee's sales today
// DATE(sale_date) = CURDATE() means the calendar day (00:00–23:59)
// Sales persist all day regardless of logout/login
if ($emp_id > 0) {
    $emp_filter = "AND s.employee_id = $emp_id";
} else {
    // No session — return empty (don't leak other employees' data)
    echo json_encode([]);
    exit;
}

$sql = "
    SELECT s.id,
           COALESCE(i.name, CONCAT('Item #', s.item_id)) AS item_name,
           COALESCE(i.category, '-')                      AS category,
           s.quantity,
           s.total_price,
           s.sale_date
    FROM   sales s
    LEFT JOIN items i ON s.item_id = i.id
    WHERE  DATE(s.sale_date) = CURDATE()
    $emp_filter
    ORDER BY s.sale_date DESC
";

$result = mysqli_query($conn, $sql);

if (!$result) {
    echo json_encode(['error' => mysqli_error($conn)]);
    exit;
}

$sales = [];
while ($row = mysqli_fetch_assoc($result)) {
    $sales[] = $row;
}

echo json_encode($sales);
?>
