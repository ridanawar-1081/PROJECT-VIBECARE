<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: index.php");
    exit();
}
include '../config/database.php';

// Handle delete
if(isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $conn->query("DELETE FROM User WHERE User_ID = $id");
    header("Location: manage_users.php?msg=deleted");
    exit();
}

// Handle add user
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_user'])) {
    $nid = $_POST['nid'];
    $dob = $_POST['dob'];
    $employment = $_POST['employment_status'];
    $contact = $_POST['contact'];
    $district = $_POST['district_id'];
    $admin = $_POST['admin_id'];
    
    $result = $conn->query("SELECT MAX(User_ID) as max FROM User");
    $next_id = ($result->fetch_assoc()['max'] ?? 0) + 1;
    
    $conn->query("INSERT INTO User (User_ID, NID, DOB, Employment_Status, Contact, District_ID, Admin_ID) 
                  VALUES ($next_id, '$nid', '$dob', '$employment', '$contact', $district, $admin)");
    header("Location: manage_users.php?msg=added");
    exit();
}

$users = $conn->query("SELECT u.*, g.District_Name FROM User u LEFT JOIN Geography g ON u.District_ID = g.District_ID ORDER BY u.User_ID DESC");
$districts = $conn->query("SELECT * FROM Geography");
$admins = $conn->query("SELECT * FROM Admin");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Users - VibecCare</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f4f6f9; }
        .sidebar { width: 260px; background: #2c3e50; position: fixed; height: 100%; padding-top: 20px; }
        .sidebar h3 { text-align: center; color: white; padding: 20px; }
        .sidebar a { color: white; padding: 15px 25px; display: block; text-decoration: none; }
        .sidebar a:hover { background: #1e3a8a; }
        .header { background: #1e3a8a; color: white; padding: 15px 30px; position: fixed; top: 0; right: 0; left: 260px; display: flex; justify-content: space-between; }
        .content { margin-left: 280px; padding: 90px 30px 30px; }
        .card { background: white; padding: 25px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .btn-add { background: #27ae60; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f8f9fa; }
        .btn-delete { background: #e74c3c; color: white; padding: 5px 10px; text-decoration: none; border-radius: 3px; font-size: 12px; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; }
        .modal-content { background: white; width: 500px; margin: 50px auto; padding: 30px; border-radius: 10px; }
        .modal-content input, .modal-content select { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ddd; border-radius: 5px; }
        .modal-content button { background: #1e3a8a; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; }
        .success { background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-bottom: 20px; }
    </style>
</head>
<body>

<div class="sidebar">
    <h3>🏢 VibecCare</h3>
    <a href="dashboard.php">📊 Dashboard</a>
    <a href="manage_users.php" style="background:#1e3a8a;">👥 Manage Users</a>
    <a href="support_tickets.php">🎫 Support Tickets</a>
    <a href="job_monitoring.php">💼 Job Monitoring</a>
    <a href="skill_bridge.php">📚 Skill Bridge</a>
    <a href="allowances.php">💰 Allowances</a>
    <a href="logout.php">🚪 Logout</a>
</div>

<div class="header">
    <h2>Manage Citizens</h2>
    <div>Welcome, <?php echo $_SESSION['admin_uname']; ?></div>
</div>

<div class="content">
    <div class="card">
        <h2>User Management</h2>
        <?php if(isset($_GET['msg']) && $_GET['msg'] == 'added'): ?>
            <div class="success">✅ User added successfully!</div>
        <?php endif; ?>
        <?php if(isset($_GET['msg']) && $_GET['msg'] == 'deleted'): ?>
            <div class="success">✅ User deleted successfully!</div>
        <?php endif; ?>
        
        <button class="btn-add" onclick="openModal()">+ Add New User</button>
        
        <table>
            <thead><tr><th>ID</th><th>NID</th><th>DOB</th><th>Employment</th><th>Contact</th><th>District</th><th>Action</th></tr></thead>
            <tbody>
                <?php while($user = $users->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $user['User_ID']; ?></td>
                    <td><?php echo $user['NID']; ?></td>
                    <td><?php echo $user['DOB']; ?></td>
                    <td><?php echo $user['Employment_Status']; ?></td>
                    <td><?php echo $user['Contact']; ?></td>
                    <td><?php echo $user['District_Name']; ?></td>
                    <td><a href="?delete=<?php echo $user['User_ID']; ?>" class="btn-delete" onclick="return confirm('Delete this user?')">Delete</a></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="userModal" class="modal">
    <div class="modal-content">
        <h3>Add New User</h3>
        <form method="POST">
            <input type="text" name="nid" placeholder="NID Number" required>
            <input type="date" name="dob" required>
            <select name="employment_status" required>
                <option value="">Employment Status</option>
                <option value="Employed">Employed</option>
                <option value="Unemployed">Unemployed</option>
                <option value="Student">Student</option>
            </select>
            <input type="text" name="contact" placeholder="Contact Number" required>
            <select name="district_id" required>
                <option value="">Select District</option>
                <?php $districts = $conn->query("SELECT * FROM Geography"); while($d = $districts->fetch_assoc()): ?>
                <option value="<?php echo $d['District_ID']; ?>"><?php echo $d['District_Name']; ?></option>
                <?php endwhile; ?>
            </select>
            <select name="admin_id" required>
                <option value="">Assign Admin</option>
                <?php $admins = $conn->query("SELECT * FROM Admin"); while($a = $admins->fetch_assoc()): ?>
                <option value="<?php echo $a['Admin_ID']; ?>"><?php echo $a['Name']; ?></option>
                <?php endwhile; ?>
            </select>
            <button type="submit" name="add_user">Save User</button>
            <button type="button" onclick="closeModal()" style="background:#95a5a6;">Cancel</button>
        </form>
    </div>
</div>

<script>
function openModal() { document.getElementById('userModal').style.display = 'block'; }
function closeModal() { document.getElementById('userModal').style.display = 'none'; }
window.onclick = function(e) { if(e.target == document.getElementById('userModal')) closeModal(); }
</script>
</body>
</html>