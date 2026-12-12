
<?php
session_start();

require_once "../config/permissions.php";

requireRole(['Admin']);

require_once "../config/db.php";


$error = "";

// Check vendor ID
if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$id = (int) $_GET['id'];

// Get existing vendor
$stmt = $conn->prepare(
    "SELECT * FROM vendors WHERE id = ?"
);

$stmt->execute([$id]);
$vendor = $stmt->fetch();

if (!$vendor) {
    header("Location: index.php");
    exit();
}

// Update vendor details
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $vendor_name = trim($_POST['vendor_name'] ?? '');
    $contact_person = trim($_POST['contact_person'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $services_provided = trim($_POST['services_provided'] ?? '');

    if ($vendor_name === '') {
        $error = "Vendor name is required.";
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {

        $update = $conn->prepare("
            UPDATE vendors
            SET
                vendor_name = ?,
                contact_person = ?,
                phone = ?,
                email = ?,
                address = ?,
                services_provided = ?
            WHERE id = ?
        ");

        $update->execute([
            $vendor_name,
            $contact_person !== '' ? $contact_person : null,
            $phone !== '' ? $phone : null,
            $email !== '' ? $email : null,
            $address !== '' ? $address : null,
            $services_provided !== '' ? $services_provided : null,
            $id
        ]);

        header("Location: index.php?success=updated");
        exit();
    }

    // Preserve entered values if validation fails
    $vendor['vendor_name'] = $vendor_name;
    $vendor['contact_person'] = $contact_person;
    $vendor['phone'] = $phone;
    $vendor['email'] = $email;
    $vendor['address'] = $address;
    $vendor['services_provided'] = $services_provided;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Edit Vendor</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f4f7fb;
            margin: 0;
            padding: 30px;
            color: #263445;
        }

        .container {
            max-width: 750px;
            margin: 30px auto;
        }

        .form-box {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.06);
        }

        h1 {
            color: #17324d;
            margin-top: 0;
        }

        .subtitle {
            color: #718096;
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin: 18px 0 8px;
            font-weight: bold;
        }

        input, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #dce3eb;
            border-radius: 7px;
            font-size: 14px;
        }

        textarea {
            min-height: 90px;
            resize: vertical;
        }

        input:focus, textarea:focus {
            outline: none;
            border-color: #0d9488;
        }

        .submit-btn {
            background: #0d9488;
            color: white;
            border: none;
            padding: 13px 22px;
            border-radius: 7px;
            margin-top: 25px;
            cursor: pointer;
            font-size: 15px;
        }

        .cancel-btn {
            display: inline-block;
            background: #e5e7eb;
            color: #374151;
            padding: 13px 22px;
            border-radius: 7px;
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

    <div class="form-box">

        <h1>Edit Vendor</h1>

        <p class="subtitle">
            Update the service provider information.
        </p>

        <?php if ($error): ?>
            <p class="error">
                <?= htmlspecialchars($error) ?>
            </p>
        <?php endif; ?>

        <form method="POST">

            <label>Vendor / Company Name *</label>

            <input
                type="text"
                name="vendor_name"
                value="<?= htmlspecialchars($vendor['vendor_name']) ?>"
                required
            >

            <label>Contact Person</label>

            <input
                type="text"
                name="contact_person"
                value="<?= htmlspecialchars($vendor['contact_person'] ?? '') ?>"
            >

            <label>Phone Number</label>

            <input
                type="text"
                name="phone"
                value="<?= htmlspecialchars($vendor['phone'] ?? '') ?>"
            >

            <label>Email Address</label>

            <input
                type="email"
                name="email"
                value="<?= htmlspecialchars($vendor['email'] ?? '') ?>"
            >

            <label>Vendor Address</label>

            <textarea name="address"><?= htmlspecialchars($vendor['address'] ?? '') ?></textarea>

            <label>Services Provided</label>

            <textarea name="services_provided"><?= htmlspecialchars($vendor['services_provided'] ?? '') ?></textarea>

            <button type="submit" class="submit-btn">
                Update Vendor
            </button>

            <a href="index.php" class="cancel-btn">
                Cancel
            </a>

        </form>

    </div>

</div>

</body>
</html>
