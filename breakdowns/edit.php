
<?php
session_start();

require_once "../config/permissions.php";

requireRole(['Admin', 'Biomedical Engineer', 'Technician']);

require_once "../config/db.php";

$error = "";

// Check ticket ID
if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$id = (int) $_GET['id'];

// Get existing breakdown ticket
$stmt = $conn->prepare(
    "SELECT * FROM breakdown_tickets WHERE id = ?"
);
$stmt->execute([$id]);

$ticket = $stmt->fetch();

if (!$ticket) {
    header("Location: index.php");
    exit();
}

// Update ticket
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $priority = $_POST['priority'] ?? '';
    $assigned_to = trim($_POST['assigned_to'] ?? '');
    $status = $_POST['status'] ?? '';
    $resolution = trim($_POST['resolution'] ?? '');
    $resolved_date = $_POST['resolved_date'] ?? '';

    $allowedPriorities = ['Low', 'Medium', 'High', 'Critical'];

    $allowedStatuses = [
        'Open',
        'Assigned',
        'In Progress',
        'Resolved',
        'Closed'
    ];

    if (
        !in_array($priority, $allowedPriorities, true) ||
        !in_array($status, $allowedStatuses, true)
    ) {
        $error = "Please select valid priority and status.";
    } elseif (
        $resolved_date !== '' &&
        !DateTime::createFromFormat('!Y-m-d', $resolved_date)
    ) {
        $error = "Please enter a valid resolution date.";
    } else {

        // If resolved date is not entered, save NULL
        $resolved_date = $resolved_date !== ''
            ? $resolved_date
            : null;

        // Update database
        $update = $conn->prepare("
            UPDATE breakdown_tickets
            SET
                priority = ?,
                assigned_to = ?,
                status = ?,
                resolution = ?,
                resolved_date = ?
            WHERE id = ?
        ");

        $update->execute([
            $priority,
            $assigned_to !== '' ? $assigned_to : null,
            $status,
            $resolution !== '' ? $resolution : null,
            $resolved_date,
            $id
        ]);

        header("Location: index.php?success=updated");
        exit();
    }

    // Keep submitted values if validation fails
    $ticket['priority'] = $priority;
    $ticket['assigned_to'] = $assigned_to;
    $ticket['status'] = $status;
    $ticket['resolution'] = $resolution;
    $ticket['resolved_date'] = $resolved_date;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Breakdown Ticket</title>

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
            max-width: 750px;
            margin: 30px auto;
        }

        .form-box {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.06);
        }

        h1 {
            color: #17324d;
            margin-top: 0;
        }

        .subtitle {
            color: #718096;
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin: 18px 0 8px;
            font-weight: bold;
        }

        input, select, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #dce3eb;
            border-radius: 7px;
            font-size: 14px;
        }

        textarea {
            min-height: 110px;
            resize: vertical;
        }

        .submit-btn {
            background: #0d9488;
            color: white;
            border: none;
            padding: 13px 22px;
            border-radius: 7px;
            margin-top: 25px;
            cursor: pointer;
            font-size: 15px;
        }

        .cancel-btn {
            display: inline-block;
            background: #e5e7eb;
            color: #374151;
            padding: 13px 22px;
            border-radius: 7px;
            text-decoration: none;
            margin-left: 8px;
        }

        .error {
            background: #fee2e2;
            color: #b91c1c;
            padding: 12px;
            border-radius: 7px;
        }
    </style>
</head>

<body>

<div class="container">

    <div class="form-box">

        <h1>Edit Breakdown Ticket</h1>

        <p class="subtitle">
            Assign a technician and update the repair progress.
        </p>

        <p>
            <strong>Ticket ID:</strong>
            <?= (int)$ticket['id'] ?>
        </p>

        <p>
            <strong>Reported By:</strong>
            <?= htmlspecialchars($ticket['reported_by']) ?>
        </p>

        <p>
            <strong>Issue:</strong>
            <?= htmlspecialchars($ticket['issue_description']) ?>
        </p>

        <?php if ($error): ?>
            <p class="error">
                <?= htmlspecialchars($error) ?>
            </p>
        <?php endif; ?>

        <form method="POST">

            <label>Priority</label>

            <select name="priority" required>
                <?php foreach (['Low', 'Medium', 'High', 'Critical'] as $p): ?>
                    <option value="<?= $p ?>"
                        <?= $ticket['priority'] === $p ? 'selected' : '' ?>>
                        <?= $p ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Assign Technician</label>

            <input
                type="text"
                name="assigned_to"
                placeholder="Enter technician name"
                value="<?= htmlspecialchars($ticket['assigned_to'] ?? '') ?>"
            >

            <label>Breakdown Status</label>

            <select name="status" required>
                <?php foreach (['Open', 'Assigned', 'In Progress', 'Resolved', 'Closed'] as $s): ?>
                    <option value="<?= htmlspecialchars($s) ?>"
                        <?= $ticket['status'] === $s ? 'selected' : '' ?>>
                        <?= htmlspecialchars($s) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Resolution / Repair Details</label>

            <textarea
                name="resolution"
                placeholder="Describe the repair work completed..."
            ><?= htmlspecialchars($ticket['resolution'] ?? '') ?></textarea>

            <label>Resolution Date</label>

            <input
                type="date"
                name="resolved_date"
                value="<?= htmlspecialchars($ticket['resolved_date'] ?? '') ?>"
            >

            <button type="submit" class="submit-btn">
                Update Breakdown
            </button>

            <a href="index.php" class="cancel-btn">
                Cancel
            </a>

        </form>

    </div>

</div>

</body>
</html>
