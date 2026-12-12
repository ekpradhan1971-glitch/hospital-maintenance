
<?php

// Check whether the current user has permission
function requireRole(array $allowedRoles): void
{
    // Check login
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../login.php");
        exit();
    }

    // Check user role
    if (!in_array($_SESSION['role'] ?? '', $allowedRoles, true)) {

        http_response_code(403);

        echo "<h1>403 - Access Denied</h1>";
        echo "<p>You do not have permission to access this page.</p>";

        exit();
    }
}
?>
