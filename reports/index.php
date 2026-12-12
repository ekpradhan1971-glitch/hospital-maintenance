
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db.php";

// Dashboard summary numbers
$totalEquipment = $conn->query(
    "SELECT COUNT(*) FROM equipment"
)->fetchColumn();

$totalMaintenance = $conn->query(
    "SELECT COUNT(*) FROM maintenance"
)->fetchColumn();

$openBreakdowns = $conn->query(
    "SELECT COUNT(*) FROM breakdown_tickets
     WHERE status IN ('Open', 'Assigned', 'In Progress')"
)->fetchColumn();

$calibrationDue = $conn->query(
    "SELECT COUNT(*) FROM calibration
     WHERE next_due_date <= CURDATE()"
)->fetchColumn();

// Equipment status summary
$equipmentStatus = $conn->query(
    "SELECT status, COUNT(*) AS total
     FROM equipment
     GROUP BY status"
)->fetchAll(PDO::FETCH_ASSOC);

$statusCounts = [
    "Working" => 0,
    "Under Maintenance" => 0,
    "Out of Service" => 0
];

foreach ($equipmentStatus as $item) {
    $statusCounts[$item['status']] = (int)$item['total'];
}

$equipmentTotal = array_sum($statusCounts);

// Maintenance status summary
$maintenanceStatus = $conn->query(
    "SELECT status, COUNT(*) AS total
     FROM maintenance
     GROUP BY status"
)->fetchAll(PDO::FETCH_ASSOC);

// Recent maintenance
$recentMaintenance = $conn->query(
    "SELECT m.*, e.equipment_name, e.equipment_code
     FROM maintenance m
     INNER JOIN equipment e ON m.equipment_id = e.id
     ORDER BY m.id DESC
     LIMIT 6"
)->fetchAll(PDO::FETCH_ASSOC);

// Upcoming calibration
$upcomingCalibration = $conn->query(
    "SELECT c.*, e.equipment_name, e.equipment_code
     FROM calibration c
     INNER JOIN equipment e ON c.equipment_id = e.id
     ORDER BY c.next_due_date ASC
     LIMIT 5"
)->fetchAll(PDO::FETCH_ASSOC);

// AMC contracts ending soon
$upcomingAMC = $conn->query(
    "SELECT a.*, e.equipment_name, v.vendor_name
     FROM amc_contracts a
     INNER JOIN equipment e ON a.equipment_id = e.id
     INNER JOIN vendors v ON a.vendor_id = v.id
     WHERE a.end_date >= CURDATE()
     ORDER BY a.end_date ASC
     LIMIT 5"
)->fetchAll(PDO::FETCH_ASSOC);

// Calculate equipment percentages
$workingPercent = $equipmentTotal > 0
    ? round(($statusCounts['Working'] / $equipmentTotal) * 100)
    : 0;

$maintenancePercent = $equipmentTotal > 0
    ? round(($statusCounts['Under Maintenance'] / $equipmentTotal) * 100)
    : 0;

$outPercent = $equipmentTotal > 0
    ? round(($statusCounts['Out of Service'] / $equipmentTotal) * 100)
    : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Reports Dashboard | MedCare</title>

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
}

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

/* MAIN AREA */

.main {
    margin-left: 250px;
    padding: 28px 32px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 30px;
}

.page-title h1 {
    font-size: 26px;
    color: #172b4d;
}

.page-title p {
    color: #8b98a9;
    font-size: 12px;
    margin-top: 6px;
}

.topbar-right {
    display: flex;
    align-items: center;
    gap: 12px;
}

.date-box {
    background: white;
    border: 1px solid #e8edf3;
    border-radius: 9px;
    padding: 11px 14px;
    color: #64748b;
    font-size: 12px;
}

.admin-box {
    background: white;
    border: 1px solid #e8edf3;
    padding: 7px 12px;
    border-radius: 9px;
    display: flex;
    align-items: center;
    gap: 9px;
}

.admin-avatar {
    background: #d9eeec;
    color: #176b72;
    width: 33px;
    height: 33px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    font-weight: bold;
}

.admin-box strong {
    font-size: 11px;
    display: block;
}

.admin-box small {
    color: #8995a5;
    font-size: 10px;
}

/* SUMMARY CARDS */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 22px;
}

