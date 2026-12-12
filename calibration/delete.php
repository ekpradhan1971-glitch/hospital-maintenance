
<?php
session_start();

require_once "../config/permissions.php";

requireRole(['Admin']);

require_once "../config/db.php";


require_once "../config/db.php";

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$id = (int) $_GET['id'];

$stmt = $conn->prepare("
    SELECT calibration.*, equipment.equipment_name,
           equipment.equipment_code
    FROM calibration
    JOIN equipment ON calibration.equipment_id = equipment.id
    WHERE calibration.id = ?
");

$stmt->execute([$id]);
$calibration = $stmt->fetch();

if (!$calibration) {
    header("Location: index.php");
    exit();
}

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $error = "Invalid request. Please try again.";
    } else {

        $delete = $conn->prepare(
            "DELETE FROM calibration WHERE id = ?"
        );

        $delete->execute([$id]);

        header("Location: index.php?success=deleted");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Delete Calibration</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f7fb;
            margin: 0;
            padding: 40px;
        }

        .container {
            max-width: 550px;
            margin: 60px auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        h2 {
            color: #dc3545;
        }

        p {
            color: #555;
            line-height: 1.7;
        }

        .details {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
        }

        button {
            background: #dc3545;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 6px;
            cursor: pointer;
        }

        .cancel {
            display: inline-block;
            background: #6c757d;
            color: white;
            padding: 12px 20px;
            border-radius: 6px;
            text-decoration: none;
            margin-left: 8px;
        }

        .error {
            color: #dc3545;
        }
    </style>
</head>

<body>

<div class="container">

    <h2>Delete Calibration Record</h2>

    <p>Are you sure you want to delete this calibration record?</p>

    <div class="details">
        <strong>Equipment:</strong>
        <?= htmlspecialchars($calibration['equipment_name']) ?>
        <br>

        <strong>Equipment Code:</strong>
        <?= htmlspecialchars($calibration['equipment_code']) ?>
        <br>

        <strong>Certificate Number:</strong>
        <?= htmlspecialchars($calibration['certificate_number'] ?? 'N/A') ?>
        <br>

        <strong>Calibration Date:</strong>
        <?= htmlspecialchars($calibration['calibration_date']) ?>
    </div>

    <?php if ($error): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
        >

        <button type="submit">Yes, Delete Record</button>

        <a href="index.php" class="cancel">Cancel</a>

    </form>

</div>

</body>
</html>
