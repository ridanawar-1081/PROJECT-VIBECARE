<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: index.php");
    exit();
}
include '../config/database.php';

// ADD Job Application
if(isset($_POST['add_job'])) {
    $user_id = $_POST['user_id'];
    $company_name = $_POST['company_name'];
    $job_status = $_POST['job_status'];
    $application_date = $_POST['application_date'];
    $months_unemp = $_POST['months_unemp'];
    
    $result = $conn->query("SELECT MAX(Job_ID) as max FROM Job_Monitoring");
    $next_id = ($result->fetch_assoc()['max'] ?? 0) + 1;
    
    $sql = "INSERT INTO Job_Monitoring (Job_ID, User_ID, Company_Name, Job_Status, Date_of_Application, Months_Unemp) 
            VALUES ($next_id, $user_id, '$company_name', '$job_status', '$application_date', '$months_unemp')";
    
    if($conn->query($sql)) {
        $success = "✅ Job application added successfully!";
    } else {
        $error = "Error: " . $conn->error;
    }
}

// EDIT Job Application
if(isset($_POST['edit_job'])) {
    $job_id = $_POST['job_id'];
    $user_id = $_POST['user_id'];
    $company_name = $_POST['company_name'];
    $job_status = $_POST['job_status'];
    $application_date = $_POST['application_date'];
    $months_unemp = $_POST['months_unemp'];
    
    $sql = "UPDATE Job_Monitoring SET 
            User_ID = $user_id, 
            Company_Name = '$company_name', 
            Job_Status = '$job_status', 
            Date_of_Application = '$application_date', 
            Months_Unemp = '$months_unemp'
            WHERE Job_ID = $job_id";
    
    if($conn->query($sql)) {
        $success = "✅ Job application updated!";
        header("Location: job_monitoring.php");
        exit();
    } else {
        $error = "Error: " . $conn->error;
    }
}

// DELETE Job Application
if(isset($_GET['delete'])) {
    $job_id = $_GET['delete'];
    $conn->query("DELETE FROM Job_Monitoring WHERE Job_ID = $job_id");
    header("Location: job_monitoring.php");
    exit();
}

// Get data for editing
$edit_data = null;
if(isset($_GET['edit'])) {
    $edit_id = $_GET['edit'];
    $result = $conn->query("SELECT * FROM Job_Monitoring WHERE Job_ID = $edit_id");
    $edit_data = $result->fetch_assoc();
}

