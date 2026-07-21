<?php
ob_start();
session_start();
include "config.php";
ob_clean();

header('Content-Type: application/json');

$role = trim($_POST['role'] ?? '');
$id   = intval($_POST['id'] ?? 0);

if (!$id || !$role) {
    echo json_encode(['success' => false, 'message' => 'Invalid request. id=' . $id . ', role=' . $role]);
    exit;
}

$new_username = trim($_POST['username'] ?? '');
$new_password = trim($_POST['password'] ?? '');

if (empty($new_username)) {
    echo json_encode(['success' => false, 'message' => 'Username cannot be empty.']);
    exit;
}

// Verify session ownership
if ($role === 'admin') {
    if (!isset($_SESSION['admin'])) {
        echo json_encode(['success' => false, 'message' => 'Not logged in as admin.']);
        exit;
    }
    $check = mysqli_prepare($conn, "SELECT id FROM admins WHERE id = ? AND username = ?");
    mysqli_stmt_bind_param($check, 'is', $id, $_SESSION['admin']);
    mysqli_stmt_execute($check);
    if (!mysqli_fetch_assoc(mysqli_stmt_get_result($check))) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized profile update.']);
        exit;
    }
} elseif ($role === 'employee') {
    if (!isset($_SESSION['employee'])) {
        echo json_encode(['success' => false, 'message' => 'Not logged in as employee.']);
        exit;
    }
    $check = mysqli_prepare($conn, "SELECT id FROM employees WHERE id = ? AND username = ?");
    mysqli_stmt_bind_param($check, 'is', $id, $_SESSION['employee']);
    mysqli_stmt_execute($check);
    if (!mysqli_fetch_assoc(mysqli_stmt_get_result($check))) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized profile update.']);
        exit;
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid role: ' . $role]);
    exit;
}

// Handle photo upload
$photo_path = '';
if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
    $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $mime    = mime_content_type($_FILES['photo']['tmp_name']);

    if (!in_array($mime, $allowed)) {
        echo json_encode(['success' => false, 'message' => 'Only JPG, PNG, GIF, WEBP images allowed.']);
        exit;
    }

    $ext        = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
    $filename   = 'profile_' . $role . '_' . $id . '_' . time() . '.' . $ext;
    $upload_dir = __DIR__ . '/../assets/images/profiles/';

    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_dir . $filename)) {
        $photo_path = 'assets/images/profiles/' . $filename;
    } else {
        echo json_encode(['success' => false, 'message' => 'Photo upload failed. Check folder permissions.']);
        exit;
    }
}

// ── ADMIN ────────────────────────────────────────────────────────────────────
if ($role === 'admin') {

    $sets   = ['username = ?'];
    $types  = 's';
    $params = [$new_username];

    if ($new_password !== '') {
        $sets[]   = 'password = ?';
        $types   .= 's';
        $params[] = $new_password;
    }
    if ($photo_path !== '') {
        $sets[]   = 'profile = ?';   // admins table uses column: profile
        $types   .= 's';
        $params[] = $photo_path;
    }

    $types   .= 'i';
    $params[] = $id;

    $sql  = "UPDATE admins SET " . implode(', ', $sets) . " WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);

    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['admin'] = $new_username;
        echo json_encode(['success' => true, 'message' => 'Profile updated successfully.', 'photo' => $photo_path]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Update failed: ' . mysqli_error($conn)]);
    }

// ── EMPLOYEE ─────────────────────────────────────────────────────────────────
} elseif ($role === 'employee') {

    // Keep existing name/email if not submitted
    $existing = mysqli_prepare($conn, "SELECT name, email FROM employees WHERE id = ?");
    mysqli_stmt_bind_param($existing, 'i', $id);
    mysqli_stmt_execute($existing);
    $current  = mysqli_fetch_assoc(mysqli_stmt_get_result($existing)) ?: ['name' => '', 'email' => ''];

    $name  = trim($_POST['name'] ?? '');
    if ($name === '') $name = $current['name'] !== '' ? $current['name'] : $new_username;

    $phone = trim($_POST['phone']  ?? '');
    $email = trim($_POST['email']  ?? '');
    if ($email === '') $email = $current['email'] ?? '';

    $sets   = ['username = ?', 'name = ?', 'phone = ?', 'email = ?'];
    $types  = 'ssss';
    $params = [$new_username, $name, $phone, $email];

    if ($new_password !== '') {
        $sets[]   = 'password = ?';
        $types   .= 's';
        $params[] = $new_password;
    }
    if ($photo_path !== '') {
        $sets[]   = 'profile = ?';   // employees table uses column: profile
        $types   .= 's';
        $params[] = $photo_path;
    }

    $types   .= 'i';
    $params[] = $id;

    $sql  = "UPDATE employees SET " . implode(', ', $sets) . " WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);

    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['employee'] = $new_username;
        echo json_encode(['success' => true, 'message' => 'Profile updated successfully.', 'photo' => $photo_path]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Update failed: ' . mysqli_error($conn)]);
    }
}
?>
