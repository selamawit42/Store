<?php

ob_start();
include "config.php";
ob_clean();

header('Content-Type: application/json');

$id = $_POST['id'] ?? 0;

if (!$id) {
    echo json_encode(['success' => false, 'message' => 'Invalid item ID.']);
    exit;
}

$stmt = mysqli_prepare($conn, "DELETE FROM items WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);

if (mysqli_stmt_execute($stmt)) {
    echo json_encode(['success' => true, 'message' => 'Item deleted successfully.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Delete failed: ' . mysqli_error($conn)]);
}
?>
