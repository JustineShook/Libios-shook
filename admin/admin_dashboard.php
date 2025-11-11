<?php
session_start();
include('../db_connect.php');

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// DEBUG: Approve a job
if (isset($_GET['approve'])) {
    $job_id = (int)$_GET['approve'];
    
    echo "<h3>DEBUG INFO:</h3>";
    echo "Job ID to approve: " . $job_id . "<br>";
    
    // Check current status
    $check = $conn->query("SELECT * FROM jobs WHERE job_id = $job_id");
    if ($check->num_rows > 0) {
        $job = $check->fetch_assoc();
        echo "Current status: " . $job['status'] . "<br>";
        
        // Update to 'open'
        $sql = "UPDATE jobs SET status='open' WHERE job_id=$job_id";
        echo "SQL Query: " . $sql . "<br>";
        
        if ($conn->query($sql)) {
            echo "Query executed successfully!<br>";
            echo "Affected rows: " . $conn->affected_rows . "<br>";
            
            // Check new status
            $check2 = $conn->query("SELECT status FROM jobs WHERE job_id = $job_id");
            $job2 = $check2->fetch_assoc();
            echo "New status: " . $job2['status'] . "<br>";
        } else {
            echo "Error: " . $conn->error . "<br>";
        }
    } else {
        echo "Job not found!<br>";
    }
    
    echo "<br><a href='admin_dashboard.php'>Go back</a>";
    exit(); // Stop here to see debug info
}

// Delete a job safely
if (isset($_GET['delete_job'])) {
    $job_id = (int)$_GET['delete_job'];
    $stmt = $conn->prepare("DELETE FROM jobs WHERE job_id=?");
    $stmt->bind_param("i", $job_id);
    if ($stmt->execute()) {
        header("Location: admin_dashboard.php");
        exit();
    } else {
        echo "Error deleting job: " . $stmt->error;
    }
}

// Fetch data
$students = $conn->query("SELECT * FROM students");
$companies = $conn->query("SELECT * FROM companies");
$jobs = $conn->query("SELECT * FROM jobs");
?>

<!DOCTYPE html>
<html>
<head>
  <title>Admin Dashboard</title>
  <style>
    body { font-family: Arial; padding: 20px; background: #f4f4f4; }
    h2 { text-align: center; }
    table { border-collapse: collapse; width: 100%; background: white; margin-bottom: 20px; }
    th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
    th { background: #007bff; color: white; }
    a { text-decoration: none; color: #007bff; }
    .status-pending { color: orange; font-weight: bold; }
    .status-open { color: green; font-weight: bold; }
    .status-closed { color: red; font-weight: bold; }
  </style>
</head>
<body>
<h2>Welcome, <?= htmlspecialchars($_SESSION['admin_username']); ?> 👋</h2>
<a href="admin_login.php">Logout</a>

<h3>Students</h3>
<table>
<tr><th>ID</th><th>Name</th><th>Email</th></tr>
<?php while($s = $students->fetch_assoc()) { ?>
<tr>
  <td><?= htmlspecialchars($s['student_id']); ?></td>
  <td><?= htmlspecialchars($s['full_name']); ?></td>
  <td><?= htmlspecialchars($s['email']); ?></td>
</tr>
<?php } ?>
</table>

<h3>Companies</h3>
<table>
<tr><th>ID</th><th>Name</th><th>Email</th></tr>
<?php while($c = $companies->fetch_assoc()) { ?>
<tr>
  <td><?= htmlspecialchars($c['company_id']); ?></td>
  <td><?= htmlspecialchars($c['company_name']); ?></td>
  <td><?= htmlspecialchars($c['email']); ?></td>
</tr>
<?php } ?>
</table>

<h3>Jobs</h3>
<table>
<tr><th>ID</th><th>Title</th><th>Status</th><th>Actions</th></tr>
<?php while($j = $jobs->fetch_assoc()) { ?>
<tr>
  <td><?= htmlspecialchars($j['job_id']); ?></td>
  <td><?= htmlspecialchars($j['job_title']); ?></td>
  <td class="status-<?= htmlspecialchars($j['status']); ?>">
    <?= htmlspecialchars($j['status']); ?>
  </td>
  <td>
    <a href="admin_dashboard.php?approve=<?= $j['job_id']; ?>">Approve</a> | 
    <a href="admin_dashboard.php?delete_job=<?= $j['job_id']; ?>" 
       onclick="return confirm('Are you sure you want to delete this job?')">Delete</a>
  </td>
</tr>
<?php } ?>
</table>
</body>
</html>