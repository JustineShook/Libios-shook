<?php
session_start();
include('../db_connect.php');

if (!isset($_SESSION['company_id'])) {
    header("Location: company_login.php");
    exit();
}

$company_id = $_SESSION['company_id'];
$message = "";

// Post new job
if (isset($_POST['post_job'])) {
    $job_title = $_POST['job_title'];
    $job_description = $_POST['job_description'];
    $qualifications = $_POST['qualifications'];

    // Changed status from 'open' to 'pending'
    $stmt = $conn->prepare("INSERT INTO jobs (company_id, job_title, job_description, qualifications, status) VALUES (?, ?, ?, ?, 'pending')");
    $stmt->bind_param("isss", $company_id, $job_title, $job_description, $qualifications);

    if ($stmt->execute()) {
        $message = "✅ Job posted successfully! Waiting for admin approval.";
    } else {
        $message = "❌ Failed to post job.";
    }
}

// Fetch company jobs
$jobs = $conn->query("SELECT * FROM jobs WHERE company_id = $company_id ORDER BY job_id DESC");

// Fetch applicants with resume information
$applicants = $conn->query("
    SELECT 
        a.application_id, 
        a.date_applied,
        a.status as application_status,
        j.job_title, 
        s.student_id,
        s.full_name,
        s.email,
        s.course,
        s.resume
    FROM applications a
    JOIN jobs j ON a.job_id = j.job_id
    JOIN students s ON a.student_id = s.student_id
    WHERE j.company_id = $company_id
    ORDER BY a.date_applied DESC
");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Company Dashboard</title>
    <style>
        body { font-family: Arial; padding: 20px; background: #f4f4f4; }
        h2 { text-align: center; }
        .message { padding: 10px; background: #d4edda; border: 1px solid #c3e6cb; color: #155724; margin: 10px 0; }
        form { background: white; padding: 20px; margin-bottom: 20px; border-radius: 5px; }
        input, textarea { width: 100%; padding: 8px; margin: 5px 0; border: 1px solid #ddd; border-radius: 4px; }
        button { background: #007bff; color: white; padding: 10px 20px; border: none; cursor: pointer; border-radius: 4px; }
        button:hover { background: #0056b3; }
        .status-pending { color: orange; font-weight: bold; }
        .status-open { color: green; font-weight: bold; }
        .status-closed { color: red; font-weight: bold; }
        table { border-collapse: collapse; width: 100%; background: white; margin-bottom: 20px; border-radius: 5px; overflow: hidden; }
        th, td { border: 1px solid #ccc; padding: 12px; text-align: left; }
        th { background: #007bff; color: white; }
        .btn-view-resume {
            background: #28a745;
            color: white;
            padding: 6px 12px;
            text-decoration: none;
            border-radius: 4px;
            font-size: 13px;
            display: inline-block;
        }
        .btn-view-resume:hover {
            background: #218838;
        }
        .btn-disabled {
            background: #6c757d;
            cursor: not-allowed;
        }
        .no-resume {
            color: #dc3545;
            font-size: 13px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .logout-btn {
            background: #dc3545;
            color: white;
            padding: 8px 16px;
            text-decoration: none;
            border-radius: 4px;
        }
        .logout-btn:hover {
            background: #c82333;
        }
        .applicant-info {
            font-size: 13px;
            color: #666;
            margin-top: 4px;
        }
        .application-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: bold;
        }
        .badge-pending { background: #fff3cd; color: #856404; }
        .badge-accepted { background: #d4edda; color: #155724; }
        .badge-rejected { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>

<div class="header">
    <h2>Welcome, <?= htmlspecialchars($_SESSION['company_name']); ?> 👋</h2>
    <a href="company_logout.php" class="logout-btn">Logout</a>
</div>

<?php if ($message): ?>
    <div class="message"><?= htmlspecialchars($message); ?></div>
<?php endif; ?>

<h3>Post a New Job</h3>
<form method="POST">
    <input type="text" name="job_title" placeholder="Job Title" required><br>
    <textarea name="job_description" placeholder="Job Description" rows="4" required></textarea><br>
    <textarea name="qualifications" placeholder="Qualifications" rows="4" required></textarea><br>
    <button type="submit" name="post_job">📝 Post Job</button>
</form>

<h3>Your Job Listings</h3>
<table>
<tr><th>Job Title</th><th>Status</th><th>Description</th></tr>
<?php while ($row = $jobs->fetch_assoc()) { ?>
<tr>
    <td><?= htmlspecialchars($row['job_title']); ?></td>
    <td class="status-<?= htmlspecialchars($row['status']); ?>">
        <?= htmlspecialchars(ucfirst($row['status'])); ?>
    </td>
    <td><?= htmlspecialchars(substr($row['job_description'], 0, 100)); ?>...</td>
</tr>
<?php } ?>
</table>

<h3>📋 Job Applicants</h3>
<table>
<tr>
    <th>Applicant Name</th>
    <th>Course</th>
    <th>Applied For</th>
    <th>Application Date</th>
    <th>Status</th>
    <th>Resume</th>
</tr>
<?php if ($applicants->num_rows > 0): ?>
    <?php while ($row = $applicants->fetch_assoc()) { ?>
    <tr>
        <td>
            <strong><?= htmlspecialchars($row['full_name']); ?></strong>
            <div class="applicant-info">
                📧 <?= htmlspecialchars($row['email']); ?>
            </div>
        </td>
        <td><?= htmlspecialchars($row['course']); ?></td>
        <td><?= htmlspecialchars($row['job_title']); ?></td>
        <td><?= date('M d, Y', strtotime($row['application_date'])); ?></td>
        <td>
            <span class="application-badge badge-<?= htmlspecialchars($row['application_status']); ?>">
                <?= htmlspecialchars(ucfirst($row['application_status'])); ?>
            </span>
        </td>
        <td>
            <?php if (!empty($row['resume']) && file_exists($row['resume'])): ?>
                <a href="<?= htmlspecialchars($row['resume']); ?>" target="_blank" class="btn-view-resume">
                    📄 View Resume
                </a>
            <?php else: ?>
                <span class="no-resume">❌ No Resume</span>
            <?php endif; ?>
        </td>
    </tr>
    <?php } ?>
<?php else: ?>
    <tr>
        <td colspan="6" style="text-align: center; color: #999;">
            No applicants yet. Your job postings will appear here once approved.
        </td>
    </tr>
<?php endif; ?>
</table>

</body>
</html>