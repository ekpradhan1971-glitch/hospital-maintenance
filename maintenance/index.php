
<?php
session_start();

// Check whether admin is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

// Connect to database
require_once "../config/db.php";

// Get all maintenance records with equipment details
$sql = "SELECT
            maintenance.*,
            equipment.equipment_name,
            equipment.equipment_code
        FROM maintenance
        INNER JOIN equipment
        ON maintenance.equipment_id = equipment.id
        ORDER BY maintenance.id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute();

$maintenanceList = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Maintenance Management</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f4f7fb;
            padding: 30px;
            color: #263445;
        }

        .container {
            max-width: 1250px;
            margin: auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        .header h1 {
            font-size: 27px;
            margin-bottom: 8px;
        }

        .header p {
            color: #718096;
            font-size: 14px;
        }

        .add-btn {
            background: #0d9488;
            color: white;
            padding: 12px 20px;
            text-decoration: none;
            border-radius: 7px;
            font-weight: bold;
        }

        .add-btn:hover {
            background: #0f766e;
        }

        .table-card {
            background: white;
            border-radius: 12px;
            padding: 22px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.04);
            overflow-x: auto;
        }

        .table-heading {
            font-size: 18px;
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        th {
            background: #f1f5f9;
            color: #526174;
            text-align: left;
            padding: 14px;
            font-size: 13px;
        }

        td {
            padding: 15px 14px;
            border-bottom: 1px solid #edf0f4;
            font-size: 13px;
        }

        tr:hover td {
            background: #fafcfe;
        }

        .type {
            color: #2563eb;
            font-weight: bold;
        }

        .status {
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            display: inline-block;
        }

        .Scheduled {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .In-Progress {
            background: #fef3c7;
            color: #92400e;
        }

        .Completed {
            background: #dcfce7;
            color: #166534;
        }

        .Cancelled {
            background: #fee2e2;
            color: #991b1b;
        }

        .empty {
            text-align: center;
            padding: 35px;
            color: #718096;
        }

        .actions a {
            text-decoration: none;
            font-weight: bold;
            margin-right: 10px;
        }

        .edit {
            color: #2563eb;
        }

        .delete {
            color: #dc2626;
        }

        .back {
            display: inline-block;
            margin-top: 22px;
            color: #0d9488;
            text-decoration: none;
            font-weight: bold;
        }

        @media (max-width: 600px) {
            body {
                padding: 15px;
            }

            .header h1 {
                font-size: 22px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <!-- PAGE HEADER -->
    <div class="header">
        <div>
            <h1>Maintenance Management</h1>
            <p>Schedule and monitor hospital equipment maintenance.</p>
        </div>

        <?php
if (in_array($_SESSION['role'], ['Admin', 'Biomedical Engineer', 'Technician'], true)) {
?>
<a href="add.php" class="add-btn">
    + Add Maintenance
</a>
<?php
}
?>
    </div>

    <!-- MAINTENANCE TABLE -->
    <div class="table-card">

        <h2 class="table-heading">Maintenance Records</h2>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Equipment</th>
                    <th>Type</th>
                    <th>Scheduled Date</th>
                    <th>Technician</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

            <?php if (count($maintenanceList) > 0): ?>

                <?php foreach ($maintenanceList as $row): ?>

                    <tr>
                        <td><?= htmlspecialchars($row["id"]) ?></td>

                        <td>
                            <strong>
                                <?= htmlspecialchars($row["equipment_name"]) ?>
                            </strong>
                            <br>
                            <small>
                                <?= htmlspecialchars($row["equipment_code"]) ?>
                            </small>
                        </td>

                        <td class="type">
                            <?= htmlspecialchars($row["maintenance_type"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row["scheduled_date"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row["technician_name"] ?? "Not Assigned") ?>
                        </td>

                        <td>
                            <?php
                            $statusClass = str_replace(
                                " ",
                                "-",
                                $row["status"]
                            );
                            ?>

                            <span class="status <?= htmlspecialchars($statusClass) ?>">
                                <?= htmlspecialchars($row["status"]) ?>
                            </span>
                        </td>

                        <td class="actions">
                           <?php
if (in_array($_SESSION['role'], ['Admin', 'Biomedical Engineer', 'Technician'], true)) {
?>

<a href="edit.php?id=<?= (int)$row['id'] ?>" class="edit-btn">
    Edit
</a>

<?php
if ($_SESSION['role'] === 'Admin') {
?>

<a href="delete.php?id=<?= (int)$row['id'] ?>" class="delete-btn">
    Delete
</a>

<?php
}
}
?>
                        </td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="7" class="empty">
                        No maintenance records found.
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
