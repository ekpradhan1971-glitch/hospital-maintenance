
<?php
session_start();

require_once "../config/permissions.php";

requireRole(['Admin', 'Biomedical Engineer', 'Technician']);

require_once "../config/db.php";

$error = "";

// Get maintenance ID from URL
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id) {
    header("Location: index.php");
    exit();
}

// Get existing maintenance record
$stmt = $conn->prepare(
    "SELECT * FROM maintenance WHERE id = :id"
);

$stmt->execute([":id" => $id]);

$maintenance = $stmt->fetch();

if (!$maintenance) {
    header("Location: index.php");
    exit();
}

// Get equipment list
$stmt = $conn->query(
    "SELECT id, equipment_code, equipment_name
     FROM equipment
     ORDER BY equipment_name ASC"
);

$equipmentList = $stmt->fetchAll();

// Process update form
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $equipment_id = $_POST["equipment_id"] ?? "";
    $maintenance_type = $_POST["maintenance_type"] ?? "";
    $scheduled_date = $_POST["scheduled_date"] ?? "";
    $performed_date = $_POST["performed_date"] ?? "";
    $technician_name = trim($_POST["technician_name"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $status = $_POST["status"] ?? "";
    $remarks = trim($_POST["remarks"] ?? "");

    $validTypes = ["Preventive", "Corrective"];
    $validStatuses = [
        "Scheduled",
        "In Progress",
        "Completed",
        "Cancelled"
    ];

    if (
        !filter_var($equipment_id, FILTER_VALIDATE_INT) ||
        !in_array((int)$equipment_id, array_column($equipmentList, "id"))
    ) {
        $error = "Please select valid equipment.";

    } elseif (!in_array($maintenance_type, $validTypes, true)) {
        $error = "Please select a valid maintenance type.";

    } elseif (
        !$scheduled_date ||
        !DateTime::createFromFormat("Y-m-d", $scheduled_date) ||
        DateTime::createFromFormat("Y-m-d", $scheduled_date)->format("Y-m-d") !== $scheduled_date
    ) {
        $error = "Please enter a valid scheduled date.";

    } elseif (
        $performed_date !== "" &&
        (
            !DateTime::createFromFormat("Y-m-d", $performed_date) ||
            DateTime::createFromFormat("Y-m-d", $performed_date)->format("Y-m-d") !== $performed_date
        )
    ) {
        $error = "Please enter a valid performed date.";

    } elseif (!in_array($status, $validStatuses, true)) {
        $error = "Please select a valid status.";

    } else {

        try {
            $sql = "UPDATE maintenance SET
                        equipment_id = :equipment_id,
                        maintenance_type = :maintenance_type,
                        scheduled_date = :scheduled_date,
                        performed_date = :performed_date,
                        technician_name = :technician_name,
                        description = :description,
                        status = :status,
                        remarks = :remarks
                    WHERE id = :id";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ":equipment_id" => $equipment_id,
                ":maintenance_type" => $maintenance_type,
                ":scheduled_date" => $scheduled_date,
                ":performed_date" => $performed_date ?: null,
                ":technician_name" => $technician_name ?: null,
                ":description" => $description ?: null,
                ":status" => $status,
                ":remarks" => $remarks ?: null,
                ":id" => $id
            ]);

            header("Location: index.php?success=updated");
            exit();

        } catch (PDOException $e) {
            $error = "Unable to update maintenance record. Please try again.";
        }
    }

    // Keep submitted values in the form if validation fails
    $maintenance = array_merge($maintenance, [
        "equipment_id" => $equipment_id,
        "maintenance_type" => $maintenance_type,
        "scheduled_date" => $scheduled_date,
        "performed_date" => $performed_date,
        "technician_name" => $technician_name,
        "description" => $description,
        "status" => $status,
        "remarks" => $remarks
    ]);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Maintenance</title>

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
            max-width: 850px;
            margin: auto;
        }

        .heading {
            margin-bottom: 25px;
        }

        .heading h1 {
            font-size: 27px;
            margin-bottom: 8px;
        }

        .heading p {
            color: #718096;
            font-size: 14px;
        }

        .form-card {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.04);
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .full {
            grid-column: 1 / -1;
        }

        label {
            font-size: 13px;
            font-weight: bold;
            color: #465568;
        }

        input, select, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #dce3eb;
            border-radius: 7px;
            font-size: 14px;
            outline: none;
            background: white;
        }

        input:focus, select:focus, textarea:focus {
            border-color: #0d9488;
        }

        textarea {
            min-height: 100px;
            resize: vertical;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .buttons {
            display: flex;
            gap: 12px;
            margin-top: 25px;
        }

        button {
            background: #0d9488;
            color: white;
            border: none;
            padding: 12px 22px;
            border-radius: 7px;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            background: #0f766e;
        }

        .cancel {
            background: #e8edf3;
            color: #475569;
            padding: 12px 22px;
            border-radius: 7px;
            text-decoration: none;
            font-size: 14px;
        }

        @media (max-width: 600px) {
            body {
                padding: 15px;
            }

            .form-card {
                padding: 20px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .full {
                grid-column: auto;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="heading">
        <h1>Edit Maintenance</h1>
        <p>Update the selected maintenance record.</p>
    </div>

    <div class="form-card">

        <?php if ($error != ""): ?>
            <div class="error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-grid">

                <div class="form-group full">
                    <label>Select Equipment *</label>

                    <select name="equipment_id" required>
                        <?php foreach ($equipmentList as $equipment): ?>
                            <option
                                value="<?= (int)$equipment["id"] ?>"
                                <?= ($maintenance["equipment_id"] == $equipment["id"]) ? "selected" : "" ?>
                            >
                                <?= htmlspecialchars($equipment["equipment_code"] . " - " . $equipment["equipment_name"]) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Maintenance Type *</label>

                    <select name="maintenance_type" required>
                        <option value="Preventive"
                            <?= ($maintenance["maintenance_type"] == "Preventive") ? "selected" : "" ?>>
                            Preventive
                        </option>

                        <option value="Corrective"
                            <?= ($maintenance["maintenance_type"] == "Corrective") ? "selected" : "" ?>>
                            Corrective
                        </option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Scheduled Date *</label>

                    <input type="date" name="scheduled_date"
                        value="<?= htmlspecialchars($maintenance["scheduled_date"]) ?>"
                        required>
                </div>

                <div class="form-group">
                    <label>Performed Date</label>

                    <input type="date" name="performed_date"
                        value="<?= htmlspecialchars($maintenance["performed_date"] ?? "") ?>">
                </div>

                <div class="form-group">
                    <label>Technician Name</label>

                    <input type="text" name="technician_name"
                        value="<?= htmlspecialchars($maintenance["technician_name"] ?? "") ?>"
                        placeholder="Enter technician name">
                </div>

                <div class="form-group">
                    <label>Maintenance Status *</label>

                    <select name="status" required>
                        <?php
                        $statuses = [
                            "Scheduled",
                            "In Progress",
                            "Completed",
                            "Cancelled"
                        ];

                        foreach ($statuses as $item):
                        ?>
                            <option value="<?= htmlspecialchars($item) ?>"
                                <?= ($maintenance["status"] == $item) ? "selected" : "" ?>>
                                <?= htmlspecialchars($item) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group full">
                    <label>Maintenance Description</label>

                    <textarea name="description"><?= htmlspecialchars($maintenance["description"] ?? "") ?></textarea>
                </div>

                <div class="form-group full">
                    <label>Remarks</label>

                    <textarea name="remarks"><?= htmlspecialchars($maintenance["remarks"] ?? "") ?></textarea>
                </div>

            </div>

            <div class="buttons">
                <button type="submit">Update Maintenance</button>

                <a href="index.php" class="cancel">Cancel</a>
            </div>

        </form>

    </div>

</div>

</body>
</html>
