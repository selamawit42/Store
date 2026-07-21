<?php
include "config.php";

header('Content-Type: application/json');

if (!$conn) {
    echo json_encode(['error' => 'DB connection failed']);
    exit;
}

// Check which optional columns exist
$haPhone    = mysqli_num_rows(mysqli_query($conn, "SHOW COLUMNS FROM employees LIKE 'phone'"))    > 0;
$hasPhoto   = mysqli_num_rows(mysqli_query($conn, "SHOW COLUMNS FROM employees LIKE 'photo'"))    > 0;
$hasProfile = mysqli_num_rows(mysqli_query($conn, "SHOW COLUMNS FROM employees LIKE 'profile'"))  > 0;
$hasCreated = mysqli_num_rows(mysqli_query($conn, "SHOW COLUMNS FROM employees LIKE 'created_at'")) > 0;

$cols = 'id, username, name';
if ($haPhone)    $cols .= ', phone';
if ($hasPhoto)   $cols .= ', photo';
elseif ($hasProfile) $cols .= ', profile AS photo';
if ($hasCreated) $cols .= ', created_at';

$sql    = "SELECT $cols FROM employees ORDER BY id DESC";
$result = mysqli_query($conn, $sql);

if (!$result) {
    echo json_encode(['error' => mysqli_error($conn)]);
    exit;
}

$employees = [];
while ($row = mysqli_fetch_assoc($result)) {
    $employees[] = $row;
}

echo json_encode($employees);
?>
