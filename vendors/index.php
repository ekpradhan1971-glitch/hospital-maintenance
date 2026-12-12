
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db.php";

// Get all vendors from database
$stmt = $conn->prepare("
    SELECT * FROM vendors
    ORDER BY id DESC
");

$stmt->execute();
$vendors = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Vendor Management</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f4f7fb;
            margin: 0;
            padding: 30px;
            color: #263445;
        }

        .container {
            max-width: 1200px;
            margin: auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }

        h1 {
            color: #17324d;
            margin: 0;
        }

        .add-btn {
            background: #0d9488;
            color: white;
            padding: 12px 18px;
            text-decoration: none;
            border-radius: 7px;
        }

        .table-box {
            background: white;
            padding: 20px;
            border-radius: 12px;
            overflow-x: auto;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        th, td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #e8edf2;
        }

        th {
            background: #f0f5f8;
            color: #34495e;
        }

        .action {
            text-decoration: none;
            margin-right: 10px;
            font-weight: bold;
        }

        .edit {
            color: #0d9488;
        }

        .delete {
            color: #dc3545;
        }

        .empty {
            text-align: center;
            padding: 30px;
            color: #777;
        }

        .back {
            display: inline-block;
            margin-top: 20px;
            color: #0d9488;
            text-decoration: none;
        }

        .services {
            max-width: 220px;
            white-space: normal;
        }
    </style>
</head>

<body>

<div class="container">

    <div class="header">
        <div>
            <h1>Vendor Management</h1>
            <p>Manage hospital equipment service providers.</p>
        </div>

        <?php
if ($_SESSION['role'] === 'Admin') {
?>

<a href="add.php" class="add-btn">
    + Add Vendor
</a>

<?php
}
?>
    </div>

    <div class="table-box">

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Vendor Name</th>
                    <th>Contact Person</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>Services</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

            <?php if (count($vendors) > 0): ?>

                <?php foreach ($vendors as $vendor): ?>

                    <tr>
                        <td><?= (int)$vendor['id'] ?></td>

                        <td>
                            <strong>
                                <?= htmlspecialchars($vendor['vendor_name']) ?>
                            </strong>
                        </td>

                        <td>
                            <?= htmlspecialchars($vendor['contact_person'] ?? 'N/A') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($vendor['phone'] ?? 'N/A') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($vendor['email'] ?? 'N/A') ?>
                        </td>

                        <td class="services">
                            <?= htmlspecialchars($vendor['services_provided'] ?? 'N/A') ?>
                        </td>

                        <td>
                            <?php
if ($_SESSION['role'] === 'Admin') {
?>

<a href="edit.php?id=<?= (int)$vendor['id'] ?>" class="edit-btn">
    Edit
</a>

<a href="delete.php?id=<?= (int)$vendor['id'] ?>" class="delete-btn">
    Delete
</a>

<?php
}
?>
                        </td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="7" class="empty">
                        No vendors registered yet.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>

    </div>

    <a href="../dashboard.php" class="back">
        ← Back to Dashboard
    </a>

</div>

</body>
</html>
