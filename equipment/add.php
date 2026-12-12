
<?php
session_start();

require_once "../config/permissions.php";
requireRole(['Admin', 'Biomedical Engineer']);

require_once "../config/db.php";

$error = "";

// Get all departments for the dropdown
$departmentStmt = $conn->query(
    "SELECT id, department_name FROM departments ORDER BY department_name"
);
$departments = $departmentStmt->fetchAll(PDO::FETCH_ASSOC);

// Save equipment when the form is submitted
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $equipment_code = trim($_POST['equipment_code'] ?? '');
    $equipment_name = trim($_POST['equipment_name'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $manufacturer = trim($_POST['manufacturer'] ?? '');
    $model_number = trim($_POST['model_number'] ?? '');
    $serial_number = trim($_POST['serial_number'] ?? '');
    $department_id = (int)($_POST['department_id'] ?? 0);
    $purchase_date = $_POST['purchase_date'] ?: null;
    $warranty_expiry = $_POST['warranty_expiry'] ?: null;
    $status = $_POST['status'] ?? 'Working';

    if ($equipment_code === '' || $equipment_name === '' || $department_id <= 0) {
        $error = "Please fill all required fields.";
    } elseif (!in_array($status, ['Working', 'Under Maintenance', 'Out of Service'], true)) {
        $error = "Invalid equipment status.";
    } else {

        try {
            $sql = "INSERT INTO equipment
            (equipment_code, equipment_name, category, manufacturer,
            model_number, serial_number, department_id,
            purchase_date, warranty_expiry, status)
            VALUES
            (:code, :name, :category, :manufacturer,
            :model, :serial, :department,
            :purchase, :warranty, :status)";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ':code' => $equipment_code,
                ':name' => $equipment_name,
                ':category' => $category,
                ':manufacturer' => $manufacturer,
                ':model' => $model_number,
                ':serial' => $serial_number,
                ':department' => $department_id,
                ':purchase' => $purchase_date ?: null,
                ':warranty' => $warranty_expiry ?: null,
                ':status' => $status
            ]);

            header("Location: index.php?added=1");
            exit();

        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $error = "Equipment code already exists or the selected department is invalid.";
            } else {
                $error = "Unable to save equipment. Please try again.";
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
<title>Add Equipment | MedCare</title>

<style>
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: Arial, sans-serif;
    background: #f3f6fa;
    color: #263449;
}

.container {
    max-width: 950px;
    margin: 40px auto;
    padding: 20px;
}

.card {
    background: white;
    padding: 30px;
    border-radius: 14px;
    box-shadow: 0 5px 25px rgba(0,0,0,0.06);
}

h2 {
    color: #12304a;
    margin-bottom: 8px;
}

.subtitle {
    color: #718096;
    margin-bottom: 25px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
}

.form-group {
    display: flex;
    flex-direction: column;
}

label {
    font-weight: 600;
    margin-bottom: 8px;
    font-size: 14px;
}

input, select {
    padding: 12px;
    border: 1px solid #dce3eb;
    border-radius: 7px;
    font-size: 14px;
    width: 100%;
}

input:focus, select:focus {
    outline: none;
    border-color: #078b88;
}

.required {
    color: #e53e3e;
}

.error {
    background: #fff0f0;
    color: #c53030;
    padding: 12px;
    border-radius: 7px;
    margin-bottom: 18px;
}

.buttons {
    margin-top: 25px;
    display: flex;
    gap: 12px;
}

button, .back-btn {
    border: none;
    padding: 12px 22px;
    border-radius: 7px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
}

button {
    background: #078b88;
    color: white;
}

button:hover {
    background: #066d6b;
}

.back-btn {
    background: #e8edf3;
    color: #263449;
}

@media(max-width: 650px) {
    .form-grid {
        grid-template-columns: 1fr;
    }

    .container {
        margin: 15px auto;
    }

    .card {
        padding: 20px;
    }
}
</style>
</head>

<body>

<div class="container">
<div class="card">

<h2>Add New Equipment</h2>
<p class="subtitle">Enter the medical equipment details below.</p>

<?php if ($error !== ""): ?>
    <div class="error">
        <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<form method="POST">

<div class="form-grid">

    <div class="form-group">
        <label>Equipment Code <span class="required">*</span></label>
        <input type="text" name="equipment_code" required
        value="<?= htmlspecialchars($_POST['equipment_code'] ?? '') ?>">
    </div>

    <div class="form-group">
        <label>Equipment Name <span class="required">*</span></label>
        <input type="text" name="equipment_name" required
        value="<?= htmlspecialchars($_POST['equipment_name'] ?? '') ?>">
    </div>

    <div class="form-group">
        <label>Category</label>
        <input type="text" name="category"
        value="<?= htmlspecialchars($_POST['category'] ?? '') ?>">
    </div>

    <div class="form-group">
        <label>Manufacturer</label>
        <input type="text" name="manufacturer"
        value="<?= htmlspecialchars($_POST['manufacturer'] ?? '') ?>">
    </div>

    <div class="form-group">
        <label>Model Number</label>
        <input type="text" name="model_number"
        value="<?= htmlspecialchars($_POST['model_number'] ?? '') ?>">
    </div>

    <div class="form-group">
        <label>Serial Number</label>
        <input type="text" name="serial_number"
        value="<?= htmlspecialchars($_POST['serial_number'] ?? '') ?>">
    </div>

    <div class="form-group">
        <label>Department <span class="required">*</span></label>
        <select name="department_id" required>
            <option value="">Select Department</option>

            <?php foreach ($departments as $department): ?>
                <option value="<?= (int)$department['id'] ?>"
                    <?= (($_POST['department_id'] ?? '') == $department['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($department['department_name']) ?>
                </option>
            <?php endforeach; ?>

        </select>
    </div>

    <div class="form-group">
        <label>Equipment Status</label>
        <select name="status">
            <option value="Working">Working</option>
            <option value="Under Maintenance">Under Maintenance</option>
            <option value="Out of Service">Out of Service</option>
        </select>
    </div>

    <div class="form-group">
        <label>Purchase Date</label>
        <input type="date" name="purchase_date"
        value="<?= htmlspecialchars($_POST['purchase_date'] ?? '') ?>">
    </div>

    <div class="form-group">
        <label>Warranty Expiry</label>
        <input type="date" name="warranty_expiry"
        value="<?= htmlspecialchars($_POST['warranty_expiry'] ?? '') ?>">
    </div>

</div>

<div class="buttons">
    <button type="submit">Save Equipment</button>
    <a href="index.php" class="back-btn">Cancel</a>
</div>

</form>
</div>
</div>

</body>
</html>
