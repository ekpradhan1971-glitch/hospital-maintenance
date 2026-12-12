<?php
session_start();

require_once "../config/permissions.php";

requireRole(['Admin', 'Biomedical Engineer']);

require_once "../config/db.php";


// Connect to the database
require_once "../config/db.php";

// Get the equipment ID from the URL
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

// Check whether the ID is valid
if (!$id || $id < 1) {
    header("Location: index.php");
    exit();
}

// Get the existing equipment information
$sql = "SELECT * FROM equipment WHERE id = :id";

$stmt = $conn->prepare($sql);

$stmt->execute([
    ":id" => $id
]);

$equipment = $stmt->fetch();

// If equipment does not exist, return to the list
if (!$equipment) {
    header("Location: index.php");
    exit();
}

// Get all departments
$departmentQuery = $conn->query(
    "SELECT * FROM departments ORDER BY department_name ASC"
);

$departments = $departmentQuery->fetchAll();

// Create error variable
$error = "";

// Check whether the form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Collect updated information
    $equipment_code = trim($_POST["equipment_code"]);
    $equipment_name = trim($_POST["equipment_name"]);
    $category = trim($_POST["category"]);
    $manufacturer = trim($_POST["manufacturer"]);
    $model_number = trim($_POST["model_number"]);
    $serial_number = trim($_POST["serial_number"]);
    $department_id = $_POST["department_id"];
    $purchase_date = $_POST["purchase_date"];
    $warranty_expiry = $_POST["warranty_expiry"];
    $status = $_POST["status"];

    // Check required fields
    if (
        $equipment_code == "" ||
        $equipment_name == "" ||
        $department_id == ""
    ) {

        $error = "Please fill in all required fields.";
    } else {

        try {

            // Update equipment information
            $sql = "UPDATE equipment SET

                    equipment_code = :equipment_code,
                    equipment_name = :equipment_name,
                    category = :category,
                    manufacturer = :manufacturer,
                    model_number = :model_number,
                    serial_number = :serial_number,
                    department_id = :department_id,
                    purchase_date = :purchase_date,
                    warranty_expiry = :warranty_expiry,
                    status = :status

                    WHERE id = :id";

            // Prepare the query
            $stmt = $conn->prepare($sql);

            // Execute the update
            $stmt->execute([

                ":equipment_code" => $equipment_code,
                ":equipment_name" => $equipment_name,
                ":category" => $category,
                ":manufacturer" => $manufacturer,
                ":model_number" => $model_number,
                ":serial_number" => $serial_number,
                ":department_id" => $department_id,
                ":purchase_date" => $purchase_date ?: null,
                ":warranty_expiry" => $warranty_expiry ?: null,
                ":status" => $status,
                ":id" => $id

            ]);

            // Return to equipment list
            header("Location: index.php");
            exit();
        } catch (PDOException $e) {

            if ($e->getCode() == "23000") {
                $error = "Equipment code already exists. Please use another code.";
            } else {
                $error = "Unable to update equipment. Please try again.";
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Equipment | MedCare</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        body {
            background: #f4f7fa;
            color: #263b4a;
        }

        .main-content {
            max-width: 1000px;
            margin: 40px auto;
            padding: 20px;
        }

        .topbar {
            margin-bottom: 25px;
        }

        .topbar h1 {
            color: #173b50;
            font-size: 27px;
            margin-bottom: 8px;
        }

        .topbar p {
            color: #82919a;
            font-size: 14px;
        }

        .form-container {
            background: white;
            padding: 35px;
            border-radius: 13px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.04);
        }

        .form-title {
            font-size: 19px;
            color: #173b50;
            margin-bottom: 25px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 22px;
        }

        .form-group label {
            display: block;
            margin-bottom: 9px;
            font-size: 13px;
            font-weight: 600;
            color: #344e5c;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 13px;
            border: 1px solid #dce5e9;
            border-radius: 8px;
            outline: none;
            background: #fbfdfd;
            font-size: 13px;
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: #119b91;
        }

        .required {
            color: #dc3545;
        }

        .error {
            background: #fde8e8;
            color: #c53030;
            padding: 13px;
            border-radius: 7px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        .buttons {
            display: flex;
            gap: 12px;
            margin-top: 30px;
        }

        .save-button {
            background: #119b91;
            color: white;
            border: none;
            padding: 13px 25px;
            border-radius: 7px;
            cursor: pointer;
            font-weight: 600;
        }

        .cancel-button {
            background: #edf2f5;
            color: #344e5c;
            text-decoration: none;
            padding: 13px 25px;
            border-radius: 7px;
            font-size: 13px;
        }

        @media(max-width: 650px) {
            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-container {
                padding: 22px;
            }
        }
    </style>

</head>

<body>

    <main class="main-content">

        <div class="topbar">

            <h1>Edit Equipment</h1>

            <p>Update your hospital medical equipment information.</p>

        </div>

        <div class="form-container">

            <h2 class="form-title">Equipment Information</h2>

            <?php if ($error != ""): ?>

                <div class="error">
                    <?php echo htmlspecialchars($error); ?>
                </div>

            <?php endif; ?>

            <form method="POST">

                <div class="form-grid">

                    <div class="form-group">

                        <label>
                            Equipment Code <span class="required">*</span>
                        </label>

                        <input
                            type="text"
                            name="equipment_code"
                            value="<?php echo htmlspecialchars($_POST["equipment_code"] ?? $equipment["equipment_code"]); ?>"
                            required>

                    </div>

                    <div class="form-group">

                        <label>
                            Equipment Name <span class="required">*</span>
                        </label>

                        <input
                            type="text"
                            name="equipment_name"
                            value="<?php echo htmlspecialchars($_POST["equipment_name"] ?? $equipment["equipment_name"]); ?>"
                            required>

                    </div>

                    <div class="form-group">

                        <label>Category</label>

                        <input
                            type="text"
                            name="category"
                            value="<?php echo htmlspecialchars($_POST["category"] ?? $equipment["category"] ?? ""); ?>">

                    </div>

                    <div class="form-group">

                        <label>Manufacturer</label>

                        <input
                            type="text"
                            name="manufacturer"
                            value="<?php echo htmlspecialchars($_POST["manufacturer"] ?? $equipment["manufacturer"] ?? ""); ?>">

                    </div>

                    <div class="form-group">

                        <label>Model Number</label>

                        <input
                            type="text"
                            name="model_number"
                            value="<?php echo htmlspecialchars($_POST["model_number"] ?? $equipment["model_number"] ?? ""); ?>">

                    </div>

                    <div class="form-group">

                        <label>Serial Number</label>

                        <input
                            type="text"
                            name="serial_number"
                            value="<?php echo htmlspecialchars($_POST["serial_number"] ?? $equipment["serial_number"] ?? ""); ?>">

                    </div>

                    <div class="form-group">

                        <label>
                            Department <span class="required">*</span>
                        </label>

                        <select name="department_id" required>

                            <option value="">Select Department</option>

                            <?php foreach ($departments as $department): ?>

                                <option
                                    value="<?php echo $department["id"]; ?>"
                                    <?php
                                    $selectedDepartment = $_POST["department_id"] ?? $equipment["department_id"];

                                    echo ($selectedDepartment == $department["id"]) ? "selected" : "";
                                    ?>>
                                    <?php echo htmlspecialchars($department["department_name"]); ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="form-group">

                        <label>Purchase Date</label>

                        <input
                            type="date"
                            name="purchase_date"
                            value="<?php echo htmlspecialchars($_POST["purchase_date"] ?? $equipment["purchase_date"] ?? ""); ?>">

                    </div>

                    <div class="form-group">

                        <label>Warranty Expiry</label>

                        <input
                            type="date"
                            name="warranty_expiry"
                            value="<?php echo htmlspecialchars($_POST["warranty_expiry"] ?? $equipment["warranty_expiry"] ?? ""); ?>">

                    </div>

                    <div class="form-group">

                        <label>Equipment Status</label>

                        <select name="status">

                            <?php
                            $selectedStatus = $_POST["status"] ?? $equipment["status"];
                            ?>

                            <option value="Working" <?php echo ($selectedStatus == "Working") ? "selected" : ""; ?>>
                                Working
                            </option>

                            <option value="Under Maintenance" <?php echo ($selectedStatus == "Under Maintenance") ? "selected" : ""; ?>>
                                Under Maintenance
                            </option>

                            <option value="Out of Service" <?php echo ($selectedStatus == "Out of Service") ? "selected" : ""; ?>>
                                Out of Service
                            </option>

                        </select>

                    </div>

                </div>

                <div class="buttons">

                    <button type="submit" class="save-button">
                        Update Equipment
                    </button>

                    <a href="index.php" class="cancel-button">
                        Cancel
                    </a>

                </div>

            </form>

        </div>

    </main>

</body>

</html>