.stat-card {
    background: white;
    padding: 20px;
    border-radius: 13px;
    border: 1px solid #edf0f5;
    display: flex;
    justify-content: space-between;
    align-items: center;
    min-width: 0;
}

.stat-label {
    color: #8995a5;
    font-size: 12px;
    margin-bottom: 10px;
}

.stat-number {
    color: #172b4d;
    font-size: 27px;
    font-weight: 700;
}

.stat-note {
    color: #9aa5b4;
    font-size: 10px;
    margin-top: 7px;
}

.stat-icon {
    width: 48px;
    height: 48px;
    border-radius: 13px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 21px;
    flex-shrink: 0;
}

.icon-blue { background: #eaf1ff; }
.icon-teal { background: #e3f7f4; }
.icon-orange { background: #fff1e5; }
.icon-purple { background: #f1eaff; }

/* CONTENT GRID */

.content-grid {
    display: grid;
    grid-template-columns: 1.5fr 1fr;
    gap: 20px;
    margin-bottom: 22px;
}

.panel {
    background: white;
    border: 1px solid #edf0f5;
    border-radius: 13px;
    padding: 22px;
    min-width: 0;
}

.panel-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 22px;
}

.panel-heading h2 {
    color: #172b4d;
    font-size: 16px;
}

.panel-heading p {
    color: #9aa5b4;
    font-size: 11px;
    margin-top: 5px;
}

.panel-tag {
    color: #197b78;
    background: #e7f6f3;
    padding: 7px 10px;
    border-radius: 7px;
    font-size: 10px;
}

/* MAINTENANCE BAR CHART */

.chart-area {
    height: 220px;
    display: flex;
    align-items: end;
    justify-content: space-around;
    border-bottom: 1px solid #e8edf3;
    padding: 15px 5px 0;
    gap: 18px;
}

.bar-column {
    flex: 1;
    height: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: end;
    gap: 8px;
}

.bar-track {
    height: 175px;
    width: 100%;
    display: flex;
    align-items: end;
    justify-content: center;
}

.bar {
    width: min(48px, 80%);
    min-height: 4px;
    border-radius: 7px 7px 0 0;
    background: #209b91;
}

.bar-label {
    font-size: 10px;
    color: #8995a5;
    text-align: center;
}

.chart-legend {
    display: flex;
    flex-wrap: wrap;
    gap: 18px;
    margin-top: 17px;
    color: #8793a5;
    font-size: 10px;
}

.legend-dot {
    display: inline-block;
    width: 8px;
    height: 8px;
    border-radius: 50%;
    margin-right: 5px;
}

/* EQUIPMENT OVERVIEW */

.equipment-total {
    display: flex;
    align-items: center;
    gap: 20px;
    margin: 18px 0 25px;
}

.donut {
    width: 125px;
    height: 125px;
    border-radius: 50%;
    background: conic-gradient(
        #209b91 <?= $workingPercent ?>%,
        #f0b44d <?= $workingPercent ?>% <?= $workingPercent + $maintenancePercent ?>%,
        #e66b6b <?= $workingPercent + $maintenancePercent ?>% 100%
    );
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.donut-inner {
    width: 91px;
    height: 91px;
    background: white;
    border-radius: 50%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
}

.donut-inner strong {
    font-size: 22px;
    color: #172b4d;
}

.donut-inner span {
    color: #8995a5;
    font-size: 9px;
}

.status-list {
    flex: 1;
}

.status-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 16px;
    font-size: 11px;
}

.status-name {
    color: #64748b;
}

.status-value {
    color: #172b4d;
    font-weight: 700;
}

.status-color {
    display: inline-block;
    width: 8px;
    height: 8px;
    border-radius: 50%;
    margin-right: 6px;
}

.progress-track {
    height: 7px;
    background: #f0f2f6;
    border-radius: 10px;
    overflow: hidden;
    margin-top: 6px;
}

.progress-fill {
    height: 100%;
    border-radius: 10px;
}

/* TABLES */

.table-panel {
    background: white;
    border: 1px solid #edf0f5;
    border-radius: 13px;
    padding: 22px;
    margin-bottom: 22px;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 580px;
}

th {
    background: #f7f9fc;
    color: #8995a5;
    font-size: 10px;
    text-align: left;
    padding: 13px;
    font-weight: 600;
}

td {
    color: #64748b;
    font-size: 11px;
    padding: 14px 13px;
    border-bottom: 1px solid #f0f2f6;
}

td strong {
    color: #34445b;
}

tr:last-child td {
    border-bottom: none;
}

.badge {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 600;
}

.green {
    background: #e3f8ed;
    color: #15945c;
}

.yellow {
    background: #fff4d6;
    color: #b27b08;
}

.red {
    background: #ffebeb;
    color: #d34a4a;
}

.blue {
    background: #eaf1ff;
    color: #3566b5;
}

.grey {
    background: #edf0f4;
    color: #697586;
}

.empty {
    text-align: center;
    padding: 25px;
    color: #98a2b1;
}

/* MOBILE MENU */

.mobile-header {
    display: none;
}

.overlay {
    display: none;
}

/* RESPONSIVE */

@media(max-width: 1100px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .content-grid {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 750px) {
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
        margin-bottom: 22px;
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

    .topbar {
        align-items: flex-start;
    }

    .topbar-right {
        flex-wrap: wrap;
    }
}

@media(max-width: 500px) {
    .stats-grid {
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .stat-card {
        padding: 13px;
    }

    .stat-number {
        font-size: 21px;
    }

    .stat-icon {
        width: 37px;
        height: 37px;
        font-size: 16px;
    }

    .stat-label {
        font-size: 10px;
    }

    .panel, .table-panel {
        padding: 15px;
    }

    .equipment-total {
        flex-direction: column;
        align-items: flex-start;
    }

    .page-title h1 {
        font-size: 22px;
    }

    .admin-box {
        display: none;
    }
}

/* PRINT */

@media print {
    .sidebar, .mobile-header, .overlay {
        display: none !important;
    }

    .main {
        margin: 0;
        padding: 0;
    }

    body {
        background: white;
    }

    .panel, .table-panel, .stat-card {
        break-inside: avoid;
    }
}

.report-links {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
    margin: 25px 0;
}

.report-card {
    display: block;
    background: #ffffff;
    padding: 24px;
    border-radius: 12px;
    text-decoration: none;
    color: #173b55;
    box-shadow: 0 4px 15px #142d4310;
    border: 1px solid #edf0f4;
    transition: 0.3s;
}

.report-card:hover {
    transform: translateY(-4px);
    border-color: #078b88;
}

.report-card span {
    font-size: 28px;
}

.report-card h3 {
    margin-bottom: 8px;
}

.report-card p {
    color: #788899;
    margin-bottom: 0;
}

@media(max-width:700px) {
    .report-links {
        grid-template-columns: 1fr;
    }
}

</style>
</head>

<body>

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

    <a href="../amc_contracts/index.php" class="nav-link">
        <span class="nav-icon">📄</span> AMC Contracts
    </a>

    <a href="index.php" class="nav-link active">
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
        <strong>MedCare Hospital</strong>
    </div>

    <!-- HEADER -->

    <div class="topbar">

        <div class="page-title">
            <h1>Reports & Analytics</h1>
            <p>Monitor hospital equipment performance and maintenance activities.</p>
        </div>

        <div class="topbar-right">

            <div class="date-box">
                📅 <?= date("d M Y") ?>
            </div>

            <div class="admin-box">
                <div class="admin-avatar">A</div>
                <div>
                    <strong>
                        <?= htmlspecialchars($_SESSION['full_name'] ?? 'Administrator') ?>
                    </strong>
                    <small>Administrator</small>
                </div>
            </div>

        </div>
    </div>

    <!-- SUMMARY CARDS -->

    <div class="stats-grid">

        <div class="stat-card">
            <div>
                <div class="stat-label">Total Equipment</div>
                <div class="stat-number"><?= $totalEquipment ?></div>
                <div class="stat-note">Registered equipment</div>
            </div>
            <div class="stat-icon icon-blue">⚕</div>
        </div>

        <div class="stat-card">
            <div>
                <div class="stat-label">Maintenance Records</div>
                <div class="stat-number"><?= $totalMaintenance ?></div>
                <div class="stat-note">All maintenance activities</div>
            </div>
            <div class="stat-icon icon-teal">🔧</div>
        </div>

        <div class="stat-card">
            <div>
                <div class="stat-label">Open Breakdowns</div>
                <div class="stat-number"><?= $openBreakdowns ?></div>
                <div class="stat-note">Tickets needing attention</div>
            </div>
            <div class="stat-icon icon-orange">⚠</div>
        </div>

        <div class="stat-card">
            <div>
                <div class="stat-label">Calibration Due</div>
                <div class="stat-number"><?= $calibrationDue ?></div>
                <div class="stat-note">Due today or overdue</div>
            </div>
            <div class="stat-icon icon-purple">◉</div>
        </div>

    </div>

<div class="report-links">

    <a href="equipment_report.php" class="report-card">
        <span>📋</span>
        <h3>Equipment Report</h3>
        <p>View all hospital equipment records.</p>
    </a>

    <a href="maintenance_report.php" class="report-card">
        <span>🔧</span>
        <h3>Maintenance Report</h3>
        <p>View equipment maintenance history.</p>
    </a>

    <a href="calibration_report.php" class="report-card">
        <span>⚙️</span>
        <h3>Calibration Report</h3>
        <p>Check calibration results and due dates.</p>
    </a>

    <a href="breakdown_report.php" class="report-card">
        <span>🚨</span>
        <h3>Breakdown Report</h3>
        <p>View breakdown and repair records.</p>
    </a>

</div>


    <!-- CHARTS -->

    <div class="content-grid">

        <!-- MAINTENANCE CHART -->

        <section class="panel">

            <div class="panel-heading">
                <div>
                    <h2>Maintenance Overview</h2>
                    <p>Maintenance records by current status</p>
                </div>

                <span class="panel-tag">All Records</span>
            </div>

            <?php
            $maxMaintenance = 1;

            foreach ($maintenanceStatus as $item) {
                $maxMaintenance = max(
                    $maxMaintenance,
                    (int)$item['total']
                );
            }
            ?>

            <div class="chart-area">

                <?php if (count($maintenanceStatus) > 0): ?>

                    <?php foreach ($maintenanceStatus as $item): ?>

                        <?php
                        $barHeight = max(
                            4,
                            ((int)$item['total'] / $maxMaintenance) * 100
                        );
                        ?>

                        <div class="bar-column">

                            <div class="bar-track">
                                <div class="bar"
                                     style="height: <?= $barHeight ?>%;">
                                </div>
                            </div>

                            <div class="bar-label">
                                <?= htmlspecialchars($item['status']) ?>
                            </div>

                            <strong style="font-size:11px;color:#34445b;">
                                <?= (int)$item['total'] ?>
                            </strong>

                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <p class="empty">No maintenance data available.</p>

                <?php endif; ?>

            </div>

            <div class="chart-legend">
                <span>
                    <span class="legend-dot" style="background:#209b91;"></span>
                    Maintenance records
                </span>
            </div>

        </section>

        <!-- EQUIPMENT STATUS -->

        <section class="panel">

            <div class="panel-heading">
                <div>
                    <h2>Equipment Status</h2>
                    <p>Current equipment availability</p>
                </div>

                <span class="panel-tag">Overview</span>
            </div>

            <div class="equipment-total">

                <div class="donut">
                    <div class="donut-inner">
                        <strong><?= $equipmentTotal ?></strong>
                        <span>Total Assets</span>
                    </div>
                </div>

                <div class="status-list">

                    <div class="status-item">
                        <span class="status-name">
                            <span class="status-color" style="background:#209b91;"></span>
                            Working
                        </span>
                        <span class="status-value">
                            <?= $statusCounts['Working'] ?>
                        </span>
                    </div>

                    <div class="status-item">
                        <span class="status-name">
                            <span class="status-color" style="background:#f0b44d;"></span>
                            Under Maintenance
                        </span>
                        <span class="status-value">
                            <?= $statusCounts['Under Maintenance'] ?>
                        </span>
                    </div>

                    <div class="status-item">
                        <span class="status-name">
                            <span class="status-color" style="background:#e66b6b;"></span>
                            Out of Service
                        </span>
                        <span class="status-value">
                            <?= $statusCounts['Out of Service'] ?>
                        </span>
                    </div>

                </div>

            </div>

            <div class="progress-track">
                <div class="progress-fill"
                     style="width:<?= $workingPercent ?>%;background:#209b91;">
                </div>
            </div>

            <p style="font-size:10px;color:#8995a5;margin-top:8px;">
                <?= $workingPercent ?>% of equipment is currently working.
            </p>

        </section>

    </div>

    <!-- RECENT MAINTENANCE -->

    <section class="table-panel">

        <div class="panel-heading">
            <div>
                <h2>Recent Maintenance Activities</h2>
                <p>Latest equipment maintenance records</p>
            </div>

            <button onclick="window.print()"
                    class="print-button"
                    style="border:1px solid #e1e7ef;background:white;padding:9px 12px;border-radius:7px;cursor:pointer;">
                🖨 Print
            </button>
        </div>

        <div class="table-wrapper">

            <table>
                <thead>
                    <tr>
                        <th>Equipment</th>
                        <th>Maintenance Type</th>
                        <th>Scheduled Date</th>
                        <th>Technician</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($recentMaintenance) > 0): ?>

                    <?php foreach ($recentMaintenance as $row): ?>

                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($row['equipment_name']) ?></strong><br>
                                <?= htmlspecialchars($row['equipment_code']) ?>
                            </td>

                            <td><?= htmlspecialchars($row['maintenance_type']) ?></td>

                            <td><?= date("d M Y", strtotime($row['scheduled_date'])) ?></td>

                            <td><?= htmlspecialchars($row['technician_name'] ?: '-') ?></td>

                            <td>
                                <?php
                                $class = 'yellow';

                                if ($row['status'] === 'Completed') {
                                    $class = 'green';
                                } elseif ($row['status'] === 'Cancelled') {
                                    $class = 'grey';
                                }
                                ?>

                                <span class="badge <?= $class ?>">
                                    <?= htmlspecialchars($row['status']) ?>
                                </span>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="empty">
                            No maintenance records available.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>

        </div>
    </section>

    <!-- CALIBRATION -->

    <section class="table-panel">

        <div class="panel-heading">
            <div>
                <h2>Upcoming Calibration</h2>
                <p>Equipment calibration due dates</p>
            </div>
        </div>

        <div class="table-wrapper">

            <table>
                <thead>
                    <tr>
                        <th>Equipment</th>
                        <th>Certificate Number</th>
                        <th>Next Due Date</th>
                        <th>Result</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($upcomingCalibration) > 0): ?>

                    <?php foreach ($upcomingCalibration as $row): ?>

                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($row['equipment_name']) ?></strong><br>
                                <?= htmlspecialchars($row['equipment_code']) ?>
                            </td>

                            <td><?= htmlspecialchars($row['certificate_number'] ?: '-') ?></td>

                            <td><?= date("d M Y", strtotime($row['next_due_date'])) ?></td>

                            <td>
                                <span class="badge <?= $row['calibration_result'] === 'Passed' ? 'green' : 'red' ?>">
                                    <?= htmlspecialchars($row['calibration_result']) ?>
                                </span>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4" class="empty">
                            No calibration records available.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>

        </div>
    </section>

    <!-- AMC CONTRACTS -->

    <section class="table-panel">

        <div class="panel-heading">
            <div>
                <h2>Upcoming AMC Expiry</h2>
                <p>Active contracts arranged by their end date</p>
            </div>
        </div>

        <div class="table-wrapper">

            <table>
                <thead>
                    <tr>
                        <th>Contract Number</th>
                        <th>Equipment</th>
                        <th>Vendor</th>
                        <th>End Date</th>
                        <th>Contract Amount</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($upcomingAMC) > 0): ?>

                    <?php foreach ($upcomingAMC as $row): ?>

                        <tr>
                            <td><strong><?= htmlspecialchars($row['contract_number']) ?></strong></td>

                            <td><?= htmlspecialchars($row['equipment_name']) ?></td>

                            <td><?= htmlspecialchars($row['vendor_name']) ?></td>

                            <td><?= date("d M Y", strtotime($row['end_date'])) ?></td>

                            <td>₹ <?= number_format((float)$row['contract_amount'], 2) ?></td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="empty">
                            No upcoming AMC contracts available.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>

        </div>
    </section>

</main>

<script>
function toggleSidebar() {
    document.getElementById("sidebar").classList.toggle("show");
    document.getElementById("overlay").classList.toggle("show");
}
</script>

</body>
</html>
