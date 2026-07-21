<?php

ob_start();
include "config.php";
ob_clean();

header('Content-Type: application/json');

$id   = intval($_POST['id']   ?? 0);
$name = trim($_POST['name']   ?? '');

if (!$id || empty($name)) {
    echo json_encode(['success' => false, 'message' => 'Invalid data.']);
    exit;
}

$stmt = mysqli_prepare($conn, "UPDATE categories SET name = ? WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'si', $name, $id);

if (mysqli_stmt_execute($stmt)) {
    echo json_encode(['success' => true, 'message' => 'Category updated successfully.']);
} else {
    if (mysqli_errno($conn) == 1062) {
        echo json_encode(['success' => false, 'message' => 'Category name already exists.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Update failed: ' . mysqli_error($conn)]);
    }
}
?>
