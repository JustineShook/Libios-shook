<?php
session_start();
include('db_connect.php');
?>

<!DOCTYPE html>
<html>
<head>
  <title>Student Login</title>
  <style>
    body { font-family: Arial; margin: 40px; background: #f2f2f2; }
    form { background: white; padding: 20px; border-radius: 8px; width: 350px; margin: auto; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
    input, button { width: 100%; padding: 10px; margin-top: 10px; }
    button { background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; }
    button:hover { background: #0056b3; }
    .message { text-align: center; margin-top: 20px; font-weight: bold; }
  </style>
</head>
<body>

<h2 align="center">Student Login</h2>

<form method="POST" action="">
  <input type="text" name="student_number" placeholder="Student ID" required>
  <input type="password" name="password" placeholder="Password" required>
  <button type="submit" name="login">Login</button>
</form>

<?php
if (isset($_POST['login'])) {
  $student_number = $_POST['student_number'];
  $password = $_POST['password'];

  // Check if student exists by student ID
  $query = "SELECT * FROM students WHERE student_number='$student_number'";
  $result = $conn->query($query);

  if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();

    if (password_verify($password, $row['password'])) {
      // ✅ Create session
      $_SESSION['student_id'] = $row['student_id'];
      $_SESSION['student_number'] = $row['student_number'];
      $_SESSION['full_name'] = $row['full_name'];

      echo "<p class='message' style='color:green;'>Login successful! Redirecting...</p>";
      echo "<script>setTimeout(() => { window.location='student/student_dashboard.php'; }, 1500);</script>";
    } else {
      echo "<p class='message' style='color:red;'>Incorrect password!</p>";
    }
  } else {
    echo "<p class='message' style='color:red;'>Student ID not found!</p>";
  }
}
?>
</body>
</html>
