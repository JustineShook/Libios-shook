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

// Handle resume upload
if (isset($_POST['upload_resume'])) {
  if (isset($_FILES['resume']) && $_FILES['resume']['error'] == 0) {
    $allowed_types = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
    $max_size = 5 * 1024 * 1024; // 5MB
    
    $file_type = $_FILES['resume']['type'];
    $file_size = $_FILES['resume']['size'];
    $file_name = $_FILES['resume']['name'];
    $file_tmp = $_FILES['resume']['tmp_name'];
    
    // Get file extension
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    
    // Validate file type and size
    if (in_array($file_type, $allowed_types) && $file_size <= $max_size) {
      // Create uploads directory if it doesn't exist
      $upload_dir = '../uploads/resumes/';
      if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
      }
      
      // Delete old resume if exists
      $old_resume = $conn->query("SELECT resume FROM students WHERE student_id = $student_id")->fetch_assoc();
      if (!empty($old_resume['resume']) && file_exists($old_resume['resume'])) {
        unlink($old_resume['resume']);
      }
      
      // Generate unique filename
      $new_filename = 'resume_' . $student_id . '_' . time() . '.' . $file_ext;
      $resume_path = $upload_dir . $new_filename;
      
      // Move uploaded file
      if (move_uploaded_file($file_tmp, $resume_path)) {
        // Update database
        $stmt = $conn->prepare("UPDATE students SET resume = ? WHERE student_id = ?");
        $stmt->bind_param("si", $resume_path, $student_id);
        
        if ($stmt->execute()) {
          $message = "✅ Resume uploaded successfully!";
          $_SESSION['message'] = $message;
          header("Location: student_profile.php");
          exit();
        } else {
          $message = "❌ Error updating database.";
          unlink($resume_path); // Delete file if database update fails
        }
      } else {
        $message = "❌ Error uploading file.";
      }
    } else {
      $message = "❌ Invalid file. Please upload PDF or Word document (max 5MB).";
    }
  } else {
    $message = "❌ Please select a file to upload.";
  }
}

// Handle resume deletion
if (isset($_POST['delete_resume'])) {
  $old_resume = $conn->query("SELECT resume FROM students WHERE student_id = $student_id")->fetch_assoc();
  
  if (!empty($old_resume['resume'])) {
    // Delete file
    if (file_exists($old_resume['resume'])) {
      unlink($old_resume['resume']);
    }
    
    // Update database
    $stmt = $conn->prepare("UPDATE students SET resume = NULL WHERE student_id = ?");
    $stmt->bind_param("i", $student_id);
    
    if ($stmt->execute()) {
      $message = "✅ Resume deleted successfully!";
      $_SESSION['message'] = $message;
      header("Location: student_profile.php");
      exit();
    } else {
      $message = "❌ Error deleting resume.";
    }
  }
}

// Get student information
$student = $conn->query("SELECT * FROM students WHERE student_id = $student_id")->fetch_assoc();

