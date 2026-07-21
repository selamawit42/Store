<?php
include "config.php";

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
    echo "Error 1: " . mysqli_error($conn) . "\n";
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
    if(!$r){
      echo "Error 2: " . mysqli_error($conn) . "\n";
    }
} else {
    echo "Query successful!\n";
}
?>
