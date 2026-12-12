
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db.php";

// Get all AMC contracts with equipment and vendor details
$sql = "SELECT
            a.*,
            e.equipment_name,
            e.equipment_code,
            v.vendor_name
        FROM amc_contracts a
        INNER JOIN equipment e ON a.equipment_id = e.id
        INNER JOIN vendors v ON a.vendor_id = v.id
        ORDER BY a.id DESC";

$stmt = $conn->query($sql);
$contracts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Prepare dashboard statistics
$totalContracts = count($contracts);
$activeContracts = 0;
$expiringContracts = 0;
$expiredContracts = 0;
$totalValue = 0;

$today = new DateTime('today');
$soon = (clone $today)->modify('+30 days');

foreach ($contracts as $contract) {
    $endDate = new DateTime($contract['end_date']);

    if ($contract['contract_status'] === 'Cancelled') {
        continue;
    }

    $totalValue += (float)($contract['contract_amount'] ?? 0);

    if ($endDate < $today || $contract['contract_status'] === 'Expired') {
        $expiredContracts++;
    } elseif ($endDate <= $soon) {
        $expiringContracts++;
    } else {
        $activeContracts++;
    }
}

// Helper to calculate displayed status
function getContractStatus($contract) {
    $today = new DateTime('today');
    $endDate = new DateTime($contract['end_date']);

    if ($contract['contract_status'] === 'Cancelled') {
        return 'Cancelled';
    }

    if ($contract['contract_status'] === 'Expired' || $endDate < $today) {
        return 'Expired';
    }

    $soon = (clone $today)->modify('+30 days');

    if ($endDate <= $soon) {
        return 'Expiring';
    }

    return 'Active';
}

// Helper to calculate progress
function getProgress($start, $end) {
    $startDate = new DateTime($start);
    $endDate = new DateTime($end);
    $today = new DateTime('today');

    $totalDays = max(1, $startDate->diff($endDate)->days);
    $elapsedDays = $startDate <= $today
        ? $startDate->diff($today)->days
        : 0;

    return min(100, max(0, round(($elapsedDays / $totalDays) * 100)));
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AMC Management | Hospital System</title>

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
    transition: 0.3s;
}

.logo {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 0 10px 30px;
    border-bottom: 1px solid rgba(255,255,255,0.12);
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

.logo h2 {
    font-size: 17px;
    color: white;
}

.logo p {
    font-size: 10px;
    color: #a9bdcf;
    margin-top: 3px;
}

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
    transition: 0.2s;
}

.nav-link:hover {
    background: #203e5b;
    color: white;
}

.nav-link.active {
    background: #197b78;
    color: white;
    font-weight: 600;
}

.nav-icon {
    width: 20px;
    text-align: center;
    font-size: 17px;
}

.sidebar-bottom {
    margin-top: auto;
    border-top: 1px solid rgba(255,255,255,0.12);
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

.profile-name {
    color: white;
    font-size: 12px;
    font-weight: 600;
}

.profile-role {
    color: #9bb0c2;
    font-size: 10px;
    margin-top: 3px;
}

/* MAIN CONTENT */

.main {
    margin-left: 250px;
    padding: 30px;
}

.mobile-header {
    display: none;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    flex-wrap: wrap;
    margin-bottom: 28px;
}

.header h1 {
    font-size: 27px;
    color: #172b4d;
}

.breadcrumb {
    color: #8b98a9;
    font-size: 13px;
    margin-top: 6px;
}

.header-actions {
    display: flex;
    gap: 10px;
}

.btn {
    padding: 11px 18px;
    border: none;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
}

.btn-primary {
    background: #176b72;
    color: white;
}

.btn-primary:hover {
    background: #10565d;
}

.btn-light {
    background: white;
    color: #34445b;
    border: 1px solid #e4e9f0;
}

/* STATISTICS */

.stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 17px;
    margin-bottom: 28px;
}

.stat-card {
    background: white;
    padding: 20px;
    border-radius: 13px;
    display: flex;
    align-items: center;
    gap: 15px;
    border: 1px solid #edf0f5;
}

.stat-icon {
    width: 47px;
    height: 47px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 21px;
    flex-shrink: 0;
}

