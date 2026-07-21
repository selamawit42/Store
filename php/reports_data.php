<?php

ob_start();
include "config.php";
ob_clean();

header('Content-Type: application/json');

$period = $_GET['period'] ?? 'daily';  // daily | monthly | yearly
$year   = intval($_GET['year']  ?? date('Y'));
$month  = intval($_GET['month'] ?? date('m'));

// ── Helper: safe query ────────────────────────────
function q($conn, $sql) {
    $r = mysqli_query($conn, $sql);
    if (!$r) return null;
    return $r;
}

// ════════════════════════════════════════
// SUMMARY STATS (always)
// ════════════════════════════════════════
$r = q($conn, "SELECT COUNT(*) AS c FROM items");
$total_items = (int)mysqli_fetch_assoc($r)['c'];

$r = q($conn, "SELECT COUNT(*) AS c FROM employees");
$total_employees = (int)mysqli_fetch_assoc($r)['c'];

$r = q($conn, "SELECT COUNT(*) AS c FROM items WHERE quantity = 0");
$out_of_stock = (int)mysqli_fetch_assoc($r)['c'];

$r = q($conn, "SELECT COUNT(*) AS c FROM items WHERE quantity > 0 AND quantity < 3");
$low_stock = (int)mysqli_fetch_assoc($r)['c'];

$r = q($conn, "SELECT COALESCE(SUM(total_price),0) AS t FROM sales");
$all_time_revenue = (float)mysqli_fetch_assoc($r)['t'];

$r = q($conn, "SELECT COUNT(*) AS c FROM sales");
$all_time_sales = (int)mysqli_fetch_assoc($r)['c'];

// ════════════════════════════════════════
// PERIOD-BASED CHART + TABLE DATA
// ════════════════════════════════════════
$chart_labels = [];
$chart_data   = [];
$sales_rows   = [];

if ($period === 'daily') {
    // Last 30 days
    for ($i = 29; $i >= 0; $i--) {
        $date  = date('Y-m-d', strtotime("-$i days"));
        $label = date('d M',   strtotime("-$i days"));
        $chart_labels[] = $label;
        $r = q($conn, "SELECT COALESCE(SUM(total_price),0) AS t FROM sales WHERE DATE(sale_date)='$date'");
        $chart_data[] = (float)mysqli_fetch_assoc($r)['t'];
    }

    // Table: today's sales
    $r = q($conn,
        "SELECT s.id, i.name AS item_name, i.category,
                s.quantity, s.total_price, s.sale_date,
                COALESCE(CONCAT(e.name,' (',e.username,')'),'—') AS sold_by
         FROM sales s
         JOIN items i ON s.item_id = i.id
         LEFT JOIN employees e ON s.employee_id = e.id
         ORDER BY s.sale_date DESC
         LIMIT 100"
    );
    while ($row = mysqli_fetch_assoc($r)) $sales_rows[] = $row;

} elseif ($period === 'monthly') {
    // All months of selected year
    $month_names = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    for ($m = 1; $m <= 12; $m++) {
        $chart_labels[] = $month_names[$m - 1];
        $r = q($conn,
            "SELECT COALESCE(SUM(total_price),0) AS t FROM sales
             WHERE YEAR(sale_date)=$year AND MONTH(sale_date)=$m"
        );
        $chart_data[] = (float)mysqli_fetch_assoc($r)['t'];
    }

    // Table: selected month's sales
    $r = q($conn,
        "SELECT s.id, i.name AS item_name, i.category,
                s.quantity, s.total_price, s.sale_date,
                COALESCE(CONCAT(e.name,' (',e.username,')'),'—') AS sold_by
         FROM sales s
         JOIN items i ON s.item_id = i.id
         LEFT JOIN employees e ON s.employee_id = e.id
         WHERE YEAR(s.sale_date)=$year AND MONTH(s.sale_date)=$month
         ORDER BY s.sale_date DESC"
    );
    while ($row = mysqli_fetch_assoc($r)) $sales_rows[] = $row;

} elseif ($period === 'yearly') {
    // Last 5 years
    $current_year = (int)date('Y');
    for ($y = $current_year - 4; $y <= $current_year; $y++) {
        $chart_labels[] = (string)$y;
        $r = q($conn,
            "SELECT COALESCE(SUM(total_price),0) AS t FROM sales WHERE YEAR(sale_date)=$y"
        );
        $chart_data[] = (float)mysqli_fetch_assoc($r)['t'];
    }

    // Table: selected year per month summary
    $month_names = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    for ($m = 1; $m <= 12; $m++) {
        $r = q($conn,
            "SELECT COALESCE(SUM(total_price),0) AS revenue,
                    COUNT(*) AS transactions
             FROM sales
             WHERE YEAR(sale_date)=$year AND MONTH(sale_date)=$m"
        );
        $row = mysqli_fetch_assoc($r);
        $sales_rows[] = [
            'month'        => $month_names[$m - 1],
            'transactions' => (int)$row['transactions'],
            'revenue'      => (float)$row['revenue'],
        ];
    }
}

// ── Period totals ─────────────────────────────────
$period_revenue      = array_sum($chart_data);
$period_transactions = count($sales_rows);

// ── Top 5 best-selling items (all time) ──────────
$r = q($conn,
    "SELECT i.name, i.category,
            SUM(s.quantity) AS total_qty,
            SUM(s.total_price) AS total_rev
     FROM sales s JOIN items i ON s.item_id = i.id
     GROUP BY s.item_id
     ORDER BY total_qty DESC
     LIMIT 5"
);
$top_items = [];
while ($row = mysqli_fetch_assoc($r)) $top_items[] = $row;

// ── Top 5 employees by revenue ───────────────────
$r = q($conn,
    "SELECT COALESCE(e.name, 'Unknown') AS name, e.username,
            COUNT(*) AS sales_count,
            SUM(s.total_price) AS total_rev
     FROM sales s
     LEFT JOIN employees e ON s.employee_id = e.id
     GROUP BY s.employee_id
     ORDER BY total_rev DESC
     LIMIT 5"
);
$top_employees = [];
while ($row = mysqli_fetch_assoc($r)) $top_employees[] = $row;

// ── Available years (for year selector) ──────────
$r = q($conn, "SELECT DISTINCT YEAR(sale_date) AS y FROM sales ORDER BY y DESC");
$years = [];
while ($row = mysqli_fetch_assoc($r)) $years[] = (int)$row['y'];
if (empty($years)) $years = [(int)date('Y')];

echo json_encode([
    'summary' => [
        'total_items'      => $total_items,
        'total_employees'  => $total_employees,
        'out_of_stock'     => $out_of_stock,
        'low_stock'        => $low_stock,
        'all_time_revenue' => $all_time_revenue,
        'all_time_sales'   => $all_time_sales,
    ],
    'chart'       => ['labels' => $chart_labels, 'data' => $chart_data],
    'sales_rows'  => $sales_rows,
    'top_items'   => $top_items,
    'top_employees' => $top_employees,
    'years'       => $years,
    'period_revenue'      => $period_revenue,
    'period_transactions' => count($sales_rows),
]);
?>
