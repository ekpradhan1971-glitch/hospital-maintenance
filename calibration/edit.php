
<?php
session_start();

require_once "../config/permissions.php";

requireRole(['Admin', 'Biomedical Engineer']);

require_once "../config/db.php";


$error = "";

// Get calibration ID from URL
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id) {
    header("Location: index.php");
    exit();
}

// Fetch existing calibration record
$stmt = $conn->prepare(
    "SELECT * FROM calibration WHERE id = :id"
);

$stmt->execute([":id" => $id]);

$calibration = $stmt->fetch();

if (!$calibration) {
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

// Process update
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $equipment_id = $_POST["equipment_id"] ?? "";
    $calibration_date = $_POST["calibration_date"] ?? "";
    $next_due_date = $_POST["next_due_date"] ?? "";
    $certificate_number = trim($_POST["certificate_number"] ?? "");
    $calibrated_by = trim($_POST["calibrated_by"] ?? "");
    $calibration_result = $_POST["calibration_result"] ?? "";
    $remarks = trim($_POST["remarks"] ?? "");

    $validResults = ["Passed", "Failed"];

    if (
        !filter_var($equipment_id, FILTER_VALIDATE_INT) ||
        !in_array((int)$equipment_id, array_column($equipmentList, "id"))
    ) {
        $error = "Please select valid equipment.";

    } elseif (
        !$calibration_date ||
        !DateTime::createFromFormat("Y-m-d", $calibration_date) ||
        DateTime::createFromFormat("Y-m-d", $calibration_date)->format("Y-m-d") !== $calibration_date
    ) {
        $error = "Please enter a valid calibration date.";

    } elseif (
        !$next_due_date ||
        !DateTime::createFromFormat("Y-m-d", $next_due_date) ||
        DateTime::createFromFormat("Y-m-d", $next_due_date)->format("Y-m-d") !== $next_due_date
    ) {
        $error = "Please enter a valid next due date.";

    } elseif ($next_due_date < $calibration_date) {
        $error = "Next due date cannot be before calibration date.";

    } elseif (!in_array($calibration_result, $validResults, true)) {
        $error = "Please select a valid calibration result.";

    } else {

        try {

            $sql = "UPDATE calibration SET
                        equipment_id = :equipment_id,
                        calibration_date = :calibration_date,
                        next_due_date = :next_due_date,
                        certificate_number = :certificate_number,
                        calibrated_by = :calibrated_by,
                        calibration_result = :calibration_result,
                        remarks = :remarks
                    WHERE id = :id";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ":equipment_id" => $equipment_id,
                ":calibration_date" => $calibration_date,
                ":next_due_date" => $next_due_date,
                ":certificate_number" => $certificate_number ?: null,
                ":calibrated_by" => $calibrated_by ?: null,
                ":calibration_result" => $calibration_result,
                ":remarks" => $remarks ?: null,
                ":id" => $id
            ]);

            header("Location: index.php?success=updated");
            exit();

        } catch (PDOException $e) {

            if ($e->getCode() == "23000") {
                $error = "This certificate number already exists. Please enter another.";
            } else {
                $error = "Unable to update calibration record. Please try again.";
            }
        }
    }

    // Keep entered values if validation fails
    $calibration = array_merge($calibration, [
        "equipment_id" => $equipment_id,
        "calibration_date" => $calibration_date,
        "next_due_date" => $next_due_date,
        "certificate_number" => $certificate_number,
        "calibrated_by" => $calibrated_by,
        "calibration_result" => $calibration_result,
        "remarks" => $remarks
    ]);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Calibration</title>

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
        <h1>Edit Calibration</h1>
        <p>Update the equipment calibration details.</p>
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
                                <?= ($calibration["equipment_id"] == $equipment["id"]) ? "selected" : "" ?>
                            >

                                <?= htmlspecialchars(
                                    $equipment["equipment_code"] . " - " . $equipment["equipment_name"]
                                ) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="form-group">

                    <label>Calibration Date *</label>

                    <input
                        type="date"
                        name="calibration_date"
                        value="<?= htmlspecialchars($calibration["calibration_date"]) ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label>Next Due Date *</label>

                    <input
                        type="date"
                        name="next_due_date"
                        value="<?= htmlspecialchars($calibration["next_due_date"]) ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label>Certificate Number</label>

                    <input
                        type="text"
                        name="certificate_number"
                        value="<?= htmlspecialchars($calibration["certificate_number"] ?? "") ?>"
                        placeholder="Enter certificate number"
                    >

                </div>

                <div class="form-group">

                    <label>Calibrated By</label>

                    <input
                        type="text"
                        name="calibrated_by"
                        value="<?= htmlspecialchars($calibration["calibrated_by"] ?? "") ?>"
                        placeholder="Enter technician name"
                    >

                </div>

                <div class="form-group">

                    <label>Calibration Result *</label>

                    <select name="calibration_result" required>

                        <option value="Passed"
                            <?= ($calibration["calibration_result"] == "Passed") ? "selected" : "" ?>>
                            Passed
                        </option>

                        <option value="Failed"
                            <?= ($calibration["calibration_result"] == "Failed") ? "selected" : "" ?>>
                            Failed
                        </option>

                    </select>

                </div>

                <div class="form-group full">

                    <label>Remarks</label>

                    <textarea name="remarks"><?= htmlspecialchars($calibration["remarks"] ?? "") ?></textarea>

                </div>

            </div>

            <div class="buttons">

                <button type="submit">
                    Update Calibration
                </button>

                <a href="index.php" class="cancel">
                    Cancel
                </a>

            </div>

        </form>

    </div>

</div>

</body>
</html>
