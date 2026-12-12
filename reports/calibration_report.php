
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db.php";

$search = trim($_GET['search'] ?? '');
$result = $_GET['result'] ?? '';

$sql = "SELECT c.*, e.equipment_name, e.equipment_code
        FROM calibration c
        JOIN equipment e ON c.equipment_id = e.id
        WHERE 1=1";

$params = [];

if ($search !== '') {
    $sql .= " AND (
        e.equipment_name LIKE :search
        OR e.equipment_code LIKE :search
        OR c.certificate_number LIKE :search
        OR c.calibrated_by LIKE :search
    )";

    $params[':search'] = "%$search%";
}

if (in_array($result, ['Passed', 'Failed'], true)) {
    $sql .= " AND c.calibration_result = :result";
    $params[':result'] = $result;
}

$sql .= " ORDER BY c.next_due_date ASC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);

$calibrationList = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Calibration Report</title>

<style>
*{box-sizing:border-box}
body{margin:0;font-family:Arial,sans-serif;background:#f3f6fa;color:#263445}
.sidebar{width:240px;height:100vh;position:fixed;background:#142d43;color:white;padding:25px 15px}
.logo{font-size:21px;font-weight:bold;margin-bottom:35px}
.sidebar a{display:block;color:#d4e0e9;text-decoration:none;padding:13px;border-radius:7px;margin-bottom:7px}
.sidebar a:hover,.sidebar .active{background:#078b88;color:white}
.main{margin-left:240px;padding:35px}
.header{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:15px;margin-bottom:25px}
h2{margin:0 0 8px;color:#173b55}
.subtitle{color:#788899;margin:0}
.card{background:white;padding:24px;border-radius:12px;box-shadow:0 4px 15px #142d4310}
.filters{display:flex;flex-wrap:wrap;gap:12px;margin-bottom:22px}
input,select{padding:11px;border:1px solid #d8e0e8;border-radius:7px;font-size:14px}
button,.btn{background:#078b88;color:white;border:none;padding:11px 18px;border-radius:7px;cursor:pointer;text-decoration:none;font-size:14px}
.btn-light{background:#e9eef3;color:#34495e}
.table-wrapper{overflow-x:auto}
table{width:100%;border-collapse:collapse;min-width:950px}
th,td{padding:14px 12px;border-bottom:1px solid #edf0f4;text-align:left;font-size:13px}
th{background:#f6f9fb;color:#526477}
.badge{display:inline-block;padding:6px 10px;border-radius:20px;font-size:12px;font-weight:bold}
.passed{background:#e2f7ed;color:#16834d}
.failed{background:#ffe5e5;color:#bd3434}
.overdue{background:#ffe5e5;color:#bd3434}
.upcoming{background:#fff2d9;color:#a66a00}
.count{margin-bottom:18px;color:#607286}
@media(max-width:800px){
.sidebar{position:relative;width:100%;height:auto}
.main{margin-left:0;padding:18px}
}
@media print{
.sidebar,.filters,.print-btn{display:none!important}
.main{margin:0;padding:0}
body{background:white}
.card{box-shadow:none}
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
            <h2>Calibration Report</h2>
            <p class="subtitle">Equipment calibration history and due dates</p>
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
                placeholder="Search equipment or certificate..."
                value="<?= htmlspecialchars($search) ?>"
            >

            <select name="result">
                <option value="">All Results</option>
                <option value="Passed" <?= $result === 'Passed' ? 'selected' : '' ?>>Passed</option>
                <option value="Failed" <?= $result === 'Failed' ? 'selected' : '' ?>>Failed</option>
            </select>

            <button type="submit">Filter</button>

            <a href="calibration_report.php" class="btn btn-light">Reset</a>

        </form>

        <p class="count">
            Total records found:
            <strong><?= count($calibrationList) ?></strong>
        </p>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Equipment</th>
                        <th>Equipment Code</th>
                        <th>Calibration Date</th>
                        <th>Next Due Date</th>
                        <th>Certificate No.</th>
                        <th>Calibrated By</th>
                        <th>Result</th>
                        <th>Due Status</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($calibrationList): ?>

                    <?php foreach ($calibrationList as $item): ?>

                    <?php
                    $resultClass = $item['calibration_result'] === 'Passed'
                        ? 'passed' : 'failed';

                    $dueClass = $item['next_due_date'] < date('Y-m-d')
                        ? 'overdue' : 'upcoming';

                    $dueText = $item['next_due_date'] < date('Y-m-d')
                        ? 'Overdue' : 'Upcoming';
                    ?>

                    <tr>
                        <td><?= (int)$item['id'] ?></td>

                        <td><?= htmlspecialchars($item['equipment_name']) ?></td>

                        <td><?= htmlspecialchars($item['equipment_code']) ?></td>

                        <td><?= htmlspecialchars($item['calibration_date']) ?></td>

                        <td><?= htmlspecialchars($item['next_due_date']) ?></td>

                        <td><?= htmlspecialchars($item['certificate_number'] ?? 'N/A') ?></td>

                        <td><?= htmlspecialchars($item['calibrated_by'] ?? 'N/A') ?></td>

                        <td>
                            <span class="badge <?= $resultClass ?>">
                                <?= htmlspecialchars($item['calibration_result']) ?>
                            </span>
                        </td>

                        <td>
                            <span class="badge <?= $dueClass ?>">
                                <?= $dueText ?>
                            </span>
                        </td>
                    </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="9">No calibration records found.</td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>
        </div>

    </div>

</div>

</body>
</html>
