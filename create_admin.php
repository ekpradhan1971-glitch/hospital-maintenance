
<?php

// Connect to the database
require_once "config/db.php";

// Administrator details
$full_name = "Hospital Administrator";
$username = "admin";
$password = "Admin@123";

// Convert the password into a secure hash
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

try {

    // Prepare the SQL query
    $sql = "INSERT INTO users (full_name, username, password, role, status)
            VALUES (:full_name, :username, :password, 'Admin', 'Active')";

    // Prepare the query using PDO
    $stmt = $conn->prepare($sql);

    // Insert the administrator details
    $stmt->execute([
        ':full_name' => $full_name,
        ':username' => $username,
        ':password' => $hashed_password
    ]);

    echo "Administrator account created successfully!";

} catch (PDOException $e) {

    echo "Error: " . $e->getMessage();

}

?>
