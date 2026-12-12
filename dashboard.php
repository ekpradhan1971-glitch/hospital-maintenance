<?php

// Start the session
session_start();

// Check whether the user is logged in
if (!isset($_SESSION["user_id"])) {

    // If not logged in, return to login page
    header("Location: login.php");
    exit();
}

// Connect to the database
require_once "config/db.php";

// Count all equipment
$totalEquipment = $conn->query(
    "SELECT COUNT(*) FROM equipment"
)->fetchColumn();

// Count working equipment
$workingEquipment = $conn->query(
    "SELECT COUNT(*) FROM equipment WHERE status = 'Working'"
)->fetchColumn();

// Count equipment under maintenance
$maintenanceEquipment = $conn->query(
    "SELECT COUNT(*) FROM equipment WHERE status = 'Under Maintenance'"
)->fetchColumn();

// Count equipment out of service
$outOfService = $conn->query(
    "SELECT COUNT(*) FROM equipment WHERE status = 'Out of Service'"
)->fetchColumn();

// Count open breakdown tickets
$openTickets = $conn->query(
    "SELECT COUNT(*) FROM breakdown_tickets
     WHERE status IN ('Open', 'Assigned', 'In Progress')"
)->fetchColumn();

// Count calibration records due within the next 30 days
$calibrationDue = $conn->query(
    "SELECT COUNT(*) FROM calibration
     WHERE next_due_date BETWEEN CURDATE()
     AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)"
)->fetchColumn();

// Get recent maintenance activities
$recentMaintenance = $conn->query(
    "SELECT maintenance.*, equipment.equipment_name
     FROM maintenance
     INNER JOIN equipment
     ON maintenance.equipment_id = equipment.id
     ORDER BY maintenance.id DESC
     LIMIT 5"
)->fetchAll();

// Your existing dashboard calculations remain here


// PASTE THE NEW CALIBRATION ALERT CODE HERE

