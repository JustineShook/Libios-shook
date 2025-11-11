<?php
session_start();
include('../db_connect.php');

// Redirect if not logged in
if (!isset($_SESSION['student_id'])) {
  header("Location: ../login.php");
  exit();
}

$student_id = $_SESSION['student_id'];
$message = "";

// If student clicks "Apply"
if (isset($_POST['apply'])) {
  $job_id = $_POST['job_id'];

  // Check if student has uploaded resume in their profile
  $student_check = $conn->prepare("SELECT resume FROM students WHERE student_id = ?");
  $student_check->bind_param("i", $student_id);
  $student_check->execute();
  $student_result = $student_check->get_result();
  $student_data = $student_result->fetch_assoc();

  if (empty($student_data['resume'])) {
    $message = "⚠️ Please upload your resume in your profile first before applying.";
  } else {
    // Check if already applied
    $check = $conn->prepare("SELECT * FROM applications WHERE job_id = ? AND student_id = ?");
    $check->bind_param("ii", $job_id, $student_id);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows > 0) {
      $message = "⚠️ You already applied for this job.";
    } else {
      // Insert application
      $insert = $conn->prepare("INSERT INTO applications (job_id, student_id) VALUES (?, ?)");
      $insert->bind_param("ii", $job_id, $student_id);
      
      if ($insert->execute()) {
        $message = "✅ Application submitted successfully!";
      } else {
        $message = "❌ Error applying for job.";
      }
    }
  }
}

// Get student info including resume status
$student_info = $conn->query("SELECT resume FROM students WHERE student_id = $student_id")->fetch_assoc();
$has_resume = !empty($student_info['resume']);

// Get all open jobs
$jobs = $conn->query("SELECT * FROM jobs WHERE status = 'open' ORDER BY job_id DESC");
?>

<!DOCTYPE html>
<html>
<head>
  <title>Student Dashboard</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      background: #f8f9fa;
      margin: 0;
      padding: 0;
    }
    header {
      background: #007bff;
      color: white;
      padding: 15px 20px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    header a {
      color: white;
      text-decoration: none;
      background: #dc3545;
      padding: 8px 14px;
      border-radius: 5px;
      margin-left: 10px;
    }
    header a:hover { background: #b02a37; }
    header .profile-link {
      background: #28a745;
    }
    header .profile-link:hover { background: #218838; }
    .container {
      width: 90%;
      max-width: 800px;
      margin: 30px auto;
    }
    .message {
      text-align: center;
      padding: 10px;
      font-weight: bold;
      background: #e9f7ef;
      color: #2e7d32;
      border-radius: 5px;
      margin-bottom: 20px;
    }
    .message.error {
      background: #ffebee;
      color: #c62828;
    }
    .message.warning {
      background: #fff3cd;
      color: #856404;
    }
    .resume-alert {
      background: #fff3cd;
      border-left: 4px solid #ffc107;
      padding: 15px;
      margin-bottom: 20px;
      border-radius: 5px;
    }
    .resume-alert a {
      color: #007bff;
      text-decoration: none;
      font-weight: bold;
    }
    .job {
      background: white;
      padding: 20px;
      margin: 15px 0;
      border-radius: 8px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    button {
      background: #007bff;
      color: white;
      border: none;
      padding: 10px 15px;
      border-radius: 5px;
      cursor: pointer;
    }
    button:hover {
      background: #0056b3;
    }
    button:disabled {
      background: #6c757d;
      cursor: not-allowed;
    }
  </style>
</head>
<body>

<header>
  <h2>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?> 👋</h2>
  <div>
    <a href="student_profile.php" class="profile-link">My Profile</a>
    <a href="../logout.php">Logout</a>
  </div>
</header>

<div class="container">
  <?php if (!empty($message)) {
    $class = 'message';
    if (strpos($message, '❌') !== false) $class .= ' error';
    if (strpos($message, '⚠️') !== false) $class .= ' warning';
    echo "<div class='$class'>$message</div>";
  } ?>

  <?php if (!$has_resume): ?>
    <div class="resume-alert">
      <strong>⚠️ Resume Required!</strong><br>
      You need to upload your resume before applying for jobs. 
      <a href="student_profile.php">Upload Resume Now →</a>
    </div>
  <?php endif; ?>

  <h3>Available Job Listings</h3>

  <?php
  if ($jobs->num_rows > 0) {
    while ($row = $jobs->fetch_assoc()) {
      echo "<div class='job'>
              <h3>" . htmlspecialchars($row['job_title']) . "</h3>
              <p><b>Description:</b> " . htmlspecialchars($row['job_description']) . "</p>
              <p><b>Qualifications:</b> " . htmlspecialchars($row['qualifications']) . "</p>
              <form method='POST'>
                <input type='hidden' name='job_id' value='" . $row['job_id'] . "'>";
      
      if ($has_resume) {
        echo "<button type='submit' name='apply'>Apply Now</button>";
      } else {
        echo "<button type='button' disabled>Upload Resume First</button>";
      }
      
      echo "  </form>
            </div>";
    }
  } else {
    echo "<p>No available jobs at the moment.</p>";
  }
  ?>
</div>

</body>
</html>