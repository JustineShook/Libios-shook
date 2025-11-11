<?php include('db_connect.php'); ?>
<!DOCTYPE html>
<html>
<head>
  <title>Student Registration</title>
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

<h2 align="center">Student Registration</h2>

<form method="POST" action="">
  <input type="text" name="student_number" placeholder="Student Number" required>
  <input type="text" name="full_name" placeholder="Full Name" required>
  <input type="text" name="course" placeholder="Course" required>
  <input type="email" name="email" placeholder="Email" required>
  <input type="password" name="password" placeholder="Password" required>
  <button type="submit" name="register">Register</button>
</form>

<?php
if (isset($_POST['register'])) {
  $student_number = $_POST['student_number'];
  $full_name = $_POST['full_name'];
  $course = $_POST['course'];
  $email = $_POST['email'];
  $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

  // Check if email already exists
  $check = $conn->query("SELECT * FROM students WHERE email='$email'");
  if ($check->num_rows > 0) {
    echo "<p class='message' style='color:red;'>Email already registered!</p>";
  } else {
    $sql = "INSERT INTO students (student_number, full_name, course, email, password)
            VALUES ('$student_number', '$full_name', '$course', '$email', '$password')";

    if ($conn->query($sql) === TRUE) {
      echo "<p class='message' style='color:green;'>Registration successful!</p>";
    } else {
      echo "<p class='message' style='color:red;'>Error: " . $conn->error . "</p>";
    }
  }
}
?>
</body>
</html>
