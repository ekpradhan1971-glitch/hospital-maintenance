<?php

// Start the session
session_start();
require_once "../config/permissions.php";

requireRole([
    'Admin',
    'Technician',
    'Biomedical Engineer'
]);

// Check whether the administrator is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

// Connect to the database using PDO
require_once "../config/db.php";

// Get all equipment with its department name

// Get search and filter values
$search = trim($_GET["search"] ?? "");
$departmentFilter = $_GET["department"] ?? "";
$statusFilter = $_GET["status"] ?? "";

// Start the SQL query
$sql = "SELECT
            equipment.*,
            departments.department_name
        FROM equipment
        INNER JOIN departments
        ON equipment.department_id = departments.id
        WHERE 1=1";

// Store query parameters
$params = [];

// Search by equipment name or equipment code
if ($search != "") {

    $sql .= " AND (
        equipment.equipment_name LIKE :search
        OR equipment.equipment_code LIKE :search
    )";

    $params[":search"] = "%" . $search . "%";
}

// Filter by department
if ($departmentFilter != "") {

    $sql .= " AND equipment.department_id = :department";

    $params[":department"] = $departmentFilter;
}

// Filter by equipment status
if ($statusFilter != "") {

    $sql .= " AND equipment.status = :status";

    $params[":status"] = $statusFilter;
}

// Show newest equipment first
$sql .= " ORDER BY equipment.id DESC";

// Prepare the query
$stmt = $conn->prepare($sql);

// Execute the query
$stmt->execute($params);

// Get equipment records
$equipmentList = $stmt->fetchAll();

// Get department records for filter dropdown
$departmentQuery = $conn->query(
    "SELECT * FROM departments ORDER BY department_name ASC"
);

$departments = $departmentQuery->fetchAll();


