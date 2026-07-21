<?php

ob_start();
include "config.php";
ob_clean();

header('Content-Type: application/json');

$result = mysqli_query($conn, "SELECT id, name FROM categories ORDER BY name ASC");

if (!$result) {
    echo json_encode([]);
    exit;
}

$categories = [];

while ($row = mysqli_fetch_assoc($result)) {
    $categories[] = $row;
}

echo json_encode($categories);
?>
