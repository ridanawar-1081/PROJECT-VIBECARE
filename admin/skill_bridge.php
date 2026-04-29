<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: index.php");
    exit();
}
include '../config/database.php';

// ADD Course
if(isset($_POST['add_course'])) {
    $course_name = $_POST['course_name'];
    $user_id = $_POST['user_id'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $completion_status = $_POST['completion_status'];
    $skills_taught = $_POST['skills_taught'];
    
    $result = $conn->query("SELECT MAX(Course_ID) as max FROM Skill_Bridge");
    $next_id = ($result->fetch_assoc()['max'] ?? 0) + 1;
    
    $sql = "INSERT INTO Skill_Bridge (Course_ID, Course_Name, User_ID, Start_Date, End_Date, Completion_Status, Skills_Taught) 
            VALUES ($next_id, '$course_name', $user_id, '$start_date', '$end_date', '$completion_status', '$skills_taught')";
    
    if($conn->query($sql)) {
        $success = "✅ Course added successfully!";
    } else {
        $error = "Error: " . $conn->error;
    }
}

// EDIT Course
if(isset($_POST['edit_course'])) {
    $course_id = $_POST['course_id'];
    $course_name = $_POST['course_name'];
    $user_id = $_POST['user_id'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $completion_status = $_POST['completion_status'];
    $skills_taught = $_POST['skills_taught'];
    
    $sql = "UPDATE Skill_Bridge SET 
            Course_Name = '$course_name', 
            User_ID = $user_id, 
            Start_Date = '$start_date', 
            End_Date = '$end_date', 
            Completion_Status = '$completion_status', 
            Skills_Taught = '$skills_taught' 
            WHERE Course_ID = $course_id";
    
    if($conn->query($sql)) {
        $success = "✅ Course updated!";
        header("Location: skill_bridge.php");
        exit();
    } else {
        $error = "Error: " . $conn->error;
    }
}

// DELETE Course
if(isset($_GET['delete'])) {
    $course_id = $_GET['delete'];
    $conn->query("DELETE FROM Skill_Bridge WHERE Course_ID = $course_id");
    header("Location: skill_bridge.php");
    exit();
}

// Get data for editing
$edit_data = null;
if(isset($_GET['edit'])) {
    $edit_id = $_GET['edit'];
    $result = $conn->query("SELECT * FROM Skill_Bridge WHERE Course_ID = $edit_id");
    $edit_data = $result->fetch_assoc();
}

// Get all courses
$courses = $conn->query("
    SELECT sb.*, u.NID 
    FROM Skill_Bridge sb 
    LEFT JOIN User u ON sb.User_ID = u.User_ID 
    ORDER BY sb.Course_ID DESC
");

$users = $conn->query("SELECT User_ID, NID FROM User");

// Calculate completion rate
$total = $conn->query("SELECT COUNT(*) as count FROM Skill_Bridge")->fetch_assoc()['count'];
$completed = $conn->query("SELECT COUNT(*) as count FROM Skill_Bridge WHERE Completion_Status = 'Completed'")->fetch_assoc()['count'];
$completion_rate = $total > 0 ? round(($completed / $total) * 100) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Skill Bridge - VibecCare</title>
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
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }
        .stat-card {
            background: white;
            padding: 15px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        .stat-number {
            font-size: 28px;
            font-weight: bold;
            color: #1a1a2e;
        }
        .progress-bar {
            background: #ecf0f1;
            border-radius: 10px;
            height: 8px;
            margin-top: 10px;
        }
        .progress-fill {
            background: #27ae60;
            border-radius: 10px;
            height: 8px;
            width: 0%;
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
        
        .status-Completed { color: #27ae60; font-weight: bold; }
        .status-In-Progress { color: #f39c12; font-weight: bold; }
        .status-Dropped { color: #e74c3c; font-weight: bold; }
        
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
    <a href="job_monitoring.php">💼 Job Monitoring</a>
    <a href="skill_bridge.php" class="active">📚 Skill Bridge</a>
    <a href="allowances.php">💰 Allowances</a>
    <a href="logout.php">🚪 Logout</a>
</div>

<div class="header">
    <h2>📚 Skill Bridge - Course Management</h2>
    <div>Welcome, <strong><?php echo $_SESSION['admin_uname']; ?></strong></div>
</div>

<div class="content">
    <?php if(isset($success)): ?>
        <div class="alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    <?php if(isset($error)): ?>
        <div class="alert-error"><?php echo $error; ?></div>
    <?php endif; ?>

    <!-- Statistics -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-number"><?php echo $total; ?></div>
            <div>Total Courses</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $completed; ?></div>
            <div>Completed</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $completion_rate; ?>%</div>
            <div>Completion Rate</div>
            <div class="progress-bar"><div class="progress-fill" style="width: <?php echo $completion_rate; ?>%;"></div></div>
        </div>
    </div>

    <!-- ADD / EDIT FORM -->
    <div class="card">
        <h2><?php echo $edit_data ? '✏️ Edit Course' : '➕ Add New Course'; ?></h2>
        <form method="POST">
            <?php if($edit_data): ?>
                <input type="hidden" name="course_id" value="<?php echo $edit_data['Course_ID']; ?>">
            <?php endif; ?>
            <div class="form-row">
                <div class="form-group">
                    <label>Course Name</label>
                    <input type="text" name="course_name" value="<?php echo $edit_data['Course_Name'] ?? ''; ?>" required>
                </div>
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
                    <label>Start Date</label>
                    <input type="date" name="start_date" value="<?php echo $edit_data['Start_Date'] ?? date('Y-m-d'); ?>" required>
                </div>
                <div class="form-group">
                    <label>End Date</label>
                    <input type="date" name="end_date" value="<?php echo $edit_data['End_Date'] ?? date('Y-m-d', strtotime('+3 months')); ?>" required>
                </div>
                <div class="form-group">
                    <label>Completion Status</label>
                    <select name="completion_status" required>
                        <option value="In Progress" <?php echo ($edit_data && $edit_data['Completion_Status'] == 'In Progress') ? 'selected' : ''; ?>>🟡 In Progress</option>
                        <option value="Completed" <?php echo ($edit_data && $edit_data['Completion_Status'] == 'Completed') ? 'selected' : ''; ?>>✅ Completed</option>
                        <option value="Dropped" <?php echo ($edit_data && $edit_data['Completion_Status'] == 'Dropped') ? 'selected' : ''; ?>>❌ Dropped</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Skills Taught</label>
                    <input type="text" name="skills_taught" value="<?php echo $edit_data['Skills_Taught'] ?? ''; ?>" placeholder="e.g., HTML, CSS, PHP">
                </div>
            </div>
            <button type="submit" name="<?php echo $edit_data ? 'edit_course' : 'add_course'; ?>" class="btn-submit">
                <?php echo $edit_data ? '✏️ Update Course' : '➕ Add Course'; ?>
            </button>
            <?php if($edit_data): ?>
                <a href="skill_bridge.php" style="margin-left: 15px; color: #666;">Cancel</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- VIEW ALL COURSES -->
    <div class="card">
        <h2>📋 All Courses</h2>
        <?php if($courses->num_rows > 0): ?>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Course Name</th>
                            <th>Citizen NID</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Status</th>
                            <th>Skills Taught</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($course = $courses->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $course['Course_ID']; ?></td>
                            <td><strong><?php echo $course['Course_Name']; ?></strong></td>
                            <td><?php echo $course['NID'] ?? 'N/A'; ?></td>
                            <td><?php echo $course['Start_Date']; ?></td>
                            <td><?php echo $course['End_Date']; ?></td>
                            <td class="status-<?php echo str_replace(' ', '-', $course['Completion_Status']); ?>">
                                <?php echo $course['Completion_Status']; ?>
                            </td>
                            <td><?php echo $course['Skills_Taught']; ?></td>
                            <td>
                                <a href="?edit=<?php echo $course['Course_ID']; ?>" class="btn-edit">✏️ Edit</a>
                                <a href="?delete=<?php echo $course['Course_ID']; ?>" class="btn-delete" onclick="return confirm('Delete this course?')">🗑️ Delete</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                瞄
            </div>
        <?php else: ?>
            <p style="text-align: center; padding: 40px;">📭 No courses found. Add one above.</p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>