// Check for session message
if (isset($_SESSION['message'])) {
  $message = $_SESSION['message'];
  unset($_SESSION['message']);
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>My Profile</title>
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
      background: #28a745;
      padding: 8px 14px;
      border-radius: 5px;
    }
    header a:hover { background: #218838; }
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
    .profile-card {
      background: white;
      padding: 30px;
      border-radius: 8px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
      margin-bottom: 20px;
    }
    .profile-card h3 {
      margin-top: 0;
      color: #333;
      border-bottom: 2px solid #007bff;
      padding-bottom: 10px;
    }
    .info-row {
      display: flex;
      padding: 12px 0;
      border-bottom: 1px solid #eee;
    }
    .info-row:last-child {
      border-bottom: none;
    }
    .info-label {
      font-weight: bold;
      width: 180px;
      color: #555;
    }
    .info-value {
      color: #333;
      flex: 1;
    }
    .resume-section {
      background: white;
      padding: 30px;
      border-radius: 8px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    .resume-section h3 {
      margin-top: 0;
      color: #333;
      border-bottom: 2px solid #007bff;
      padding-bottom: 10px;
    }
    .file-input {
      margin: 20px 0;
      padding: 20px;
      background: #f8f9fa;
      border-radius: 5px;
      border: 2px dashed #ddd;
    }
    .file-input input[type="file"] {
      width: 100%;
      padding: 10px;
      border: 1px solid #ddd;
      border-radius: 4px;
      background: white;
    }
    .file-info {
      font-size: 13px;
      color: #666;
      margin-top: 8px;
    }
    .resume-status {
      padding: 15px;
      background: #e9f7ef;
      border-left: 4px solid #28a745;
      border-radius: 5px;
      margin-bottom: 20px;
    }
    .resume-status.no-resume {
      background: #fff3cd;
      border-left-color: #ffc107;
    }
    .resume-file {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 15px;
      background: #f8f9fa;
      border-radius: 5px;
      margin: 15px 0;
    }
    .resume-file-info {
      display: flex;
      align-items: center;
    }
    .resume-file-icon {
      font-size: 30px;
      margin-right: 15px;
    }
    button {
      background: #007bff;
      color: white;
      border: none;
      padding: 10px 20px;
      border-radius: 5px;
      cursor: pointer;
      font-size: 14px;
    }
    button:hover {
      background: #0056b3;
    }
    .btn-danger {
      background: #dc3545;
    }
    .btn-danger:hover {
      background: #c82333;
    }
    .btn-success {
      background: #28a745;
    }
    .btn-success:hover {
      background: #218838;
    }
  </style>
</head>
<body>

<header>
  <h2>My Profile</h2>
  <a href="student_dashboard.php">← Back to Dashboard</a>
</header>

<div class="container">
  <?php if (!empty($message)) {
    $class = (strpos($message, '❌') !== false) ? 'message error' : 'message';
    echo "<div class='$class'>$message</div>";
  } ?>

  <!-- Personal Information -->
  <div class="profile-card">
    <h3>👤 Personal Information</h3>
    <div class="info-row">
      <div class="info-label">Student Number:</div>
      <div class="info-value"><?= htmlspecialchars($student['student_number']); ?></div>
    </div>
    <div class="info-row">
      <div class="info-label">Full Name:</div>
      <div class="info-value"><?= htmlspecialchars($student['full_name']); ?></div>
    </div>
    <div class="info-row">
      <div class="info-label">Course:</div>
      <div class="info-value"><?= htmlspecialchars($student['course']); ?></div>
    </div>
    <div class="info-row">
      <div class="info-label">Email:</div>
      <div class="info-value"><?= htmlspecialchars($student['email']); ?></div>
    </div>
    <div class="info-row">
      <div class="info-label">Status:</div>
      <div class="info-value"><?= htmlspecialchars($student['status']); ?></div>
    </div>
  </div>

  <!-- Resume Section -->
  <div class="resume-section">
    <h3>📄 My Resume</h3>
    
    <?php if (!empty($student['resume'])): ?>
      <div class="resume-status">
        <strong>✅ Resume Uploaded</strong><br>
        You can now apply for jobs!
      </div>
      
      <div class="resume-file">
        <div class="resume-file-info">
          <div class="resume-file-icon">📄</div>
          <div>
            <strong><?= basename($student['resume']); ?></strong><br>
            <small>Uploaded: <?= date('M d, Y', filemtime($student['resume'])); ?></small>
          </div>
        </div>
        <div>
          <a href="<?= htmlspecialchars($student['resume']); ?>" target="_blank">
            <button type="button" class="btn-success">View Resume</button>
          </a>
        </div>
      </div>

      <form method="POST" style="margin-top: 20px;">
        <button type="submit" name="delete_resume" class="btn-danger" 
                onclick="return confirm('Are you sure you want to delete your resume?')">
          🗑️ Delete Resume
        </button>
      </form>

      <hr style="margin: 30px 0;">
      <p><strong>Want to update your resume?</strong> Upload a new one below:</p>
    <?php else: ?>
      <div class="resume-status no-resume">
        <strong>⚠️ No Resume Uploaded</strong><br>
        Please upload your resume to start applying for jobs.
      </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
      <div class="file-input">
        <label style="display: block; margin-bottom: 10px; font-weight: bold; color: #333;">
          Choose Resume File:
        </label>
        <input type="file" name="resume" accept=".pdf,.doc,.docx" required>
        <p class="file-info">
          📌 Accepted formats: PDF, DOC, DOCX<br>
          📌 Maximum file size: 5MB
        </p>
      </div>
      <button type="submit" name="upload_resume">
        📤 Upload Resume
      </button>
    </form>
  </div>
</div>

</body>
</html>
```

---

## 2. Update your `student_dashboard.php` (already provided above)

Make sure you're using the updated version I provided earlier with Option 1.

---

## 3. Create the uploads folder structure

Create these folders manually or the code will create them automatically:
```
your-project/
├── uploads/
│   └── resumes/
├── student/
│   ├── student_dashboard.php
│   └── student_profile.php
└── db_connect.php