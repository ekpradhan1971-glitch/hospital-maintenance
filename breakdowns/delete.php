
<?php
session_start();

require_once "../config/permissions.php";

requireRole(['Admin']);

require_once "../config/db.php";


// Check ticket ID
if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$id = (int) $_GET['id'];

// Fetch ticket details
$stmt = $conn->prepare("
    SELECT
        breakdown_tickets.*,
        equipment.equipment_name,
        equipment.equipment_code
    FROM breakdown_tickets
    JOIN equipment
        ON breakdown_tickets.equipment_id = equipment.id
    WHERE breakdown_tickets.id = ?
");

$stmt->execute([$id]);
$ticket = $stmt->fetch();

// If ticket does not exist
if (!$ticket) {
    header("Location: index.php");
    exit();
}

// Create CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = "";

// Delete after confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $error = "Invalid request. Please try again.";
    } else {

        $delete = $conn->prepare(
            "DELETE FROM breakdown_tickets WHERE id = ?"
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
    <title>Delete Breakdown Ticket</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f7fb;
            margin: 0;
            padding: 30px;
            color: #263445;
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

    <h2>Delete Breakdown Ticket</h2>

    <p>
        Are you sure you want to delete this breakdown ticket?
    </p>

    <div class="details">

        <strong>Ticket ID:</strong>
        <?= (int)$ticket['id'] ?>
        <br>

        <strong>Equipment:</strong>
        <?= htmlspecialchars($ticket['equipment_name']) ?>
        <br>

        <strong>Equipment Code:</strong>
        <?= htmlspecialchars($ticket['equipment_code']) ?>
        <br>

        <strong>Reported By:</strong>
        <?= htmlspecialchars($ticket['reported_by']) ?>
        <br>

        <strong>Priority:</strong>
        <?= htmlspecialchars($ticket['priority']) ?>
        <br>

        <strong>Status:</strong>
        <?= htmlspecialchars($ticket['status']) ?>

    </div>

    <?php if ($error): ?>
        <p class="error">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php endif; ?>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
        >

        <button type="submit">
            Yes, Delete Ticket
        </button>

        <a href="index.php" class="cancel">
            Cancel
        </a>

    </form>

</div>

</body>
</html>
