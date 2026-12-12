
<?php
session_start();

require_once "../config/permissions.php";

requireRole(['Admin']);

require_once "../config/db.php";

$error = "";

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $vendor_name = trim($_POST['vendor_name'] ?? '');
    $contact_person = trim($_POST['contact_person'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $services_provided = trim($_POST['services_provided'] ?? '');

    // Validate required fields
    if ($vendor_name === '') {
        $error = "Please enter the vendor name.";
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {

        // Insert vendor into database
        $sql = "
            INSERT INTO vendors
            (
                vendor_name,
                contact_person,
                phone,
                email,
                address,
                services_provided
            )
            VALUES (?, ?, ?, ?, ?, ?)
        ";

        $stmt = $conn->prepare($sql);

        $stmt->execute([
            $vendor_name,
            $contact_person !== '' ? $contact_person : null,
            $phone !== '' ? $phone : null,
            $email !== '' ? $email : null,
            $address !== '' ? $address : null,
            $services_provided !== '' ? $services_provided : null
        ]);

        header("Location: index.php?success=added");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Add New Vendor</title>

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

        <h1>Add New Vendor</h1>

        <p class="subtitle">
            Enter the details of the equipment service provider.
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
                placeholder="Enter company name"
                value="<?= htmlspecialchars($_POST['vendor_name'] ?? '') ?>"
                required
            >

            <label>Contact Person</label>

            <input
                type="text"
                name="contact_person"
                placeholder="Enter contact person name"
                value="<?= htmlspecialchars($_POST['contact_person'] ?? '') ?>"
            >

            <label>Phone Number</label>

            <input
                type="text"
                name="phone"
                placeholder="Enter phone number"
                value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
            >

            <label>Email Address</label>

            <input
                type="email"
                name="email"
                placeholder="Enter email address"
                value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
            >

            <label>Vendor Address</label>

            <textarea
                name="address"
                placeholder="Enter company address"
            ><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>

            <label>Services Provided</label>

            <textarea
                name="services_provided"
                placeholder="Example: Ventilator repair, calibration, equipment servicing"
            ><?= htmlspecialchars($_POST['services_provided'] ?? '') ?></textarea>

            <button type="submit" class="submit-btn">
                Save Vendor
            </button>

            <a href="index.php" class="cancel-btn">
                Cancel
            </a>

        </form>

    </div>

</div>

</body>
</html>
