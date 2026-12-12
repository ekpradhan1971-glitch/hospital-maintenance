
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

if ($_SESSION['role'] !== 'Admin') {
    die("Access Denied!");
}

require_once "../config/db.php";

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST['full_name'] ?? "");
    $username = trim($_POST['username'] ?? "");
    $password = $_POST['password'] ?? "";
    $role = $_POST['role'] ?? "";

    $allowedRoles = ['Admin', 'Technician', 'Biomedical Engineer', 'Staff'];

    if ($full_name === "" || $username === "" || $password === "" || !in_array($role, $allowedRoles, true)) {
        $message = "Please fill in all fields correctly.";
        $messageType = "error";

    } elseif (strlen($password) < 8) {
        $message = "Password must contain at least 8 characters.";
        $messageType = "error";

    } else {

        // Check whether username already exists
        $check = $conn->prepare(
            "SELECT id FROM users WHERE username = :username"
        );

        $check->execute(['username' => $username]);

        if ($check->fetch()) {

            $message = "This username already exists.";
            $messageType = "error";

        } else {

            // Securely hash the password
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            // Insert new user
            $sql = "INSERT INTO users
                    (full_name, username, password, role, status)
                    VALUES
                    (:full_name, :username, :password, :role, 'Active')";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                'full_name' => $full_name,
                'username' => $username,
                'password' => $hashedPassword,
                'role' => $role
            ]);

            header("Location: index.php?added=1");
            exit();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Add User | MedCare</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f4f7fb;
    color: #26384a;
}

.container {
    max-width: 650px;
    margin: 40px auto;
    padding: 20px;
}

.card {
    background: white;
    padding: 30px;
    border-radius: 14px;
    box-shadow: 0 4px 18px #142d4310;
}

h1 {
    color: #173b55;
    margin-top: 0;
}

p {
    color: #788899;
    margin-bottom: 25px;
}

label {
    display: block;
    margin: 17px 0 8px;
    font-weight: bold;
    font-size: 14px;
}

input, select {
    width: 100%;
    padding: 12px;
    border: 1px solid #dce3eb;
    border-radius: 7px;
    font-size: 14px;
}

input:focus, select:focus {
    outline: none;
    border-color: #078b88;
}

button {
    width: 100%;
    margin-top: 25px;
    padding: 13px;
    background: #078b88;
    color: white;
    border: none;
    border-radius: 7px;
    font-size: 15px;
    font-weight: bold;
    cursor: pointer;
}

button:hover {
    background: #066e6c;
}

.back {
    display: inline-block;
    margin-top: 18px;
    color: #078b88;
    text-decoration: none;
}

.message {
    padding: 12px;
    border-radius: 7px;
    margin-bottom: 15px;
}

.error {
    background: #fee2e2;
    color: #b91c1c;
}

@media(max-width: 600px) {
    .container {
        margin: 15px auto;
        padding: 12px;
    }

    .card {
        padding: 22px;
    }
}
</style>
</head>

<body>

<div class="container">

    <div class="card">

        <h1>Add New User</h1>

        <p>Create a new hospital system account.</p>

        <?php if ($message !== ""): ?>
            <div class="message error">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <label>Full Name</label>
            <input type="text" name="full_name"
                   placeholder="Enter full name"
                   maxlength="100" required>

            <label>Username</label>
            <input type="text" name="username"
                   placeholder="Enter username"
                   maxlength="50" required>

            <label>Password</label>
            <input type="password" name="password"
                   placeholder="Minimum 8 characters"
                   minlength="8" required>

            <label>User Role</label>

            <select name="role" required>
                <option value="">Select Role</option>
                <option value="Technician">Technician</option>
                <option value="Biomedical Engineer">Biomedical Engineer</option>
                <option value="Staff">Staff</option>
                <option value="Admin">Admin</option>
            </select>

            <button type="submit">Create User Account</button>

        </form>

        <a href="index.php" class="back">← Back to User Management</a>

    </div>

</div>

</body>
</html>
