
<?php
session_start();

require_once "../config/permissions.php";

requireRole(['Admin']);

require_once "../config/db.php";


// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get contract ID
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header("Location: index.php");
    exit();
}

// Fetch contract details
$stmt = $conn->prepare(
    "SELECT a.*, e.equipment_name, e.equipment_code, v.vendor_name
     FROM amc_contracts a
     INNER JOIN equipment e ON a.equipment_id = e.id
     INNER JOIN vendors v ON a.vendor_id = v.id
     WHERE a.id = :id"
);

$stmt->execute([":id" => $id]);
$contract = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$contract) {
    header("Location: index.php");
    exit();
}

$error = "";

// Delete only after confirmation
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = "Invalid request. Please refresh the page and try again.";

    } else {

        try {
            $deleteStmt = $conn->prepare(
                "DELETE FROM amc_contracts WHERE id = :id"
            );

            $deleteStmt->execute([":id" => $id]);

            unset($_SESSION['csrf_token']);

            header("Location: index.php");
            exit();

        } catch (PDOException $e) {
            $error = "Unable to delete this contract. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Delete AMC Contract | MedCare</title>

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

/* MAIN */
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

/* CONFIRMATION CARD */
.confirm-card {
    max-width: 650px;
    margin: 35px auto;
    background: white;
    border-radius: 15px;
    padding: 35px;
    text-align: center;
    border: 1px solid #edf0f5;
    box-shadow: 0 4px 18px rgba(30,50,80,.04);
}

.warning-icon {
    width: 75px;
    height: 75px;
    border-radius: 50%;
    background: #fff0e9;
    color: #e66b45;
    font-size: 34px;
    display: flex;
    justify-content: center;
    align-items: center;
    margin: 0 auto 20px;
}

.confirm-card h2 {
    color: #172b4d;
    font-size: 22px;
    margin-bottom: 10px;
}

.confirm-card p {
    color: #8491a3;
    font-size: 13px;
    line-height: 1.7;
}

.contract-info {
    background: #f7f9fc;
    border-radius: 10px;
    padding: 18px;
    margin: 25px 0;
    text-align: left;
}

.info-row {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    padding: 9px 0;
    border-bottom: 1px solid #e9edf3;
    font-size: 13px;
}

.info-row:last-child {
    border-bottom: none;
}

.info-label { color: #8b98a9; }

.info-value {
    color: #34445b;
    font-weight: 600;
    text-align: right;
}

.warning-message {
    background: #fff5ed;
    color: #bc693a;
    padding: 12px;
    border-radius: 8px;
    font-size: 12px;
    margin-bottom: 22px;
}

.form-actions {
    display: flex;
    justify-content: center;
    gap: 12px;
}

.btn {
    padding: 12px 22px;
    border: none;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
}

.btn-delete {
    background: #d94b4b;
    color: white;
}

.btn-delete:hover { background: #bd3737; }

.btn-cancel {
    background: #edf1f6;
    color: #526176;
}

.error {
    background: #fff0f0;
    color: #c43d3d;
    padding: 12px;
    border-radius: 8px;
    font-size: 13px;
    margin-bottom: 20px;
}

/* MOBILE */
.overlay { display: none; }

@media(max-width: 750px) {
    .sidebar { left: -260px; }
    .sidebar.show { left: 0; }

    .main {
        margin-left: 0;
        padding: 18px;
    }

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

    .confirm-card {
        padding: 23px;
        margin: 15px auto;
    }
}

@media(max-width: 480px) {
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
        <h1>Delete AMC Contract</h1>
        <div class="breadcrumb">
            Home / AMC Contracts / Delete Contract
        </div>
    </div>

    <div class="confirm-card">

        <div class="warning-icon">!</div>

        <h2>Are you sure?</h2>

        <p>
            You are about to delete this AMC contract.
            Please review the information below before continuing.
        </p>

        <div class="contract-info">

            <div class="info-row">
                <span class="info-label">Contract Number</span>
                <span class="info-value">
                    <?= htmlspecialchars($contract['contract_number']) ?>
                </span>
            </div>

            <div class="info-row">
                <span class="info-label">Equipment</span>
                <span class="info-value">
                    <?= htmlspecialchars($contract['equipment_name']) ?>
                </span>
            </div>

            <div class="info-row">
                <span class="info-label">Equipment Code</span>
                <span class="info-value">
                    <?= htmlspecialchars($contract['equipment_code']) ?>
                </span>
            </div>

            <div class="info-row">
                <span class="info-label">Vendor</span>
                <span class="info-value">
                    <?= htmlspecialchars($contract['vendor_name']) ?>
                </span>
            </div>

            <div class="info-row">
                <span class="info-label">Contract Amount</span>
                <span class="info-value">
                    ₹ <?= number_format((float)$contract['contract_amount'], 2) ?>
                </span>
            </div>

        </div>

        <div class="warning-message">
            ⚠ This action cannot be undone. The contract will be permanently deleted.
        </div>

        <?php if ($error !== ""): ?>
            <div class="error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="form-actions">

            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <a href="index.php" class="btn btn-cancel">
                Cancel
            </a>

            <button type="submit" class="btn btn-delete">
                Yes, Delete Contract
            </button>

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
