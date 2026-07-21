<?php

ob_start();
include "config.php";
ob_clean();

header('Content-Type: application/json');

// ── Find the very first sale date ────────────────
$r   = mysqli_query($conn, "SELECT MIN(sale_date) AS first FROM sales");
$row = mysqli_fetch_assoc($r);

if (!$row['first']) {
    // No sales at all
    echo json_encode(['weeks' => [], 'current_week' => null]);
    exit;
}

$first_sale = new DateTime($row['first']);
$first_sale->setTime(0, 0, 0);

$today = new DateTime();
$today->setTime(23, 59, 59);

// ── Build 7-day periods from first sale to today ─
$weeks = [];
$period_start = clone $first_sale;

while ($period_start <= $today) {
    $period_end = clone $period_start;
    $period_end->modify('+6 days');
    $period_end->setTime(23, 59, 59);

    $start_str = $period_start->format('Y-m-d');
    $end_str   = $period_end->format('Y-m-d');
    $label     = $period_start->format('d M Y') . ' – ' . $period_end->format('d M Y');

    // Get all sales in this period
    $sql = "
        SELECT s.id, i.name AS item_name, i.category,
               s.quantity, s.total_price, s.sale_date,
               COALESCE(CONCAT(e.name,' (',e.username,')'),'—') AS sold_by
        FROM sales s
        JOIN items i ON s.item_id = i.id
        LEFT JOIN employees e ON s.employee_id = e.id
        WHERE DATE(s.sale_date) BETWEEN '$start_str' AND '$end_str'
        ORDER BY s.sale_date DESC
    ";

    $res  = mysqli_query($conn, $sql);
    $rows = [];
    while ($sale = mysqli_fetch_assoc($res)) {
        $rows[] = $sale;
    }

    // Revenue total for this period
    $r2  = mysqli_query($conn,
        "SELECT COALESCE(SUM(total_price),0) AS total
         FROM sales
         WHERE DATE(sale_date) BETWEEN '$start_str' AND '$end_str'"
    );
    $revenue = (float)mysqli_fetch_assoc($r2)['total'];

    $weeks[] = [
        'label'        => $label,
        'start'        => $start_str,
        'end'          => $end_str,
        'sales'        => $rows,
        'count'        => count($rows),
        'revenue'      => $revenue,
    ];

    $period_start->modify('+7 days');
}

// Current (latest) week index
$current_week = count($weeks) - 1;

// reverse so newest is first
$weeks = array_reverse($weeks);

echo json_encode([
    'weeks'        => $weeks,
    'current_week' => 0,   // after reverse, index 0 = latest
    'total_weeks'  => count($weeks),
]);
?>
