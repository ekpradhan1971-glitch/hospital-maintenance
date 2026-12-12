
<?php
session_start();

require_once "../config/permissions.php";

requireRole(['Admin']);

require_once "../config/db.php";


$error = "";

// Get contract ID from URL
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header("Location: index.php");
    exit();
}

// Get existing contract
$stmt = $conn->prepare(
    "SELECT * FROM amc_contracts WHERE id = :id"
);
$stmt->execute([":id" => $id]);

$contract = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$contract) {
    header("Location: index.php");
    exit();
}

// Get equipment list
$equipmentStmt = $conn->query(
    "SELECT id, equipment_name, equipment_code
     FROM equipment ORDER BY equipment_name"
);
$equipmentList = $equipmentStmt->fetchAll(PDO::FETCH_ASSOC);

// Get vendor list
$vendorStmt = $conn->query(
    "SELECT id, vendor_name
     FROM vendors ORDER BY vendor_name"
);
$vendorList = $vendorStmt->fetchAll(PDO::FETCH_ASSOC);

// Process update form
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $equipment_id = $_POST["equipment_id"] ?? "";
    $vendor_id = $_POST["vendor_id"] ?? "";
    $contract_number = trim($_POST["contract_number"] ?? "");
    $start_date = $_POST["start_date"] ?? "";
    $end_date = $_POST["end_date"] ?? "";
    $contract_amount = $_POST["contract_amount"] ?? "";
    $contract_status = $_POST["contract_status"] ?? "";
    $description = trim($_POST["description"] ?? "");

    $allowedStatuses = ["Active", "Expired", "Cancelled"];

    // Keep submitted values if validation fails
    $contract = array_merge($contract, [
        "equipment_id" => $equipment_id,
        "vendor_id" => $vendor_id,
        "contract_number" => $contract_number,
        "start_date" => $start_date,
        "end_date" => $end_date,
        "contract_amount" => $contract_amount,
        "contract_status" => $contract_status,
        "description" => $description
    ]);

    if (
        !ctype_digit((string)$equipment_id) ||
        !ctype_digit((string)$vendor_id) ||
        $contract_number === "" ||
        $start_date === "" ||
        $end_date === "" ||
        !in_array($contract_status, $allowedStatuses, true)
    ) {
        $error = "Please complete all required fields correctly.";

    } elseif (
        !in_array((int)$equipment_id, array_map('intval', array_column($equipmentList, "id")), true) ||
        !in_array((int)$vendor_id, array_map('intval', array_column($vendorList, "id")), true)
    ) {
        $error = "Please select a valid equipment and vendor.";

    } elseif (
        strtotime($start_date) === false ||
        date("Y-m-d", strtotime($start_date)) !== $start_date ||
        strtotime($end_date) === false ||
        date("Y-m-d", strtotime($end_date)) !== $end_date
    ) {
        $error = "Please enter valid contract dates.";

    } elseif ($end_date < $start_date) {
        $error = "End date cannot be before start date.";

    } elseif (
        $contract_amount !== "" &&
        (!is_numeric($contract_amount) || (float)$contract_amount < 0)
    ) {
        $error = "Please enter a valid contract amount.";

    } else {

        try {
            $sql = "UPDATE amc_contracts SET
                        equipment_id = :equipment_id,
                        vendor_id = :vendor_id,
                        contract_number = :contract_number,
                        start_date = :start_date,
                        end_date = :end_date,
                        contract_amount = :contract_amount,
                        contract_status = :contract_status,
                        description = :description
                    WHERE id = :id";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ":equipment_id" => $equipment_id,
                ":vendor_id" => $vendor_id,
                ":contract_number" => $contract_number,
                ":start_date" => $start_date,
                ":end_date" => $end_date,
                ":contract_amount" =>
                    $contract_amount === "" ? null : $contract_amount,
                ":contract_status" => $contract_status,
                ":description" => $description,
                ":id" => $id
            ]);

            header("Location: index.php");
            exit();

        } catch (PDOException $e) {
            if ($e->getCode() === "23000") {
                $error = "This contract number is already being used.";
            } else {
                $error = "Unable to update the contract. Please try again.";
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
<title>Edit AMC Contract | MedCare</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: "Segoe UI", Arial, sans-serif;
    background: #f4f7fb;
    color: #263449;
}

/* SIDEBAR */
.sidebar {
    width: 250px;
    height: 100vh;
    background: #142c45;
    position: fixed;
    top: 0;
    left: 0;
    padding: 24px 16px;
    display: flex;
    flex-direction: column;
    z-index: 1000;
    transition: .3s;
}

.logo {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 0 10px 30px;
    border-bottom: 1px solid rgba(255,255,255,.12);
}

.logo-icon {
    width: 42px;
    height: 42px;
    border-radius: 12px;
    background: #1b9a91;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 23px;
    font-weight: bold;
}

.logo h2 { font-size: 17px; color: white; }
.logo p { font-size: 10px; color: #a9bdcf; margin-top: 3px; }

.menu-title {
    color: #8199ad;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1.2px;
    padding: 27px 12px 12px;
}

.nav-link {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 12px 14px;
    margin-bottom: 5px;
    border-radius: 8px;
    text-decoration: none;
    color: #b8c9d8;
    font-size: 13px;
}

.nav-link:hover { background: #203e5b; color: white; }

.nav-link.active {
    background: #197b78;
    color: white;
    font-weight: 600;
}

.nav-icon { width: 20px; text-align: center; }

.sidebar-bottom {
    margin-top: auto;
    border-top: 1px solid rgba(255,255,255,.12);
    padding-top: 17px;
}

.profile {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 8px;
}

.profile-avatar {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: #d9eeec;
    color: #176b72;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
}

.profile-name { color: white; font-size: 12px; font-weight: 600; }
.profile-role { color: #9bb0c2; font-size: 10px; margin-top: 3px; }

/* MAIN CONTENT */
.main {
    margin-left: 250px;
    padding: 30px;
}

.mobile-header { display: none; }

.page-heading { margin-bottom: 25px; }

.page-heading h1 {
    color: #172b4d;
    font-size: 27px;
}

.breadcrumb {
    color: #8b98a9;
    font-size: 13px;
    margin-top: 6px;
}

/* FORM */
.form-container {
    max-width: 950px;
    background: white;
    border: 1px solid #edf0f5;
    border-radius: 14px;
    padding: 28px;
    box-shadow: 0 3px 12px rgba(30,50,80,.03);
}

.form-title {
    font-size: 18px;
    color: #172b4d;
    margin-bottom: 6px;
}

.form-subtitle {
    font-size: 12px;
    color: #8b98a9;
    margin-bottom: 25px;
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

.form-group.full { grid-column: 1 / -1; }

label {
    color: #34445b;
    font-size: 13px;
    font-weight: 600;
}

.required { color: #e05252; }

input, select, textarea {
    width: 100%;
    padding: 12px 13px;
    border: 1px solid #e1e7ef;
    border-radius: 8px;
    background: white;
    color: #34445b;
    font-family: inherit;
    font-size: 13px;
    outline: none;
}

input:focus, select:focus, textarea:focus {
    border-color: #197b78;
    box-shadow: 0 0 0 3px rgba(25,123,120,.08);
}

textarea {
    resize: vertical;
    min-height: 100px;
}

.form-actions {
    display: flex;
    justify-content: flex-end;
    gap: 12px;
    margin-top: 28px;
    border-top: 1px solid #edf0f5;
    padding-top: 22px;
}

.btn {
    padding: 12px 20px;
    border-radius: 8px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    border: none;
}

.btn-save { background: #176b72; color: white; }
.btn-cancel { background: #f0f3f7; color: #526176; }

.error {
    background: #fff0f0;
    color: #c43d3d;
    padding: 12px;
    border-radius: 8px;
    font-size: 13px;
    margin-bottom: 20px;
}

/* RESPONSIVE */
.overlay { display: none; }

@media(max-width: 750px) {
    .sidebar { left: -260px; }
    .sidebar.show { left: 0; }

    .main { margin-left: 0; padding: 18px; }

    .mobile-header {
        display: flex;
        align-items: center;
        gap: 13px;
        margin-bottom: 24px;
    }

    .menu-button {
        border: none;
        background: white;
        padding: 10px 13px;
        border-radius: 8px;
        font-size: 21px;
        cursor: pointer;
    }

    .overlay.show {
        display: block;
        position: fixed;
        inset: 0;
        background: rgba(0,0,0,.4);
        z-index: 900;
    }
}

@media(max-width: 600px) {
    .form-container { padding: 19px; }
    .form-grid { grid-template-columns: 1fr; }
    .form-group.full { grid-column: auto; }
    .form-actions { flex-direction: column-reverse; }
    .form-actions .btn { width: 100%; }
}
</style>
</head>

<body>

<div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

<aside class="sidebar" id="sidebar">

    <div class="logo">
        <div class="logo-icon">✚</div>
        <div>
            <h2>MedCare</h2>
            <p>Hospital Management</p>
        </div>
    </div>

    <div class="menu-title">MAIN MENU</div>

    <a href="../dashboard.php" class="nav-link">
        <span class="nav-icon">▦</span> Dashboard
    </a>

    <a href="../equipment/index.php" class="nav-link">
        <span class="nav-icon">⚕</span> Equipment
    </a>

    <a href="../maintenance/index.php" class="nav-link">
        <span class="nav-icon">🔧</span> Maintenance
    </a>

    <a href="../calibration/index.php" class="nav-link">
        <span class="nav-icon">◉</span> Calibration
    </a>

    <a href="../breakdowns/index.php" class="nav-link">
        <span class="nav-icon">⚠</span> Breakdown Tickets
    </a>

    <a href="../vendors/index.php" class="nav-link">
        <span class="nav-icon">▣</span> Vendors
    </a>

    <a href="index.php" class="nav-link active">
        <span class="nav-icon">📄</span> AMC Contracts
    </a>

    <a href="../reports/index.php" class="nav-link">
        <span class="nav-icon">▤</span> Reports
    </a>

    <div class="sidebar-bottom">

        <a href="../auth/logout.php" class="nav-link">
            <span class="nav-icon">↪</span> Logout
        </a>

        <div class="profile">
            <div class="profile-avatar">A</div>
            <div>
                <div class="profile-name">
                    <?= htmlspecialchars($_SESSION['full_name'] ?? 'Administrator') ?>
                </div>
                <div class="profile-role">
                    <?= htmlspecialchars($_SESSION['role'] ?? 'Admin') ?>
                </div>
            </div>
        </div>

    </div>
</aside>

<main class="main">

    <div class="mobile-header">
        <button class="menu-button" onclick="toggleSidebar()">☰</button>
        <span>MedCare Hospital</span>
    </div>

    <div class="page-heading">
        <h1>Edit AMC Contract</h1>
        <div class="breadcrumb">Home / AMC Contracts / Edit Contract</div>
    </div>

    <div class="form-container">

        <h2 class="form-title">Update Contract Information</h2>

        <p class="form-subtitle">
            Modify the existing equipment maintenance contract details.
        </p>

        <?php if ($error !== ""): ?>
            <div class="error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-grid">

                <div class="form-group">
                    <label>Equipment <span class="required">*</span></label>

                    <select name="equipment_id" required>
                        <option value="">Select Equipment</option>

                        <?php foreach ($equipmentList as $equipment): ?>
                            <option value="<?= $equipment['id'] ?>"
                                <?= ((string)$contract['equipment_id'] === (string)$equipment['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($equipment['equipment_name']) ?>
                                (<?= htmlspecialchars($equipment['equipment_code']) ?>)
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label>Vendor <span class="required">*</span></label>

                    <select name="vendor_id" required>
                        <option value="">Select Vendor</option>

                        <?php foreach ($vendorList as $vendor): ?>
                            <option value="<?= $vendor['id'] ?>"
                                <?= ((string)$contract['vendor_id'] === (string)$vendor['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($vendor['vendor_name']) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label>Contract Number <span class="required">*</span></label>

                    <input type="text" name="contract_number"
                           value="<?= htmlspecialchars($contract['contract_number']) ?>"
                           required>
                </div>

                <div class="form-group">
                    <label>Contract Amount (₹)</label>

                    <input type="number" name="contract_amount"
                           min="0" step="0.01"
                           value="<?= htmlspecialchars((string)($contract['contract_amount'] ?? '')) ?>">
                </div>

                <div class="form-group">
                    <label>Start Date <span class="required">*</span></label>

                    <input type="date" name="start_date"
                           value="<?= htmlspecialchars($contract['start_date']) ?>"
                           required>
                </div>

                <div class="form-group">
                    <label>End Date <span class="required">*</span></label>

                    <input type="date" name="end_date"
                           value="<?= htmlspecialchars($contract['end_date']) ?>"
                           required>
                </div>

                <div class="form-group">
                    <label>Contract Status</label>

                    <select name="contract_status">
                        <option value="Active"
                            <?= $contract['contract_status'] === 'Active' ? 'selected' : '' ?>>
                            Active
                        </option>

                        <option value="Expired"
                            <?= $contract['contract_status'] === 'Expired' ? 'selected' : '' ?>>
                            Expired
                        </option>

                        <option value="Cancelled"
                            <?= $contract['contract_status'] === 'Cancelled' ? 'selected' : '' ?>>
                            Cancelled
                        </option>
                    </select>
                </div>

                <div class="form-group full">
                    <label>Description</label>

                    <textarea name="description"
                              placeholder="Enter contract details..."><?= htmlspecialchars($contract['description'] ?? '') ?></textarea>
                </div>

            </div>

            <div class="form-actions">

                <a href="index.php" class="btn btn-cancel">
                    Cancel
                </a>

                <button type="submit" class="btn btn-save">
                    Update AMC Contract
                </button>

            </div>

        </form>

    </div>

</main>

<script>
function toggleSidebar() {
    document.getElementById("sidebar").classList.toggle("show");
    document.getElementById("overlay").classList.toggle("show");
}
</script>

</body>
</html>
