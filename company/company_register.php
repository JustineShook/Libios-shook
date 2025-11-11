<?php
include('../db_connect.php');

$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $company_name = $_POST['company_name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $address = $_POST['address'];
    $contact_person = $_POST['contact_person'];

    $stmt = $conn->prepare("INSERT INTO companies (company_name, email, password, address, contact_person, status) VALUES (?, ?, ?, ?, ?, 'active')");
    $stmt->bind_param("sssss", $company_name, $email, $password, $address, $contact_person);

    if ($stmt->execute()) {
        $message = "✅ Registration successful! You can now log in.";
    } else {
        $message = "❌ Error: Could not register company.";
    }
}
?>
<!DOCTYPE html>
<html>
<head><title>Company Register</title></head>
<body>
<h2>Company Registration</h2>
<p><?= $message ?></p>
<form method="POST">
    <input type="text" name="company_name" placeholder="Company Name" required><br>
    <input type="email" name="email" placeholder="Email" required><br>
    <input type="password" name="password" placeholder="Password" required><br>
    <input type="text" name="address" placeholder="Address" required><br>
    <input type="text" name="contact_person" placeholder="Contact Person" required><br>
    <button type="submit">Register</button>
</form>
</body>
</html>