?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Equipment Management | MedCare</title>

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
            top: 0;
            left: 0;
            background: #12394e;
            padding: 25px 18px;
            color: white;
        }

        .logo {
            font-size: 21px;
            font-weight: bold;
            margin-bottom: 40px;
        }

        .logo span {
            display: block;
            font-size: 10px;
            color: #a8c5d0;
            margin-top: 5px;
        }

        .sidebar a {
            display: block;
            padding: 13px 12px;
            color: #d5e5eb;
            text-decoration: none;
            border-radius: 7px;
            margin-bottom: 7px;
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
            padding: 35px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .topbar h1 {
            font-size: 26px;
            color: #173b50;
        }

        .topbar p {
            color: #82919a;
            font-size: 13px;
            margin-top: 7px;
        }

        .admin {
            background: white;
            padding: 12px 18px;
            border-radius: 8px;
            font-size: 13px;
        }

        /* ADD BUTTON */

        .add-button {
            display: inline-block;
            padding: 12px 20px;
            background: #119b91;
            color: white;
            text-decoration: none;
            border-radius: 7px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 22px;
        }

        .add-button:hover {
            background: #087d76;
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
            min-width: 850px;
        }

        th {
            background: #f5f8fa;
            color: #82919a;
            text-align: left;
            padding: 15px;
            font-size: 12px;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #edf1f4;
            font-size: 13px;
        }

        .status {
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .working {
            background: #e7f6ef;
            color: #218653;
        }

        .maintenance {
            background: #fff3dc;
            color: #b7791f;
        }

        .out {
            background: #fde8e8;
            color: #c53030;
        }

        .action a {
            text-decoration: none;
            margin-right: 10px;
            font-weight: 600;
        }

        .edit {
            color: #168aad;
        }

        .delete {
            color: #dc3545;
        }

        .empty {
            text-align: center;
            color: #82919a;
            padding: 30px;
        }

        @media(max-width: 800px) {

            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }

            .main-content {
                margin-left: 0;
                padding: 20px;
            }

            .topbar {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }

        }

        @media(max-width: 900px) {
            .table-container form>div {
                grid-template-columns: 1fr !important;
            }
        }

        .add-btn {
    display: inline-block;
    background: #078b88;
    color: #ffffff;
    padding: 11px 20px;
    border-radius: 8px;
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
    border: none;
    transition: all 0.3s ease;
    box-shadow: 0 3px 8px rgba(7, 139, 136, 0.15);
}

.add-btn:hover {
    background: #066d6b;
    color: #ffffff;
    transform: translateY(-2px);
    box-shadow: 0 5px 12px rgba(7, 139, 136, 0.25);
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

        <a href="../dashboard.php">▦ Dashboard</a>

        <a href="index.php" class="active">⚙ Equipment</a>

        <a href="../maintenance/">🔧 Maintenance</a>

        <a href="../calibration/">📋 Calibration</a>

        <a href="../breakdowns/">⚠ Breakdown Tickets</a>

        <a href="../vendors/">🏢 Vendors</a>

        <a href="../reports/">📊 Reports</a>

        <a href="../auth/logout.php">↪ Logout</a>

    </aside>


    <!-- MAIN CONTENT -->

    <main class="main-content">

        <div class="topbar">

            <div>
                <h1>Equipment Management</h1>

                <p>
                    Manage and monitor all hospital medical equipment.
                </p>
            </div>

            <div class="admin">
                👤 <?php echo htmlspecialchars($_SESSION["full_name"]); ?>
            </div>

        </div>


        <!-- ADD EQUIPMENT BUTTON -->

       <?php if (in_array($_SESSION['role'], ['Admin', 'Biomedical Engineer'], true)): ?>

<a href="add.php" class="add-btn">
    + Add Equipment
</a>

<?php endif; ?>


        <!-- EQUIPMENT TABLE -->

        <div class="table-container">

            <h2 class="table-heading">
                Registered Medical Equipment
            </h2>

            <table>

                <thead>

                    <tr>
                        <th>Equipment Code</th>
                        <th>Equipment Name</th>
                        <th>Category</th>
                        <th>Department</th>
                        <th>Manufacturer</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if (count($equipmentList) > 0): ?>

                        <?php foreach ($equipmentList as $item): ?>

                            <tr>

                                <td>
                                    <?php echo htmlspecialchars($item["equipment_code"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($item["equipment_name"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($item["category"] ?? "Not specified"); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($item["department_name"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($item["manufacturer"] ?? "Not specified"); ?>
                                </td>

                                <td>

                                    <?php

                                    $statusClass = "working";

                                    if ($item["status"] == "Under Maintenance") {
                                        $statusClass = "maintenance";
                                    }

                                    if ($item["status"] == "Out of Service") {
                                        $statusClass = "out";
                                    }

                                    ?>

                                    <span class="status <?php echo $statusClass; ?>">
                                        <?php echo htmlspecialchars($item["status"]); ?>
                                    </span>

                                </td>

                                <td class="action">

                                  <?php
if (in_array($_SESSION['role'], ['Admin', 'Biomedical Engineer'], true)) {
?>

<a href="edit.php?id=<?= (int)$item['id'] ?>" class="edit-btn">
    Edit
</a>

<a href="delete.php?id=<?= (int)$item['id'] ?>" class="delete-btn">
    Delete
</a>

<?php
}
?>  

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="empty">
                                No equipment records found.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>


            <!-- SEARCH AND FILTER SECTION -->

            <div class="table-container" style="margin-bottom: 22px;">

                <form method="GET" action="index.php">

                    <div style="
            display: grid;
            grid-template-columns: 2fr 1fr 1fr auto;
            gap: 12px;
            align-items: end;
        ">

                        <div>
                            <label>Search Equipment</label>

                            <input
                                type="text"
                                name="search"
                                placeholder="Search name or code..."
                                value="<?php echo htmlspecialchars($search); ?>"
                                style="width:100%; padding:12px; border:1px solid #dce5e9; border-radius:7px;">
                        </div>

                        <div>
                            <label>Department</label>

                            <select
                                name="department"
                                style="width:100%; padding:12px; border:1px solid #dce5e9; border-radius:7px;">

                                <option value="">All Departments</option>

                                <?php foreach ($departments as $department): ?>

                                    <option
                                        value="<?php echo $department["id"]; ?>"
                                        <?php echo ($departmentFilter == $department["id"]) ? "selected" : ""; ?>>
                                        <?php echo htmlspecialchars($department["department_name"]); ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>
                        </div>

                        <div>
                            <label>Status</label>

                            <select
                                name="status"
                                style="width:100%; padding:12px; border:1px solid #dce5e9; border-radius:7px;">

                                <option value="">All Status</option>

                                <option value="Working" <?php echo ($statusFilter == "Working") ? "selected" : ""; ?>>
                                    Working
                                </option>

                                <option value="Under Maintenance" <?php echo ($statusFilter == "Under Maintenance") ? "selected" : ""; ?>>
                                    Under Maintenance
                                </option>

                                <option value="Out of Service" <?php echo ($statusFilter == "Out of Service") ? "selected" : ""; ?>>
                                    Out of Service
                                </option>

                            </select>
                        </div>

                        <div style="display:flex; gap:8px;">

                            <button
                                type="submit"
                                style="padding:12px 18px; background:#119b91; color:white; border:none; border-radius:7px; cursor:pointer;">
                                Search
                            </button>

                            <a
                                href="index.php"
                                style="padding:12px 15px; background:#edf2f5; color:#344e5c; text-decoration:none; border-radius:7px;">
                                Reset
                            </a>

                        </div>

                    </div>

                </form>

            </div>


        </div>

    </main>

</body>

</html>