// Get all job applications
$jobs = $conn->query("
    SELECT jm.*, u.NID 
    FROM Job_Monitoring jm 
    LEFT JOIN User u ON jm.User_ID = u.User_ID 
    ORDER BY jm.Job_ID DESC
");

$users = $conn->query("SELECT User_ID, NID FROM User");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Job Monitoring - VibecCare</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f0f2f5; }
        
        .sidebar {
            width: 260px;
            background: linear-gradient(180deg, #1a1a2e 0%, #16213e 100%);
            position: fixed;
            height: 100%;
            padding: 30px 0;
        }
        .sidebar h3 { text-align: center; color: white; padding: 20px; }
        .sidebar a { color: white; padding: 14px 25px; display: block; text-decoration: none; }
        .sidebar a:hover, .sidebar a.active { background: #0f3460; border-left: 4px solid #00b894; }
        
        .header {
            background: white;
            padding: 20px 30px;
            position: fixed;
            top: 0;
            right: 0;
            left: 260px;
            display: flex;
            justify-content: space-between;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .content {
            margin-left: 280px;
            padding: 100px 40px 40px;
        }
        
        .card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .card h2 {
            color: #1a1a2e;
            margin-bottom: 20px;
            border-bottom: 2px solid #f0f2f5;
            padding-bottom: 10px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        .form-group {
            display: flex;
            flex-direction: column;
        }
        .form-group label {
            font-weight: 600;
            margin-bottom: 5px;
            font-size: 13px;
        }
        .form-group input, .form-group select {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
        }
        
        .btn-submit {
            background: #00b894;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            margin-top: 15px;
            font-weight: 600;
        }
        .btn-edit {
            background: #3498db;
            color: white;
            padding: 5px 12px;
            text-decoration: none;
            border-radius: 5px;
            font-size: 12px;
            margin-right: 5px;
            display: inline-block;
        }
        .btn-delete {
            background: #e74c3c;
            color: white;
            padding: 5px 12px;
            text-decoration: none;
            border-radius: 5px;
            font-size: 12px;
            display: inline-block;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        th {
            background: #f8f9fa;
            font-weight: 600;
        }
        
        .status-Applied { color: #3498db; font-weight: bold; }
        .status-Interview { color: #f39c12; font-weight: bold; }
        .status-Hired { color: #27ae60; font-weight: bold; }
        .status-Rejected { color: #e74c3c; font-weight: bold; }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

<div class="sidebar">
    <h3>🏢 VibecCare</h3>
    <a href="dashboard.php">📊 Dashboard</a>
    <a href="manage_users.php">👥 Manage Users</a>
    <a href="manage_admins.php">👑 Manage Admins</a>
    <a href="support_tickets.php">🎫 Support Tickets</a>
    <a href="job_monitoring.php" class="active">💼 Job Monitoring</a>
    <a href="skill_bridge.php">📚 Skill Bridge</a>
    <a href="allowances.php">💰 Allowances</a>
    <a href="logout.php">🚪 Logout</a>
</div>

<div class="header">
    <h2>💼 Job Monitoring</h2>
    <div>Welcome, <strong><?php echo $_SESSION['admin_uname']; ?></strong></div>
</div>

<div class="content">
    <?php if(isset($success)): ?>
        <div class="alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    <?php if(isset($error)): ?>
        <div class="alert-error"><?php echo $error; ?></div>
    <?php endif; ?>

    <!-- ADD / EDIT FORM -->
    <div class="card">
        <h2><?php echo $edit_data ? '✏️ Edit Job Application' : '➕ Add New Job Application'; ?></h2>
        <form method="POST">
            <?php if($edit_data): ?>
                <input type="hidden" name="job_id" value="<?php echo $edit_data['Job_ID']; ?>">
            <?php endif; ?>
            <div class="form-row">
                <div class="form-group">
                    <label>Select Citizen</label>
                    <select name="user_id" required>
                        <option value="">Select User</option>
                        <?php 
                        $users = $conn->query("SELECT User_ID, NID FROM User");
                        while($user = $users->fetch_assoc()): 
                            $selected = ($edit_data && $edit_data['User_ID'] == $user['User_ID']) ? 'selected' : '';
                        ?>
                            <option value="<?php echo $user['User_ID']; ?>" <?php echo $selected; ?>>
                                <?php echo $user['NID']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Company Name</label>
                    <input type="text" name="company_name" value="<?php echo $edit_data['Company_Name'] ?? ''; ?>" required>
                </div>
                <div class="form-group">
                    <label>Job Status</label>
                    <select name="job_status" required>
                        <option value="Applied" <?php echo ($edit_data && $edit_data['Job_Status'] == 'Applied') ? 'selected' : ''; ?>>Applied</option>
                        <option value="Interview" <?php echo ($edit_data && $edit_data['Job_Status'] == 'Interview') ? 'selected' : ''; ?>>Interview Scheduled</option>
                        <option value="Hired" <?php echo ($edit_data && $edit_data['Job_Status'] == 'Hired') ? 'selected' : ''; ?>>Hired</option>
                        <option value="Rejected" <?php echo ($edit_data && $edit_data['Job_Status'] == 'Rejected') ? 'selected' : ''; ?>>Rejected</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Application Date</label>
                    <input type="date" name="application_date" value="<?php echo $edit_data['Date_of_Application'] ?? date('Y-m-d'); ?>" required>
                </div>
                <div class="form-group">
                    <label>Months Unemployed</label>
                    <input type="text" name="months_unemp" value="<?php echo $edit_data['Months_Unemp'] ?? ''; ?>" placeholder="e.g., 3 months">
                </div>
            </div>
            <button type="submit" name="<?php echo $edit_data ? 'edit_job' : 'add_job'; ?>" class="btn-submit">
                <?php echo $edit_data ? '✏️ Update Job Application' : '➕ Add Job Application'; ?>
            </button>
            <?php if($edit_data): ?>
                <a href="job_monitoring.php" style="margin-left: 15px; color: #666;">Cancel</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- VIEW ALL JOB APPLICATIONS -->
    <div class="card">
        <h2>📋 All Job Applications</h2>
        <?php if($jobs->num_rows > 0): ?>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Citizen NID</th>
                            <th>Company</th>
                            <th>Status</th>
                            <th>Application Date</th>
                            <th>Months Unemployed</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($job = $jobs->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $job['Job_ID']; ?></td>
                            <td><?php echo $job['NID'] ?? 'N/A'; ?></td>
                            <td><strong><?php echo $job['Company_Name']; ?></strong></td>
                            <td class="status-<?php echo $job['Job_Status']; ?>"><?php echo $job['Job_Status']; ?></td>
                            <td><?php echo $job['Date_of_Application']; ?></td>
                            <td><?php echo $job['Months_Unemp']; ?></td>
                            <td>
                                <a href="?edit=<?php echo $job['Job_ID']; ?>" class="btn-edit">✏️ Edit</a>
                                <a href="?delete=<?php echo $job['Job_ID']; ?>" class="btn-delete" onclick="return confirm('Delete this job application?')">🗑️ Delete</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p style="text-align: center; padding: 40px;">📭 No job applications found. Add one above.</p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>