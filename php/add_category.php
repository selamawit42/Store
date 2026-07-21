<?php

ob_start();
include "config.php";
ob_clean();

header('Content-Type: application/json');

$name = trim($_POST['name'] ?? '');

if (empty($name)) {
    echo json_encode(['success' => false, 'message' => 'Category name is required.']);
    exit;
}

$stmt = mysqli_prepare($conn, "INSERT INTO categories (name) VALUES (?)");
mysqli_stmt_bind_param($stmt, 's', $name);

if (mysqli_stmt_execute($stmt)) {
    echo json_encode(['success' => true, 'message' => 'Category added successfully.']);
} else {
    // duplicate entry check
    if (mysqli_errno($conn) == 1062) {
        echo json_encode(['success' => false, 'message' => 'Category already exists.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error: ' . mysqli_error($conn)]);
    }
}
?>
