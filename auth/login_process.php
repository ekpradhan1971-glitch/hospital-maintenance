
<?php

// Start the session
session_start();

// Connect to the database
require_once "../config/db.php";

// Check whether the form was submitted using POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Get username and password from the login form
    $username = trim($_POST["username"]);
    $password = $_POST["password"];

    // Find the user with the entered username
    $sql = "SELECT * FROM users WHERE username = :username LIMIT 1";

    // Prepare the SQL statement
    $stmt = $conn->prepare($sql);

    // Execute the query
    $stmt->execute([
        ":username" => $username
    ]);

    // Get the user information
    $user = $stmt->fetch();

    // Verify the password and check account status
    if (
        $user &&
        password_verify($password, $user["password"]) &&
        $user["status"] == "Active"
    ) {

        // Store user information in the session
        session_regenerate_id(true);

        $_SESSION["user_id"] = $user["id"];
        $_SESSION["full_name"] = $user["full_name"];
        $_SESSION["username"] = $user["username"];
        $_SESSION["role"] = $user["role"];

        // Redirect to the dashboard
        header("Location: ../dashboard.php");
        exit();
    } else {

        // Show an error for invalid login details
        echo "<h3>Invalid username or password!</h3>";
        echo '<a href="../login.php">Try Again</a>';
    }
} else {

    // Redirect users who open this file directly
    header("Location: ../login.php");
    exit();
}

?>