$calibrationAlertStmt = $conn->prepare("
    SELECT
        c.id,
        e.equipment_name,
        e.equipment_code,
        c.next_due_date,
        CASE
            WHEN c.next_due_date < CURDATE() THEN 'Overdue'
            WHEN c.next_due_date = CURDATE() THEN 'Due Today'
            ELSE 'Due Soon'
        END AS alert_status
    FROM calibration c
    INNER JOIN equipment e
        ON c.equipment_id = e.id
    WHERE c.next_due_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
    ORDER BY c.next_due_date ASC
");

$calibrationAlertStmt->execute();

$calibrationAlerts = $calibrationAlertStmt->fetchAll(PDO::FETCH_ASSOC);

?>

?>



<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Hospital Admin Dashboard</title>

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

        /* SIDEBAR */

        .sidebar {
            width: 250px;
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            background: #12394e;
            color: white;
            padding: 25px 18px;
        }

        .logo {
            font-size: 21px;
            font-weight: bold;
            padding: 10px;
            margin-bottom: 35px;
        }

        .logo span {
            display: block;
            font-size: 10px;
            color: #a8c5d0;
            letter-spacing: 1px;
            margin-top: 5px;
        }

        .menu-title {
            color: #8eacba;
            font-size: 11px;
            margin: 20px 10px 12px;
            letter-spacing: 1px;
        }

        .sidebar a {
            display: block;
            color: #d5e5eb;
            text-decoration: none;
            padding: 13px 12px;
            border-radius: 7px;
            margin-bottom: 6px;
            font-size: 14px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #1d596b;
            color: white;
        }

        /* MAIN CONTENT */

        .main-content {
            margin-left: 250px;
            padding: 30px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 35px;
        }

        .topbar h1 {
            font-size: 25px;
            color: #173b50;
        }

        .topbar p {
            color: #82919a;
            font-size: 13px;
            margin-top: 6px;
        }

        .admin {
            background: white;
            padding: 12px 18px;
            border-radius: 9px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04);
            font-size: 13px;
        }

        /* STATISTICS CARDS */

        .cards {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .card {
            background: white;
            padding: 23px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.04);
            border: 1px solid #edf1f4;
        }

        .card-title {
            color: #82919a;
            font-size: 13px;
            margin-bottom: 15px;
        }

        .card-number {
            font-size: 30px;
            font-weight: bold;
            color: #173b50;
        }

        .card-icon {
            font-size: 23px;
            margin-bottom: 12px;
        }

        /* TABLE */

        .table-container {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.04);
            overflow-x: auto;
        }

        .table-heading {
            font-size: 18px;
            margin-bottom: 22px;
            color: #173b50;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 600px;
        }

        th {
            text-align: left;
            padding: 14px;
            color: #82919a;
            background: #f7f9fb;
            font-size: 12px;
        }

        td {
            padding: 15px 14px;
            border-bottom: 1px solid #edf1f4;
            font-size: 13px;
        }

        .status {
            padding: 6px 10px;
            border-radius: 20px;
            background: #e7f6ef;
            color: #218653;
            font-size: 11px;
        }

        .empty {
            text-align: center;
            color: #82919a;
            padding: 25px;
        }

        @media(max-width: 1000px) {
            .cards {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media(max-width: 700px) {
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }

            .main-content {
                margin-left: 0;
                padding: 20px;
            }

            .cards {
                grid-template-columns: 1fr;
            }

            .topbar {
                align-items: flex-start;
                gap: 15px;
                flex-direction: column;
            }
        }
    </style>

</head>

<body>

    <!-- SIDEBAR -->

    <aside class="sidebar">

        <div class="logo">
            MEDCARE
            <span>HOSPITAL MANAGEMENT</span>
        </div>

        <p class="menu-title">MAIN MENU</p>

        <a href="dashboard.php" class="active">▦ Dashboard</a>

        <a href="equipment/">⚙ Equipment</a>

        <a href="maintenance/">🔧 Maintenance</a>

        <a href="calibration/">📋 Calibration</a>

        <a href="breakdowns/">⚠ Breakdown Tickets</a>

        <p class="menu-title">MANAGEMENT</p>

        <a href="vendors/">🏢 Vendors</a>

        <a href="reports/">📊 Reports</a>
        <a href="users/index.php">
    👥 User Management
</a>

        <a href="auth/logout.php">↪ Logout</a>

    </aside>


    <!-- MAIN DASHBOARD -->

    <main class="main-content">

        <div class="topbar">

            <div>
                <h1>Dashboard Overview</h1>
                <p>Welcome back to your hospital management system.</p>
            </div>

            <div class="admin">
                👤 <?php echo htmlspecialchars($_SESSION["full_name"]); ?>
            </div>

        </div>


        <!-- STATISTICS CARDS -->

        <div class="cards">

            <div class="card">
                <div class="card-icon">⚙️</div>
                <div class="card-title">Total Equipment</div>
                <div class="card-number">
                    <?php echo $totalEquipment; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-icon">✅</div>
                <div class="card-title">Working Equipment</div>
                <div class="card-number">
                    <?php echo $workingEquipment; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-icon">🔧</div>
                <div class="card-title">Under Maintenance</div>
                <div class="card-number">
                    <?php echo $maintenanceEquipment; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-icon">🚫</div>
                <div class="card-title">Out of Service</div>
                <div class="card-number">
                    <?php echo $outOfService; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-icon">⚠️</div>
                <div class="card-title">Open Breakdown Tickets</div>
                <div class="card-number">
                    <?php echo $openTickets; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-icon">📅</div>
                <div class="card-title">Calibration Due (30 Days)</div>
                <div class="card-number">
                    <?php echo $calibrationDue; ?>
                </div>
            </div>

        </div>


        <!-- RECENT MAINTENANCE TABLE -->

        <div class="table-container">

            <h2 class="table-heading">Recent Maintenance Activities</h2>

            <table>

                <thead>

                    <tr>
                        <th>Equipment</th>
                        <th>Type</th>
                        <th>Scheduled Date</th>
                        <th>Technician</th>
                        <th>Status</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if (count($recentMaintenance) > 0): ?>

                        <?php foreach ($recentMaintenance as $record): ?>

                            <tr>

                                <td>
                                    <?php echo htmlspecialchars($record["equipment_name"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($record["maintenance_type"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($record["scheduled_date"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($record["technician_name"] ?? "Not Assigned"); ?>
                                </td>

                                <td>
                                    <span class="status">
                                        <?php echo htmlspecialchars($record["status"]); ?>
                                    </span>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" class="empty">
                                No maintenance records found.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </main>

</body>

</html>