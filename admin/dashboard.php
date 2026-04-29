<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: index.php");
    exit();
}
include '../config/database.php';

// Get statistics
$total_users = $conn->query("SELECT COUNT(*) as count FROM User")->fetch_assoc()['count'];
$total_tickets = $conn->query("SELECT COUNT(*) as count FROM Support_Ticket WHERE Status = 'Open'")->fetch_assoc()['count'];
$total_courses = $conn->query("SELECT COUNT(*) as count FROM Skill_Bridge")->fetch_assoc()['count'];
$total_allowances = $conn->query("SELECT COUNT(*) as count FROM Unemployment_Allowance")->fetch_assoc()['count'];
$total_unemployed = $conn->query("SELECT SUM(Unemployment_Count) as total FROM Geography")->fetch_assoc()['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - VibecCare Admin</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f4f6f9; }
        
        .sidebar {
            width: 260px;
            background: #2c3e50;
            position: fixed;
            height: 100%;
            padding-top: 20px;
        }
        .sidebar h3 {
            text-align: center;
            color: white;
            padding: 20px;
            border-bottom: 1px solid #34495e;
            margin-bottom: 20px;
        }
        .sidebar a {
            color: white;
            padding: 15px 25px;
            display: block;
            text-decoration: none;
            transition: 0.3s;
        }
        .sidebar a:hover, .sidebar a.active {
            background: #1e3a8a;
        }
        
        .header {
            background: #1e3a8a;
            color: white;
            padding: 15px 30px;
            position: fixed;
            top: 0;
            right: 0;
            left: 260px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .content {
            margin-left: 280px;
            padding: 90px 30px 30px;
        }
        
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .stat-card h3 {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
        }
        .stat-number {
            font-size: 36px;
            font-weight: bold;
            color: #1e3a8a;
        }
        
        .section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .section h2 {
            color: #1e3a8a;
            margin-bottom: 15px;
            border-bottom: 2px solid #eee;
            padding-bottom: 10px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #f8f9fa;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #1e3a8a;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 15px;
        }
    </style>
</head>
<body>

<div class="sidebar">
    <h3>🏢 VibecCare</h3>
    <a href="dashboard.php" class="active">📊 Dashboard</a>
    <a href="manage_users.php">👥 Manage Users</a>
    <a href="manage_admins.php">👑 Manage Admins</a>
    <a href="support_tickets.php">🎫 Support Tickets</a>
    <a href="job_monitoring.php">💼 Job Monitoring</a>
    <a href="skill_bridge.php">📚 Skill Bridge</a>
    <a href="allowances.php">💰 Allowances</a>
    <a href="suspicious_users.php">⚠️ Suspicious Users</a> 
    <a href="logout.php" style="margin-top: 50px;">🚪 Logout</a>
</div>

<div class="header">
    <h2>Admin Dashboard</h2>
    <div>Welcome, <strong><?php echo $_SESSION['admin_uname']; ?></strong></div>
</div>

<div class="content">
    <h1>Welcome to VibecCare</h1>
    <p style="margin-bottom: 20px; color: #666;">Unemployment Management & Support System</p>
    
    <div class="stats">
        <div class="stat-card">
            <h3>Total Citizens</h3>
            <div class="stat-number"><?php echo $total_users; ?></div>
        </div>
        <div class="stat-card">
            <h3>Open Tickets</h3>
            <div class="stat-number"><?php echo $total_tickets; ?></div>
        </div>
        <div class="stat-card">
            <h3>Active Courses</h3>
            <div class="stat-number"><?php echo $total_courses; ?></div>
        </div>
        <div class="stat-card">
            <h3>Allowances</h3>
            <div class="stat-number"><?php echo $total_allowances; ?></div>
        </div>
        <div class="stat-card">
            <h3>Unemployed</h3>
            <div class="stat-number"><?php echo number_format($total_unemployed); ?></div>
        </div>
    </div>
    
    <div class="section">
        <h2>Quick Actions</h2>
        <ul style="margin-left: 20px;">
            <li>👥 <strong>Manage Users</strong> - Add, edit, or remove citizens</li>
            <li>👑 <strong>Manage Admins</strong> - Add or remove admin users</li>
            <li>🎫 <strong>Support Tickets</strong> - Respond to user issues</li>
            <li>💼 <strong>Job Monitoring</strong> - Track job applications</li>
            <li>📚 <strong>Skill Bridge</strong> - Manage training courses</li>
            <li>💰 <strong>Allowances</strong> - Process unemployment payments</li>
        </ul>
    </div>
</div>

</body>
</html>