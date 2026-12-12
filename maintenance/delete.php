
<?php
session_start();

require_once "../config/permissions.php";

requireRole(['Admin']);

require_once "../config/db.php";


// Generate CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$error = "";

// Get maintenance ID
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id) {
    header("Location: index.php");
    exit();
}

// Get maintenance record
$stmt = $conn->prepare(
    "SELECT
        maintenance.*,
        equipment.equipment_name,
        equipment.equipment_code
     FROM maintenance
     INNER JOIN equipment
     ON maintenance.equipment_id = equipment.id
     WHERE maintenance.id = :id"
);

$stmt->execute([":id" => $id]);

$maintenance = $stmt->fetch();

if (!$maintenance) {
    header("Location: index.php");
    exit();
}

// Delete only after confirmation
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $error = "Invalid request. Please refresh and try again.";

    } else {

        $deleteStmt = $conn->prepare(
            "DELETE FROM maintenance WHERE id = :id"
        );

        $deleteStmt->execute([":id" => $id]);

        header("Location: index.php?success=deleted");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Delete Maintenance</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f4f7fb;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .delete-card {
            background: white;
            width: 100%;
            max-width: 500px;
            padding: 35px;
            border-radius: 14px;
            text-align: center;
            box-shadow: 0 5px 25px rgba(0,0,0,0.06);
        }

        .warning-icon {
            width: 65px;
            height: 65px;
            border-radius: 50%;
            background: #fee2e2;
            color: #dc2626;
            font-size: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }

        h1 {
            font-size: 24px;
            color: #263445;
            margin-bottom: 12px;
        }

        p {
            color: #718096;
            line-height: 1.6;
            font-size: 14px;
            margin-bottom: 20px;
        }

        .equipment-info {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
            color: #334155;
            line-height: 1.7;
        }

        .buttons {
            display: flex;
            justify-content: center;
            gap: 12px;
        }

        button {
            background: #dc2626;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 7px;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            background: #b91c1c;
        }

        .cancel {
            background: #e8edf3;
            color: #475569;
            padding: 12px 20px;
            border-radius: 7px;
            text-decoration: none;
            font-size: 14px;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        @media (max-width: 450px) {
            .buttons {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

<div class="delete-card">

    <div class="warning-icon">!</div>

    <h1>Delete Maintenance?</h1>

    <p>
        Are you sure you want to delete this maintenance record?
        This action cannot be undone.
    </p>

    <div class="equipment-info">

        <strong>Equipment:</strong>
        <?= htmlspecialchars($maintenance["equipment_name"]) ?>
        <br>

        <strong>Equipment Code:</strong>
        <?= htmlspecialchars($maintenance["equipment_code"]) ?>
        <br>

        <strong>Maintenance Type:</strong>
        <?= htmlspecialchars($maintenance["maintenance_type"]) ?>
        <br>

        <strong>Scheduled Date:</strong>
        <?= htmlspecialchars($maintenance["scheduled_date"]) ?>

    </div>

    <?php if ($error != ""): ?>
        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <div class="buttons">

        <form method="POST">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
            >

            <button type="submit">
                Yes, Delete
            </button>
        </form>

        <a href="index.php" class="cancel">
            Cancel
        </a>

    </div>

</div>

</body>
</html>
