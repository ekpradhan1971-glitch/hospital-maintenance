
<?php
session_start();

require_once "../config/permissions.php";

requireRole(['Admin', 'Biomedical Engineer', 'Technician']);

require_once "../config/db.php";


$error = "";

// Get equipment list for dropdown
$stmt = $conn->query("
    SELECT id, equipment_name, equipment_code
    FROM equipment
    ORDER BY equipment_name
");

$equipmentList = $stmt->fetchAll();

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $equipment_id = $_POST['equipment_id'] ?? '';
    $reported_by = trim($_POST['reported_by'] ?? '');
    $issue_description = trim($_POST['issue_description'] ?? '');
    $priority = $_POST['priority'] ?? 'Medium';

    $allowedPriorities = ['Low', 'Medium', 'High', 'Critical'];

    if (
        !ctype_digit((string)$equipment_id) ||
        !trim($reported_by) ||
        !trim($issue_description) ||
        !in_array($priority, $allowedPriorities, true)
    ) {
        $error = "Please fill in all required fields correctly.";
    } else {

        // Check whether the selected equipment exists
        $check = $conn->prepare(
            "SELECT id FROM equipment WHERE id = ?"
        );

        $check->execute([$equipment_id]);

        if (!$check->fetch()) {
            $error = "Please select valid equipment.";
        } else {

            $sql = "
                INSERT INTO breakdown_tickets
                (
                    equipment_id,
                    reported_by,
                    issue_description,
                    priority
                )
                VALUES (?, ?, ?, ?)
            ";

            $insert = $conn->prepare($sql);

            $insert->execute([
                $equipment_id,
                $reported_by,
                $issue_description,
                $priority
            ]);

            header("Location: index.php?success=added");
            exit();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Report Equipment Breakdown</title>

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
            min-height: 120px;
            resize: vertical;
        }

        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #0d9488;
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

        <h1>Report Equipment Breakdown</h1>

        <p class="subtitle">
            Enter the details of the faulty medical equipment.
        </p>

        <?php if ($error): ?>
            <p class="error">
                <?= htmlspecialchars($error) ?>
            </p>
        <?php endif; ?>

        <form method="POST">

            <label>Equipment *</label>

            <select name="equipment_id" required>
                <option value="">Select Equipment</option>

                <?php foreach ($equipmentList as $equipment): ?>

                    <option
                        value="<?= (int)$equipment['id'] ?>"
                        <?= (string)($_POST['equipment_id'] ?? '') === (string)$equipment['id'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($equipment['equipment_code']) ?>
                        -
                        <?= htmlspecialchars($equipment['equipment_name']) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <label>Reported By *</label>

            <input
                type="text"
                name="reported_by"
                placeholder="Enter staff name"
                value="<?= htmlspecialchars($_POST['reported_by'] ?? '') ?>"
                required
            >

            <label>Issue Description *</label>

            <textarea
                name="issue_description"
                placeholder="Describe the equipment problem..."
                required
            ><?= htmlspecialchars($_POST['issue_description'] ?? '') ?></textarea>

            <label>Priority *</label>

            <select name="priority" required>

                <option value="Low">Low</option>
                <option value="Medium" selected>Medium</option>
                <option value="High">High</option>
                <option value="Critical">Critical</option>

            </select>

            <button type="submit" class="submit-btn">
                Submit Breakdown
            </button>

            <a href="index.php" class="cancel-btn">
                Cancel
            </a>

        </form>

    </div>

</div>

</body>
</html>
