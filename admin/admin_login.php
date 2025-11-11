<?php
session_start();
include('../db_connect.php');

$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
  $username = $_POST['username'];
  $password = $_POST['password'];

  $stmt = $conn->prepare("SELECT * FROM admins WHERE username = ?");
  $stmt->bind_param("s", $username);
  $stmt->execute();
  $result = $stmt->get_result();

  if ($row = $result->fetch_assoc()) {
    if (password_verify($password, $row['password'])) {
      $_SESSION['admin_id'] = $row['admin_id'];
      $_SESSION['admin_username'] = $row['username'];
      header("Location: admin_dashboard.php");
      exit();
    } else {
      $message = "❌ Incorrect password.";
    }
  } else {
    $message = "❌ Admin not found.";
  }
}       
?>

<!DOCTYPE html>
<html>
<head><title>Admin Login</title></head>
<body>
<h2>Admin Login</h2>
<p><?= $message ?></p>
<form method="POST">
  <input type="text" name="username" placeholder="Username" required><br>
  <input type="password" name="password" placeholder="Password" required><br>
  <button type="submit">Login</button>
</form>
</body>
</html>
