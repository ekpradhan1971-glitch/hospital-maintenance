
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db.php";

// Get search and filter values
$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';

// Build the SQL query
$sql = "SELECT
            e.*,
            d.department_name
        FROM equipment e
        LEFT JOIN departments d ON e.department_id = d.id
        WHERE 1=1";

$params = [];

if ($search !== '') {
    $sql .= " AND (
        e.equipment_name LIKE :search
        OR e.equipment_code LIKE :search
        OR e.manufacturer LIKE :search
    )";
    $params[':search'] = "%$search%";
}

if (in_array($status, ['Working', 'Under Maintenance', 'Out of Service'], true)) {
    $sql .= " AND e.status = :status";
    $params[':status'] = $status;
}

$sql .= " ORDER BY e.id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$equipmentList = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Equipment Report</title>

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
    min-width: 850px;
}

th, td {
    padding: 14px 12px;
    border-bottom: 1px solid #edf0f4;
    text-align: left;
    font-size: 13px;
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

.working {
    background: #e2f7ed;
    color: #16834d;
}

.maintenance {
    background: #fff2d9;
    color: #a66a00;
}

.out {
    background: #ffe5e5;
    color: #bd3434;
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
            <h2>Equipment Report</h2>
            <p class="subtitle">Complete hospital medical equipment records</p>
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
                placeholder="Search equipment..."
                value="<?= htmlspecialchars($search) ?>"
            >

            <select name="status">
                <option value="">All Status</option>

                <?php foreach (['Working', 'Under Maintenance', 'Out of Service'] as $item): ?>
                    <option value="<?= $item ?>"
                    <?= $status === $item ? 'selected' : '' ?>>
                        <?= $item ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <button type="submit">Filter</button>

            <a href="equipment_report.php" class="btn btn-light">
                Reset
            </a>

        </form>

        <p class="count">
            Total records found: <strong><?= count($equipmentList) ?></strong>
        </p>

        <div class="table-wrapper">

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Equipment Code</th>
                        <th>Equipment Name</th>
                        <th>Category</th>
                        <th>Manufacturer</th>
                        <th>Department</th>
                        <th>Purchase Date</th>
                        <th>Warranty Expiry</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($equipmentList): ?>

                    <?php foreach ($equipmentList as $equipment): ?>

                    <tr>
                        <td><?= (int)$equipment['id'] ?></td>

                        <td><?= htmlspecialchars($equipment['equipment_code']) ?></td>

                        <td><?= htmlspecialchars($equipment['equipment_name']) ?></td>

                        <td><?= htmlspecialchars($equipment['category'] ?? '') ?></td>

                        <td><?= htmlspecialchars($equipment['manufacturer'] ?? '') ?></td>

                        <td><?= htmlspecialchars($equipment['department_name'] ?? 'N/A') ?></td>

                        <td><?= htmlspecialchars($equipment['purchase_date'] ?? 'N/A') ?></td>

                        <td><?= htmlspecialchars($equipment['warranty_expiry'] ?? 'N/A') ?></td>

                        <td>
                            <?php
                            $class = 'working';

                            if ($equipment['status'] === 'Under Maintenance') {
                                $class = 'maintenance';
                            } elseif ($equipment['status'] === 'Out of Service') {
                                $class = 'out';
                            }
                            ?>

                            <span class="badge <?= $class ?>">
                                <?= htmlspecialchars($equipment['status']) ?>
                            </span>
                        </td>
                    </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="9">No equipment records found.</td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>

        </div>

    </div>

</div>

</body>
</html>
