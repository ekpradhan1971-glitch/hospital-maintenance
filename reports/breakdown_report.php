
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db.php";

$search = trim($_GET['search'] ?? '');
$priority = $_GET['priority'] ?? '';
$status = $_GET['status'] ?? '';

$sql = "SELECT b.*, e.equipment_name, e.equipment_code
        FROM breakdown_tickets b
        JOIN equipment e ON b.equipment_id = e.id
        WHERE 1=1";

$params = [];

if ($search !== '') {
    $sql .= " AND (
        e.equipment_name LIKE :search
        OR e.equipment_code LIKE :search
        OR b.reported_by LIKE :search
        OR b.assigned_to LIKE :search
    )";

    $params[':search'] = "%$search%";
}

if (in_array($priority, ['Low', 'Medium', 'High', 'Critical'], true)) {
    $sql .= " AND b.priority = :priority";
    $params[':priority'] = $priority;
}

if (in_array($status, ['Open', 'Assigned', 'In Progress', 'Resolved', 'Closed'], true)) {
    $sql .= " AND b.status = :status";
    $params[':status'] = $status;
}

$sql .= " ORDER BY b.id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);

$breakdownList = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Breakdown Report</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f3f6fa;
    color: #263445;
}

.sidebar {
    width: 240px;
    height: 100vh;
    position: fixed;
    background: #142d43;
    color: white;
    padding: 25px 15px;
}

.logo {
    font-size: 21px;
    font-weight: bold;
    margin-bottom: 35px;
}

.sidebar a {
    display: block;
    color: #d4e0e9;
    text-decoration: none;
    padding: 13px;
    border-radius: 7px;
    margin-bottom: 7px;
}

.sidebar a:hover,
.sidebar .active {
    background: #078b88;
    color: white;
}

.main {
    margin-left: 240px;
    padding: 35px;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 25px;
}

h2 {
    margin: 0 0 8px;
    color: #173b55;
}

.subtitle {
    color: #788899;
    margin: 0;
}

.card {
    background: white;
    padding: 24px;
    border-radius: 12px;
    box-shadow: 0 4px 15px #142d4310;
}

.filters {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 22px;
}

input, select {
    padding: 11px;
    border: 1px solid #d8e0e8;
    border-radius: 7px;
    font-size: 14px;
}

button, .btn {
    background: #078b88;
    color: white;
    border: none;
    padding: 11px 18px;
    border-radius: 7px;
    cursor: pointer;
    text-decoration: none;
    font-size: 14px;
}

.btn-light {
    background: #e9eef3;
    color: #34495e;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1100px;
}

th, td {
    padding: 14px 12px;
    border-bottom: 1px solid #edf0f4;
    text-align: left;
    font-size: 13px;
    vertical-align: top;
}

th {
    background: #f6f9fb;
    color: #526477;
}

.badge {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.low {
    background: #e8efff;
    color: #365ca8;
}

.medium {
    background: #fff2d9;
    color: #a66a00;
}

.high {
    background: #ffe7d6;
    color: #bb5a18;
}

.critical {
    background: #ffe5e5;
    color: #bd3434;
}

.open {
    background: #ffe5e5;
    color: #bd3434;
}

.assigned {
    background: #e8efff;
    color: #365ca8;
}

.in-progress {
    background: #fff2d9;
    color: #a66a00;
}

.resolved {
    background: #e2f7ed;
    color: #16834d;
}

.closed {
    background: #e9eef3;
    color: #526477;
}

.count {
    margin-bottom: 18px;
    color: #607286;
}

@media(max-width:800px) {
    .sidebar {
        position: relative;
        width: 100%;
        height: auto;
    }

    .main {
        margin-left: 0;
        padding: 18px;
    }
}

@media print {
    .sidebar, .filters, .print-btn {
        display: none !important;
    }

    .main {
        margin: 0;
        padding: 0;
    }

    body {
        background: white;
    }

    .card {
        box-shadow: none;
    }
}
</style>
</head>

<body>

<div class="sidebar">
    <div class="logo">MedCare Admin</div>

    <a href="../dashboard.php">Dashboard</a>
    <a href="../equipment/index.php">Equipment</a>
    <a href="../maintenance/index.php">Maintenance</a>
    <a href="../calibration/index.php">Calibration</a>
    <a href="../breakdowns/index.php">Breakdowns</a>
    <a href="../vendors/index.php">Vendors</a>
    <a href="../amc_contracts/index.php">AMC Contracts</a>
    <a href="index.php" class="active">Reports</a>
    <a href="../auth/logout.php">Logout</a>
</div>

<div class="main">

    <div class="header">
        <div>
            <h2>Breakdown Report</h2>
            <p class="subtitle">Hospital equipment breakdown and repair history</p>
        </div>

        <button class="print-btn" onclick="window.print()">
            Print Report
        </button>
    </div>

    <div class="card">

        <form method="GET" class="filters">

            <input
                type="text"
                name="search"
                placeholder="Search equipment or technician..."
                value="<?= htmlspecialchars($search) ?>"
            >

            <select name="priority">
                <option value="">All Priorities</option>

                <?php foreach (['Low', 'Medium', 'High', 'Critical'] as $item): ?>
                    <option value="<?= $item ?>"
                    <?= $priority === $item ? 'selected' : '' ?>>
                        <?= $item ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="status">
                <option value="">All Status</option>

                <?php foreach (['Open', 'Assigned', 'In Progress', 'Resolved', 'Closed'] as $item): ?>
                    <option value="<?= $item ?>"
                    <?= $status === $item ? 'selected' : '' ?>>
                        <?= $item ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit">Filter</button>

            <a href="breakdown_report.php" class="btn btn-light">
                Reset
            </a>

        </form>

        <p class="count">
            Total records found:
            <strong><?= count($breakdownList) ?></strong>
        </p>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Equipment</th>
                        <th>Equipment Code</th>
                        <th>Reported By</th>
                        <th>Issue Description</th>
                        <th>Priority</th>
                        <th>Reported Date</th>
                        <th>Assigned To</th>
                        <th>Resolution</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($breakdownList): ?>

                    <?php foreach ($breakdownList as $item): ?>

                    <?php
                    $priorityClass = strtolower($item['priority']);
                    $statusClass = strtolower(str_replace(' ', '-', $item['status']));
                    ?>

                    <tr>
                        <td><?= (int)$item['id'] ?></td>

                        <td><?= htmlspecialchars($item['equipment_name']) ?></td>

                        <td><?= htmlspecialchars($item['equipment_code']) ?></td>

                        <td><?= htmlspecialchars($item['reported_by']) ?></td>

                        <td><?= htmlspecialchars($item['issue_description']) ?></td>

                        <td>
                            <span class="badge <?= htmlspecialchars($priorityClass) ?>">
                                <?= htmlspecialchars($item['priority']) ?>
                            </span>
                        </td>

                        <td><?= htmlspecialchars($item['reported_date']) ?></td>

                        <td><?= htmlspecialchars($item['assigned_to'] ?? 'Not Assigned') ?></td>

                        <td><?= htmlspecialchars($item['resolution'] ?? 'Not Resolved') ?></td>

                        <td>
                            <span class="badge <?= htmlspecialchars($statusClass) ?>">
                                <?= htmlspecialchars($item['status']) ?>
                            </span>
                        </td>
                    </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="10">No breakdown records found.</td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</body>
</html>
