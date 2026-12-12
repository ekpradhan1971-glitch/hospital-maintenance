
<?php
session_start();

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Only Admin can change user status
if ($_SESSION['role'] !== 'Admin') {
    die("Access Denied!");
}

require_once "../config/db.php";

// Allow only POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit();
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$token = $_POST['csrf_token'] ?? '';

// Check CSRF token
if (!isset($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $token)) {
    die("Invalid request. Please go back and try again.");
}

if (!$id || $id <= 0) {
    die("Invalid user ID.");
}

// Prevent Admin from deactivating their own account
if ($id == $_SESSION['user_id']) {
    die("You cannot deactivate your own account.");
}

// Get current user status
$stmt = $conn->prepare(
    "SELECT status FROM users WHERE id = :id"
);

$stmt->execute(['id' => $id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("User not found.");
}

// Switch status
$newStatus = ($user['status'] === 'Active')
    ? 'Inactive'
    : 'Active';

$update = $conn->prepare(
    "UPDATE users SET status = :status WHERE id = :id"
);

$update->execute([
    'status' => $newStatus,
    'id' => $id
]);

header("Location: index.php?status_updated=1");
exit();
?>
