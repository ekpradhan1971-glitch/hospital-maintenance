<?php
session_start();

require_once "../config/permissions.php";

requireRole(['Admin']);

require_once "../config/db.php";


// Check vendor ID
if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$id = (int) $_GET['id'];

// Fetch vendor details
$stmt = $conn->prepare(
    "SELECT * FROM vendors WHERE id = ?"
);

$stmt->execute([$id]);
$vendor = $stmt->fetch();

if (!$vendor) {
    header("Location: index.php");
    exit();
}

// Create CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = "";

// Delete vendor after confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $error = "Invalid request. Please try again.";

    } else {

        try {

            $delete = $conn->prepare(
                "DELETE FROM vendors WHERE id = ?"
            );

            $delete->execute([$id]);

            header("Location: index.php?success=deleted");
            exit();

        } catch (PDOException $e) {

            // Vendor may be linked to an AMC contract
            $error = "This vendor cannot be deleted because it may be linked to an AMC contract. Please check the related contracts first.";

        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Delete Vendor</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f7fb;
            margin: 0;
            padding: 30px;
            color: #263445;
        }

        .container {
            max-width: 550px;
            margin: 60px auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        h2 {
            color: #dc3545;
        }

        p {
            color: #555;
            line-height: 1.7;
        }

        .details {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
        }

        button {
            background: #dc3545;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 6px;
            cursor: pointer;
        }

        .cancel {
            display: inline-block;
            background: #6c757d;
            color: white;
            padding: 12px 20px;
            border-radius: 6px;
            text-decoration: none;
            margin-left: 8px;
        }

        .error {
            background: #fee2e2;
            color: #b91c1c;
            padding: 12px;
            border-radius: 7px;
        }
    </style>
</head>

<body>

<div class="container">

    <h2>Delete Vendor</h2>

    <p>
        Are you sure you want to delete this vendor?
    </p>

    <div class="details">

        <strong>Vendor Name:</strong>
        <?= htmlspecialchars($vendor['vendor_name']) ?>
        <br>

        <strong>Contact Person:</strong>
        <?= htmlspecialchars($vendor['contact_person'] ?? 'N/A') ?>
        <br>

        <strong>Phone:</strong>
        <?= htmlspecialchars($vendor['phone'] ?? 'N/A') ?>
        <br>

        <strong>Email:</strong>
        <?= htmlspecialchars($vendor['email'] ?? 'N/A') ?>

    </div>

    <?php if ($error): ?>
        <p class="error">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php endif; ?>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
        >

        <button type="submit">
            Yes, Delete Vendor
        </button>

        <a href="index.php" class="cancel">
            Cancel
        </a>

    </form>

</div>

</body>
</html>
