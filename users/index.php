
<?php
session_start();

// Check whether the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Only Admin can access this page
if ($_SESSION['role'] !== 'Admin') {
    die("Access Denied! Only Admin can manage users.");
}

// Connect to database
require_once "../config/db.php";

// Fetch all users
$sql = "SELECT id, full_name, username, role, status, created_at
        FROM users
        ORDER BY id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute();

$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>User Management | MedCare</title>

<style>
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: Arial, sans-serif;
    background: #f4f7fb;
    color: #26384a;
}

.container {
    max-width: 1200px;
    margin: 40px auto;
    padding: 20px;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 25px;
}

.header h1 {
    font-size: 27px;
    color: #173b55;
}

.header p {
    color: #7b8997;
    margin-top: 8px;
}

.add-btn {
    background: #078b88;
    color: white;
    padding: 12px 20px;
    text-decoration: none;
    border-radius: 7px;
    font-weight: bold;
}

.add-btn:hover {
    background: #066e6c;
}

.table-card {
    background: white;
    padding: 22px;
    border-radius: 12px;
    box-shadow: 0 4px 18px #142d4310;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 750px;
}

th, td {
    padding: 15px;
    text-align: left;
    border-bottom: 1px solid #edf0f4;
}

th {
    background: #f7fafc;
    color: #536577;
    font-size: 13px;
}

td {
    font-size: 14px;
}

.badge {
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.active {
    background: #dcfce7;
    color: #15803d;
}

.inactive {
    background: #fee2e2;
    color: #b91c1c;
}

.role {
    background: #e0f2fe;
    color: #0369a1;
}

.edit-btn {
    color: #078b88;
    text-decoration: none;
    font-weight: bold;
}

.empty {
    text-align: center;
    padding: 30px;
    color: #8492a0;
}

@media(max-width: 600px) {
    .container {
        margin: 15px auto;
        padding: 12px;
    }

    .header h1 {
        font-size: 22px;
    }
}
</style>
</head>

<body>

<div class="container">

    <div class="header">
        <div>
            <h1>User Management</h1>
            <p>Manage hospital system users and their roles.</p>
        </div>

        <a href="add.php" class="add-btn">
            + Add New User
        </a>
    </div>

    <div class="table-card">

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Full Name</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Created At</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

            <?php if (count($users) > 0): ?>

                <?php foreach ($users as $user): ?>

                <tr>
                    <td><?= htmlspecialchars($user['id']) ?></td>

                    <td><?= htmlspecialchars($user['full_name']) ?></td>

                    <td><?= htmlspecialchars($user['username']) ?></td>

                    <td>
                        <span class="badge role">
                            <?= htmlspecialchars($user['role']) ?>
                        </span>
                    </td>

                    <td>
                        <span class="badge <?= $user['status'] === 'Active' ? 'active' : 'inactive' ?>">
                            <?= htmlspecialchars($user['status']) ?>
                        </span>
                    </td>

                    <td><?= htmlspecialchars($user['created_at']) ?></td>

                    <td>
                        <a class="edit-btn"
   href="edit.php?id=<?= (int)$user['id'] ?>">
   Edit
</a>

<form method="POST" action="toggle_status.php"
      style="display:inline;">

    <input type="hidden" name="id"
           value="<?= (int)$user['id'] ?>">

    <input type="hidden" name="csrf_token"
           value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

    <button type="submit"
            style="width:auto; margin:0 0 0 8px; padding:7px 10px;
            background:<?= $user['status'] === 'Active' ? '#dc2626' : '#078b88' ?>;">

        <?= $user['status'] === 'Active' ? 'Deactivate' : 'Activate' ?>

    </button>
</form>
                    </td>
                </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="7" class="empty">
                        No users found.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>

    </div>

</div>

</body>
</html>
