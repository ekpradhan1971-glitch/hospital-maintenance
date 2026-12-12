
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

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    die("Invalid user ID.");
}

// Get existing user
$stmt = $conn->prepare(
    "SELECT id, full_name, username, role, status
     FROM users WHERE id = :id"
);

$stmt->execute(['id' => $id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("User not found.");
}

$allowedRoles = ['Admin', 'Technician', 'Biomedical Engineer', 'Staff'];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST['full_name'] ?? "");
    $username = trim($_POST['username'] ?? "");
    $role = $_POST['role'] ?? "";
    $status = $_POST['status'] ?? "";
    $password = $_POST['password'] ?? "";

    if ($full_name === "" || $username === "" ||
        !in_array($role, $allowedRoles, true) ||
        !in_array($status, ['Active', 'Inactive'], true)) {

        $message = "Please enter valid details.";

    } elseif (strlen($password) > 0 && strlen($password) < 8) {

        $message = "New password must contain at least 8 characters.";

    } else {

        // Check duplicate username
        $check = $conn->prepare(
            "SELECT id FROM users
             WHERE username = :username AND id != :id"
        );

        $check->execute([
            'username' => $username,
            'id' => $id
        ]);

        if ($check->fetch()) {

            $message = "This username is already taken.";

        } elseif ($id == $_SESSION['user_id'] && $status === 'Inactive') {

            $message = "You cannot deactivate your own account.";

        } else {

            if ($password !== "") {

                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                $sql = "UPDATE users
                        SET full_name = :full_name,
                            username = :username,
                            password = :password,
                            role = :role,
                            status = :status
                        WHERE id = :id";

                $stmt = $conn->prepare($sql);

                $stmt->execute([
                    'full_name' => $full_name,
                    'username' => $username,
                    'password' => $hashedPassword,
                    'role' => $role,
                    'status' => $status,
                    'id' => $id
                ]);

            } else {

                $sql = "UPDATE users
                        SET full_name = :full_name,
                            username = :username,
                            role = :role,
                            status = :status
                        WHERE id = :id";

                $stmt = $conn->prepare($sql);

                $stmt->execute([
                    'full_name' => $full_name,
                    'username' => $username,
                    'role' => $role,
                    'status' => $status,
                    'id' => $id
                ]);
            }

            // Refresh session if Admin edits their own account
            if ($id == $_SESSION['user_id']) {
                $_SESSION['full_name'] = $full_name;
                $_SESSION['username'] = $username;
                $_SESSION['role'] = $role;
            }

            header("Location: index.php?updated=1");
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
<title>Edit User | MedCare</title>

<style>
* { box-sizing: border-box; }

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

h1 { color: #173b55; }

p { color: #788899; }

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
}

button {
    width: 100%;
    margin-top: 25px;
    padding: 13px;
    background: #078b88;
    color: white;
    border: none;
    border-radius: 7px;
    font-weight: bold;
    cursor: pointer;
}

.back {
    display: inline-block;
    margin-top: 18px;
    color: #078b88;
    text-decoration: none;
}

.message {
    background: #fee2e2;
    color: #b91c1c;
    padding: 12px;
    border-radius: 7px;
    margin: 15px 0;
}

@media(max-width: 600px) {
    .container { margin: 15px auto; padding: 12px; }
    .card { padding: 22px; }
}
</style>
</head>

<body>

<div class="container">

<div class="card">

<h1>Edit User</h1>
<p>Update hospital user account details.</p>

<?php if ($message !== ""): ?>
    <div class="message">
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<form method="POST">

<label>Full Name</label>
<input type="text" name="full_name"
value="<?= htmlspecialchars($user['full_name']) ?>"
maxlength="100" required>

<label>Username</label>
<input type="text" name="username"
value="<?= htmlspecialchars($user['username']) ?>"
maxlength="50" required>

<label>New Password</label>
<input type="password" name="password"
placeholder="Leave blank to keep current password"
minlength="8">

<label>User Role</label>
<select name="role" required>
<?php foreach ($allowedRoles as $r): ?>
<option value="<?= htmlspecialchars($r) ?>"
<?= $user['role'] === $r ? 'selected' : '' ?>>
<?= htmlspecialchars($r) ?>
</option>
<?php endforeach; ?>
</select>

<label>Account Status</label>
<select name="status" required>
<option value="Active"
<?= $user['status'] === 'Active' ? 'selected' : '' ?>>
Active
</option>

<option value="Inactive"
<?= $user['status'] === 'Inactive' ? 'selected' : '' ?>>
Inactive
</option>
</select>

<button type="submit">Update User</button>

</form>

<a href="index.php" class="back">← Back to User Management</a>

</div>
</div>

</body>
</html>
