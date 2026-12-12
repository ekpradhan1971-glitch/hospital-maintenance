
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db.php";

// Fetch calibration records with equipment details
$sql = "SELECT
            calibration.*,
            equipment.equipment_name,
            equipment.equipment_code
        FROM calibration
        INNER JOIN equipment
        ON calibration.equipment_id = equipment.id
        ORDER BY calibration.id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute();

$calibrationList = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Calibration Management</title>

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
            max-width: 1300px;
            margin: auto;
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
            border-radius: 7px;
            text-decoration: none;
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
            min-width: 1050px;
            border-collapse: collapse;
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

        .result {
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            display: inline-block;
        }

        .Passed {
            background: #dcfce7;
            color: #166534;
        }

        .Failed {
            background: #fee2e2;
            color: #991b1b;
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

        .empty {
            text-align: center;
            padding: 35px;
            color: #718096;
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

    <div class="header">
        <div>
            <h1>Calibration Management</h1>
            <p>Monitor equipment calibration and certificate records.</p>
        </div>

       <?php
if (in_array($_SESSION['role'], ['Admin', 'Biomedical Engineer'], true)) {
?>

<a href="add.php" class="add-btn">
    + Add Calibration
</a>

<?php
}
?>
    </div>

    <div class="table-card">

        <h2 class="table-heading">Calibration Records</h2>

        <table>

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Equipment</th>
                    <th>Calibration Date</th>
                    <th>Next Due Date</th>
                    <th>Certificate No.</th>
                    <th>Calibrated By</th>
                    <th>Result</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

            <?php if (count($calibrationList) > 0): ?>

                <?php foreach ($calibrationList as $row): ?>

                    <tr>

                        <td>
                            <?= (int)$row["id"] ?>
                        </td>

                        <td>
                            <strong>
                                <?= htmlspecialchars($row["equipment_name"]) ?>
                            </strong>
                            <br>
                            <small>
                                <?= htmlspecialchars($row["equipment_code"]) ?>
                            </small>
                        </td>

                        <td>
                            <?= htmlspecialchars($row["calibration_date"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row["next_due_date"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row["certificate_number"] ?? "N/A") ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row["calibrated_by"] ?? "N/A") ?>
                        </td>

                        <td>
                            <span class="result <?= htmlspecialchars($row["calibration_result"]) ?>">
                                <?= htmlspecialchars($row["calibration_result"]) ?>
                            </span>
                        </td>

                        <td class="actions">
                           <?php
if (in_array($_SESSION['role'], ['Admin', 'Biomedical Engineer'], true)) {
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
                    <td colspan="8" class="empty">
                        No calibration records found.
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