.icon-blue { background: #eaf1ff; }
.icon-green { background: #e5f8ef; }
.icon-yellow { background: #fff5d9; }
.icon-red { background: #ffebeb; }

.stat-number {
    font-size: 24px;
    font-weight: 700;
    color: #172b4d;
}

.stat-label {
    font-size: 12px;
    color: #8793a5;
    margin-top: 4px;
}

/* TOOLBAR */

.section-toolbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 18px;
}

.section-toolbar h2 {
    font-size: 19px;
    color: #172b4d;
}

.filters {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.search-box, .filter-select {
    background: white;
    border: 1px solid #e1e7ef;
    border-radius: 8px;
    padding: 10px 13px;
    font-size: 13px;
    outline: none;
    color: #34445b;
}

.search-box { width: 220px; }

/* CONTRACT CARDS */

.contract-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
}

.contract-card {
    background: white;
    border: 1px solid #edf0f5;
    border-radius: 14px;
    padding: 20px;
    min-width: 0;
    transition: 0.2s;
}

.contract-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 22px rgba(30,50,80,0.08);
}

.card-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 10px;
    padding-bottom: 17px;
    border-bottom: 1px solid #f0f2f6;
}

.equipment-name {
    font-size: 15px;
    font-weight: 700;
    color: #24364f;
    overflow-wrap: anywhere;
}

.contract-number {
    font-size: 11px;
    color: #98a2b1;
    margin-top: 5px;
}

.status {
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 700;
    white-space: nowrap;
}

.status-active { color: #15945c; background: #e3f8ed; }
.status-expiring { color: #b27b08; background: #fff4d6; }
.status-expired { color: #d34a4a; background: #ffebeb; }
.status-cancelled { color: #697586; background: #edf0f4; }

.card-details {
    padding: 17px 0 12px;
}

.detail-row {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 12px;
    font-size: 12px;
}

.detail-label { color: #929dad; }

.detail-value {
    color: #34445b;
    font-weight: 600;
    text-align: right;
    overflow-wrap: anywhere;
}

.progress-info {
    display: flex;
    justify-content: space-between;
    font-size: 10px;
    color: #929dad;
    margin-bottom: 7px;
}

.progress-bar {
    height: 6px;
    background: #edf0f4;
    border-radius: 10px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    border-radius: 10px;
    background: #20ad83;
}

.progress-fill.expiring { background: #e6ad32; }
.progress-fill.expired { background: #db6262; }

.card-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    border-top: 1px solid #f0f2f6;
    padding-top: 14px;
    margin-top: 15px;
}

.vendor-name {
    font-size: 12px;
    color: #64748b;
    overflow-wrap: anywhere;
}

.card-actions {
    display: flex;
    gap: 7px;
}

.action-btn {
    width: 31px;
    height: 31px;
    border: 1px solid #e7ebf1;
    border-radius: 7px;
    display: flex;
    justify-content: center;
    align-items: center;
    text-decoration: none;
    color: #64748b;
    background: white;
}

/* EMPTY MESSAGE */

.empty-message {
    background: white;
    border-radius: 12px;
    padding: 40px 20px;
    text-align: center;
    color: #8b98a9;
    grid-column: 1 / -1;
}

/* MOBILE SIDEBAR */

.overlay {
    display: none;
}

@media (max-width: 1100px) {
    .contract-grid { grid-template-columns: repeat(2, 1fr); }
    .stats { grid-template-columns: repeat(2, 1fr); }
}

@media (max-width: 750px) {
    .sidebar {
        left: -260px;
    }

    .sidebar.show {
        left: 0;
    }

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
        color: #172b4d;
    }

    .mobile-header span {
        font-weight: 700;
        color: #172b4d;
    }

    .overlay.show {
        display: block;
        position: fixed;
        inset: 0;
        background: rgba(0,0,0,0.4);
        z-index: 900;
    }

    .header h1 { font-size: 23px; }

    .header-actions { width: 100%; }
    .header-actions .btn { flex: 1; }

    .contract-grid { grid-template-columns: 1fr; }
}

@media (max-width: 500px) {
    .stats {
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .stat-card {
        padding: 13px;
        gap: 9px;
    }

    .stat-icon {
        width: 37px;
        height: 37px;
        font-size: 17px;
    }

    .stat-number { font-size: 19px; }
    .stat-label { font-size: 10px; }

    .filters { width: 100%; }
    .search-box { width: 100%; }
    .filter-select { width: 100%; }
}
</style>
</head>

<body>

<!-- MOBILE OVERLAY -->
<div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

<!-- SIDEBAR -->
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

<!-- MAIN CONTENT -->
<main class="main">

    <div class="mobile-header">
        <button class="menu-button" onclick="toggleSidebar()">☰</button>
        <span>MedCare Hospital</span>
    </div>

    <div class="header">
        <div>
            <h1>AMC Management</h1>
            <div class="breadcrumb">Home / AMC Contracts</div>
        </div>

        <div class="header-actions">
            <button class="btn btn-light" onclick="window.print()">
                ↓ Export / Print
            </button>

           <?php
if ($_SESSION['role'] === 'Admin') {
?>

<a href="add.php" class="add-btn">
    + Add AMC Contract
</a>

<?php
}
?>
        </div>
    </div>

    <!-- STATISTICS -->
    <div class="stats">
        <div class="stat-card">
            <div class="stat-icon icon-blue">📄</div>
            <div>
                <div class="stat-number"><?= $activeContracts ?></div>
                <div class="stat-label">Active Contracts</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon icon-yellow">⏰</div>
            <div>
                <div class="stat-number"><?= $expiringContracts ?></div>
                <div class="stat-label">Expiring Soon</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon icon-red">✕</div>
            <div>
                <div class="stat-number"><?= $expiredContracts ?></div>
                <div class="stat-label">Expired Contracts</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon icon-green">₹</div>
            <div>
                <div class="stat-number">₹ <?= number_format($totalValue, 0) ?></div>
                <div class="stat-label">Total Contract Value</div>
            </div>
        </div>
    </div>

    <!-- CONTRACT LIST -->
    <div class="section-toolbar">
        <h2>AMC Contracts</h2>

        <div class="filters">
            <input type="text" id="searchInput"
                   class="search-box"
                   placeholder="Search equipment or vendor...">

            <select id="statusFilter" class="filter-select">
                <option value="all">All Status</option>
                <option value="active">Active</option>
                <option value="expiring">Expiring</option>
                <option value="expired">Expired</option>
                <option value="cancelled">Cancelled</option>
            </select>
        </div>
    </div>

    <div class="contract-grid" id="contractGrid">

        <?php if (count($contracts) > 0): ?>

            <?php foreach ($contracts as $contract): ?>

                <?php
                    $status = getContractStatus($contract);
                    $progress = getProgress(
                        $contract['start_date'],
                        $contract['end_date']
                    );

                    $statusClass = strtolower($status);
                    $progressClass = $status === 'Expiring'
                        ? 'expiring'
                        : ($status === 'Expired' ? 'expired' : '');
                ?>

                <div class="contract-card"
                     data-status="<?= strtolower($status) ?>"
                     data-search="<?= htmlspecialchars(
                         strtolower(
                             $contract['equipment_name'] . ' ' .
                             $contract['equipment_code'] . ' ' .
                             $contract['vendor_name'] . ' ' .
                             $contract['contract_number']
                         ),
                         ENT_QUOTES,
                         'UTF-8'
                     ) ?>">

                    <div class="card-top">
                        <div>
                            <div class="equipment-name">
                                <?= htmlspecialchars($contract['equipment_name']) ?>
                            </div>
                            <div class="contract-number">
                                <?= htmlspecialchars($contract['contract_number']) ?>
                                · <?= htmlspecialchars($contract['equipment_code']) ?>
                            </div>
                        </div>

                        <span class="status status-<?= $statusClass ?>">
                            <?= htmlspecialchars($status) ?>
                        </span>
                    </div>

                    <div class="card-details">
                        <div class="detail-row">
                            <span class="detail-label">Start Date</span>
                            <span class="detail-value">
                                <?= date('d M Y', strtotime($contract['start_date'])) ?>
                            </span>
                        </div>

                        <div class="detail-row">
                            <span class="detail-label">End Date</span>
                            <span class="detail-value">
                                <?= date('d M Y', strtotime($contract['end_date'])) ?>
                            </span>
                        </div>

                        <div class="detail-row">
                            <span class="detail-label">Contract Value</span>
                            <span class="detail-value">
                                ₹ <?= number_format((float)$contract['contract_amount'], 2) ?>
                            </span>
                        </div>

                        <div class="progress-info">
                            <span>Contract Duration</span>
                            <span><?= $progress ?>% elapsed</span>
                        </div>

                        <div class="progress-bar">
                            <div class="progress-fill <?= $progressClass ?>"
                                 style="width: <?= $progress ?>%">
                            </div>
                        </div>
                    </div>

                    <div class="card-footer">
                        <div class="vendor-name">
                            🏢 <?= htmlspecialchars($contract['vendor_name']) ?>
                        </div>

                        <div class="card-actions">
                            <?php
if ($_SESSION['role'] === 'Admin') {
?>

<a href="edit.php?id=<?= (int)$contract['id'] ?>" class="edit-btn">
    Edit
</a>

<a href="delete.php?id=<?= (int)$contract['id'] ?>" class="delete-btn">
    Delete
</a>

<?php
}
?>
                        </div>
                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="empty-message">
                <h3>No AMC Contracts Found</h3>
                <p>Add your first AMC contract to get started.</p>
            </div>

        <?php endif; ?>

    </div>

</main>

<script>
function toggleSidebar() {
    document.getElementById("sidebar").classList.toggle("show");
    document.getElementById("overlay").classList.toggle("show");
}

// Search and filter
const searchInput = document.getElementById("searchInput");
const statusFilter = document.getElementById("statusFilter");
const cards = document.querySelectorAll(".contract-card");

function filterContracts() {
    const searchText = searchInput.value.toLowerCase();
    const selectedStatus = statusFilter.value;

    cards.forEach(function(card) {
        const matchesSearch =
            card.dataset.search.includes(searchText);

        const matchesStatus =
            selectedStatus === "all" ||
            card.dataset.status === selectedStatus;

        card.style.display =
            matchesSearch && matchesStatus ? "block" : "none";
    });
}

searchInput.addEventListener("input", filterContracts);
statusFilter.addEventListener("change", filterContracts);
</script>

</body>
</html>
