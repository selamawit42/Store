<?php
ob_start();
session_start();
include "config.php";
ob_clean();

header('Content-Type: application/json');

$requested_role = $_GET['role'] ?? '';

// ── ADMIN ─────────────────────────────────────────────────────────────────────
if (($requested_role === 'admin' || $requested_role === '') && isset($_SESSION['admin'])) {

    $username = $_SESSION['admin'];
    $stmt = mysqli_prepare($conn, "SELECT id, username, profile FROM admins WHERE username = ?");
    mysqli_stmt_bind_param($stmt, 's', $username);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($row) {
        echo json_encode([
            'success'  => true,
            'role'     => 'admin',
            'id'       => (int)$row['id'],
            'username' => $row['username'],
            'photo'    => $row['profile'] ?? '',
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Admin not found.']);
    }

// ── EMPLOYEE ──────────────────────────────────────────────────────────────────
} elseif (($requested_role === 'employee' || $requested_role === '') && isset($_SESSION['employee'])) {

    $username = $_SESSION['employee'];
    $stmt = mysqli_prepare($conn, "SELECT id, name, username, phone, email, profile FROM employees WHERE username = ?");
    mysqli_stmt_bind_param($stmt, 's', $username);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($row) {
        echo json_encode([
            'success'  => true,
            'role'     => 'employee',
            'id'       => (int)$row['id'],
            'name'     => $row['name']     ?? '',
            'username' => $row['username'] ?? '',
            'phone'    => $row['phone']    ?? '',
            'email'    => $row['email']    ?? '',
            'photo'    => $row['profile']  ?? '',
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Employee not found.']);
    }

} else {
    echo json_encode(['success' => false, 'message' => 'Not logged in.']);
}
?>
