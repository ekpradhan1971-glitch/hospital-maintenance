<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db.php";

// Get all breakdown tickets and equipment details
$sql = "
    SELECT
        breakdown_tickets.*,
        equipment.equipment_name,
        equipment.equipment_code
    FROM breakdown_tickets
    JOIN equipment
        ON breakdown_tickets.equipment_id = equipment.id
    ORDER BY breakdown_tickets.reported_date DESC
";

$stmt = $conn->prepare($sql);
$stmt->execute();
$tickets = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Breakdown Management</title>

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
            gap: 15px;
            flex-wrap: wrap;
        }

        h1 {
            margin: 0;
            color: #17324d;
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
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.05);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 950px;
        }

        th,
        td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #e8edf2;
        }

        th {
            background: #f0f5f8;
            color: #34495e;
        }

        .badge {
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            display: inline-block;
        }

        .critical {
            background: #fee2e2;
            color: #b91c1c;
        }

        .high {
            background: #ffedd5;
            color: #c2410c;
        }

        .medium {
            background: #fef3c7;
            color: #92400e;
        }

        .low {
            background: #dcfce7;
            color: #166534;
        }

        .open {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .assigned {
            background: #ede9fe;
            color: #6d28d9;
        }

        .progress {
            background: #cffafe;
            color: #155e75;
        }

        .resolved {
            background: #dcfce7;
            color: #166534;
        }

        .closed {
            background: #e5e7eb;
            color: #374151;
        }

        .action {
            text-decoration: none;
            margin-right: 8px;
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
    </style>
</head>

<body>

    <div class="container">

        <div class="header">
            <div>
                <h1>Breakdown Tickets</h1>
                <p>Manage equipment complaints and repair requests.</p>
            </div>

           <?php
if (in_array($_SESSION['role'], ['Admin', 'Biomedical Engineer', 'Technician'], true)) {
?>

<a href="add.php" class="add-btn">
    + Add Breakdown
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
                        <th>Equipment</th>
                        <th>Reported By</th>
                        <th>Priority</th>
                        <th>Reported Date</th>
                        <th>Assigned To</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($tickets) > 0): ?>

                        <?php foreach ($tickets as $ticket): ?>

                            <tr>
                                <td><?= (int)$ticket['id'] ?></td>

                                <td>
                                    <strong>
                                        <?= htmlspecialchars($ticket['equipment_name']) ?>
                                    </strong>
                                    <br>
                                    <small>
                                        <?= htmlspecialchars($ticket['equipment_code']) ?>
                                    </small>
                                </td>

                                <td>
                                    <?= htmlspecialchars($ticket['reported_by']) ?>
                                </td>

                                <td>
                                    <?php
                                    $priority = strtolower($ticket['priority']);
                                    ?>
                                    <span class="badge <?= htmlspecialchars($priority) ?>">
                                        <?= htmlspecialchars($ticket['priority']) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= htmlspecialchars($ticket['reported_date']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($ticket['assigned_to'] ?? 'Not Assigned') ?>
                                </td>

                                <td>
                                    <?php
                                    $status = strtolower(str_replace(' ', '', $ticket['status']));
                                    if ($status === 'inprogress') {
                                        $status = 'progress';
                                    }
                                    ?>
                                    <span class="badge <?= htmlspecialchars($status) ?>">
                                        <?= htmlspecialchars($ticket['status']) ?>
                                    </span>
                                </td>

                                <td>
                                   <?php
if (in_array($_SESSION['role'], ['Admin', 'Biomedical Engineer', 'Technician'], true)) {
?>

<a href="edit.php?id=<?= (int)$ticket['id'] ?>" class="edit-btn">
    Edit
</a>

<?php
if ($_SESSION['role'] === 'Admin') {
?>

<a href="delete.php?id=<?= (int)$ticket['id'] ?>" class="delete-btn">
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
                            <td colspan="8" class="empty">
                                No breakdown tickets found.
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