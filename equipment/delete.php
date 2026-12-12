
<?php
session_start();

require_once "../config/permissions.php";

requireRole(['Admin']);

require_once "../config/db.php";


// Connect to the database
require_once "../config/db.php";

// Get equipment ID from the URL
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

// If ID is invalid, return to equipment list
if (!$id || $id < 1) {
    header("Location: index.php");
    exit();
}

// Find the equipment record
$stmt = $conn->prepare(
    "SELECT * FROM equipment WHERE id = :id"
);

$stmt->execute([
    ":id" => $id
]);

$equipment = $stmt->fetch();

// If equipment does not exist, return to list
if (!$equipment) {
    header("Location: index.php");
    exit();
}

// Create a CSRF token if one does not exist
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Create an error message variable
$error = "";

// Check whether the confirmation form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Verify the security token
    $submittedToken = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $submittedToken)) {

        $error = "Invalid request. Please try again.";

    } else {

        try {

            // Delete the equipment record
            $deleteStmt = $conn->prepare(
                "DELETE FROM equipment WHERE id = :id"
            );

            $deleteStmt->execute([
                ":id" => $id
            ]);

            // Generate a new token
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

            // Return to equipment list
            header("Location: index.php");
            exit();

        } catch (PDOException $e) {

            // Related records may prevent deletion
            if ($e->getCode() == "23000") {

                $error = "This equipment has related maintenance, calibration or AMC records. It cannot be deleted.";

            } else {

                $error = "Unable to delete equipment. Please try again.";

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

    <title>Delete Equipment | MedCare</title>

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
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .container {
            background: white;
            width: 100%;
            max-width: 500px;
            padding: 35px;
            border-radius: 13px;
            text-align: center;
            box-shadow: 0 3px 20px rgba(0,0,0,0.06);
        }

        .warning-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }

        h1 {
            color: #173b50;
            font-size: 24px;
            margin-bottom: 12px;
        }

        .message {
            color: #82919a;
            font-size: 14px;
            line-height: 1.7;
            margin-bottom: 20px;
        }

        .equipment-info {
            background: #f5f8fa;
            padding: 18px;
            border-radius: 8px;
            margin-bottom: 22px;
            text-align: left;
            line-height: 1.8;
            font-size: 14px;
        }

        .error {
            background: #fde8e8;
            color: #c53030;
            padding: 13px;
            border-radius: 7px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        .buttons {
            display: flex;
            justify-content: center;
            gap: 12px;
        }

        .delete-button {
            background: #dc3545;
            color: white;
            border: none;
            padding: 13px 22px;
            border-radius: 7px;
            cursor: pointer;
            font-weight: 600;
        }

        .cancel-button {
            background: #edf2f5;
            color: #344e5c;
            text-decoration: none;
            padding: 13px 22px;
            border-radius: 7px;
            font-size: 13px;
        }

    </style>

</head>

<body>

    <div class="container">

        <div class="warning-icon">⚠️</div>

        <h1>Delete Equipment?</h1>

        <p class="message">
            Are you sure you want to delete this equipment?
            This action cannot be undone.
        </p>

        <div class="equipment-info">

            <strong>Equipment Code:</strong>
            <?php echo htmlspecialchars($equipment["equipment_code"]); ?>

            <br>

            <strong>Equipment Name:</strong>
            <?php echo htmlspecialchars($equipment["equipment_name"]); ?>

            <br>

            <strong>Manufacturer:</strong>
            <?php echo htmlspecialchars($equipment["manufacturer"] ?? "Not specified"); ?>

        </div>

        <?php if ($error != ""): ?>

            <div class="error">
                <?php echo htmlspecialchars($error); ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>"
            >

            <div class="buttons">

                <button type="submit" class="delete-button">
                    Yes, Delete
                </button>

                <a href="index.php" class="cancel-button">
                    Cancel
                </a>

            </div>

        </form>

    </div>

</body>

</html>
