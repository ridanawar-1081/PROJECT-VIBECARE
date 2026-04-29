<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: index.php");
    exit();
}
include '../config/database.php';

$sql = "SELECT 
            u.User_ID,
            u.NID,
            u.training_status,
            u.training_start_date,
            u.account_transaction_count,
            COUNT(jm.Job_ID) as total_jobs,
            SUM(CASE WHEN jm.Job_Status = 'Interview' THEN 1 ELSE 0 END) as interviews
        FROM User u
        LEFT JOIN Job_Monitoring jm ON u.User_ID = jm.User_ID
        WHERE u.training_status = 'In Training'
        AND u.training_start_date <= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
        AND u.account_transaction_count > 10
        GROUP BY u.User_ID
        HAVING interviews = 0";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Suspicious Users</title>
    <style>
        body { font-family: Arial; margin: 0; background: #f0f2f5; }
        .sidebar { width: 260px; background: #1a1a2e; position: fixed; height: 100%; padding: 20px; }
        .sidebar a { color: white; display: block; padding: 10px; text-decoration: none; }
        .content { margin-left: 280px; padding: 20px; }
        .card { background: white; padding: 20px; border-radius: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f0f0f0; }
        .warning { background: #fff3cd; padding: 10px; border-radius: 5px; margin-bottom: 20px; }
    </style>
</head>
<body>

<div class="sidebar">
    <h3 style="color:white;">VibecCare</h3>
    <a href="dashboard.php">Dashboard</a>
    <a href="manage_users.php">Users</a>
    <a href="suspicious_users.php">Suspicious</a>
    <a href="logout.php">Logout</a>
</div>

<div class="content">
    <div class="card">
        <h2>⚠️ Suspicious Users</h2>
        <div class="warning">
            Users with 0 interviews for 6+ months, in training, but have high bank transactions
        </div>
        
        <table>
            <tr>
                <th>NID</th>
                <th>Training Status</th>
                <th>Training Start</th>
                <th>Months</th>
                <th>Applications</th>
                <th>Interviews</th>
                <th>Transactions</th>
            </tr>
            <?php while($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?php echo $row['NID']; ?></td>
                <td><?php echo $row['training_status']; ?></td>
                <td><?php echo $row['training_start_date']; ?></td>
                <td><?php echo round((time() - strtotime($row['training_start_date'])) / (86400 * 30)); ?></td>
                <td><?php echo $row['total_jobs']; ?></td>
                <td style="color:red"><?php echo $row['interviews']; ?></td>
                <td style="color:red; font-weight:bold"><?php echo $row['account_transaction_count']; ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
</div>
</body>
</html>