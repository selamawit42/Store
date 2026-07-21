<?php

ob_start();
session_start();
include "config.php";
ob_clean();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');

if (empty($username) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Username and password are required.']);
    exit;
}

session_unset();

// ── Check admins table first ──────────────────────
$stmt = mysqli_prepare($conn, "SELECT id, username FROM admins WHERE username = ? AND password = ?");
mysqli_stmt_bind_param($stmt, 'ss', $username, $password);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if ($row) {
    $_SESSION['admin']    = $row['username'];
    $_SESSION['admin_id'] = (int)$row['id'];
    echo json_encode(['success' => true, 'redirect' => 'admin/admin.html']);
    exit;
}

// ── Check employees table ─────────────────────────
$stmt = mysqli_prepare($conn, "SELECT id, username FROM employees WHERE username = ? AND password = ?");
mysqli_stmt_bind_param($stmt, 'ss', $username, $password);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if ($row) {
    $_SESSION['employee']    = $row['username'];
    $_SESSION['employee_id'] = (int)$row['id'];
    echo json_encode(['success' => true, 'redirect' => 'employee/emp.html']);
    exit;
}

// ── Not found in either table ─────────────────────
echo json_encode(['success' => false, 'message' => 'Invalid username or password.']);
?>
