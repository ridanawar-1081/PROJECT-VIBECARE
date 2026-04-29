<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: index.php");
    exit();
}
include '../config/database.php';

// Handle Ticket Status Update (Approval)
if(isset($_POST['update_ticket'])) {
    $ticket_id = $_POST['ticket_id'];
    $status = $_POST['status'];
    $admin_response = $_POST['admin_response'];
    $admin_id = $_SESSION['admin_id'] ?? 1;
    
    // Update ticket status
    $sql = "UPDATE Support_Ticket SET 
            Status = '$status', 
            Admin_ID = $admin_id,
            Admin_Response = '$admin_response',
            Resolved_Date = " . ($status == 'Resolved' ? "NOW()" : "NULL") . "
            WHERE Ticket_ID = $ticket_id";
    
    if($conn->query($sql)) {
        $message = "✅ Ticket #$ticket_id status updated to '$status'!";
    } else {
        $error = "Error: " . $conn->error;
    }
}

// Handle Bulk Approval
if(isset($_POST['bulk_approve'])) {
    $selected_tickets = $_POST['selected_tickets'] ?? [];
    foreach($selected_tickets as $ticket_id) {
        $conn->query("UPDATE Support_Ticket SET Status = 'In Progress', Admin_ID = " . ($_SESSION['admin_id'] ?? 1) . " WHERE Ticket_ID = $ticket_id");
    }
    $message = "✅ " . count($selected_tickets) . " tickets approved!";
}

// Get tickets with filters
$status_filter = $_GET['status'] ?? 'all';
$where = "WHERE 1=1";
if($status_filter != 'all') {
    $where .= " AND st.Status = '$status_filter'";
}

$tickets = $conn->query("
    SELECT st.*, u.NID, u.Contact, a.Name as Admin_Name 
    FROM Support_Ticket st 
    LEFT JOIN User u ON st.User_ID = u.User_ID 
    LEFT JOIN Admin a ON st.Admin_ID = a.Admin_ID 
    $where
    ORDER BY 
        CASE st.Status 
            WHEN 'Open' THEN 1 
            WHEN 'In Progress' THEN 2 
            ELSE 3 
        END,
        st.Ticket_ID DESC
");

// Get statistics
$pending_count = $conn->query("SELECT COUNT(*) as count FROM Support_Ticket WHERE Status = 'Open'")->fetch_assoc()['count'];
$in_progress_count = $conn->query("SELECT COUNT(*) as count FROM Support_Ticket WHERE Status = 'In Progress'")->fetch_assoc()['count'];
$resolved_count = $conn->query("SELECT COUNT(*) as count FROM Support_Ticket WHERE Status = 'Resolved'")->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Support Tickets - Approval System</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f0f2f5; }
        
        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, #1a1a2e 0%, #16213e 100%);
            position: fixed;
            height: 100%;
            padding: 30px 0;
        }
        .sidebar h3 { text-align: center; color: white; padding: 20px; }
        .sidebar a { color: white; padding: 14px 30px; display: block; text-decoration: none; }
        .sidebar a:hover, .sidebar a.active { background: #0f3460; border-left: 4px solid #00b894; }
        
        .header {
            background: white;
            padding: 20px 30px;
            position: fixed;
            top: 0;
            right: 0;
            left: 280px;
            display: flex;
            justify-content: space-between;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .content {
            margin-left: 300px;
            padding: 100px 40px 40px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .stat-number {
            font-size: 32px;
            font-weight: bold;
        }
        .stat-label {
            color: #666;
            margin-top: 5px;
        }
        .stat-pending .stat-number { color: #e74c3c; }
        .stat-progress .stat-number { color: #f39c12; }
        .stat-resolved .stat-number { color: #27ae60; }
        
        .card {
            background: white;
            border-radius: 16px;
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
        
        .filters {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        .filter-btn {
            padding: 8px 20px;
            border: none;
            border-radius: 20px;
            cursor: pointer;
            background: #ecf0f1;
        }
        .filter-btn.active {
            background: #1a1a2e;
            color: white;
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
        }
        
        .status-Open { background: #fee2e2; color: #e74c3c; padding: 4px 10px; border-radius: 20px; font-size: 12px; display: inline-block; }
        .status-In-Progress { background: #fff3cd; color: #f39c12; padding: 4px 10px; border-radius: 20px; font-size: 12px; display: inline-block; }
        .status-Resolved { background: #d4edda; color: #27ae60; padding: 4px 10px; border-radius: 20px; font-size: 12px; display: inline-block; }
        
        select, textarea {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 8px;
        }
        .btn-approve {
            background: #27ae60;
            color: white;
            padding: 6px 15px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
        }
        .btn-update {
            background: #3498db;
            color: white;
            padding: 6px 15px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
        }
        .checkbox-col {
            width: 30px;
        }
    </style>
</head>
<body>

<div class="sidebar">
    <h3>🏢 VibecCare</h3>
    <a href="dashboard.php">📊 Dashboard</a>
    <a href="manage_users.php">👥 Manage Users</a>
    <a href="manage_admins.php">👑 Manage Admins</a>
    <a href="support_tickets.php" class="active">🎫 Support Tickets</a>
    <a href="job_monitoring.php">💼 Job Monitoring</a>
    <a href="skill_bridge.php">📚 Skill Bridge</a>
    <a href="allowances.php">💰 Allowances</a>
    <a href="logout.php">🚪 Logout</a>
</div>

<div class="header">
    <h2>🎫 Support Ticket Approval System</h2>
    <div>Admin: <strong><?php echo $_SESSION['admin_uname']; ?></strong></div>
</div>

<div class="content">
    <?php if(isset($message)): ?>
        <div class="alert-success">✅ <?php echo $message; ?></div>
    <?php endif; ?>

    <!-- Statistics -->
    <div class="stats-grid">
        <div class="stat-card stat-pending">
            <div class="stat-number"><?php echo $pending_count; ?></div>
            <div class="stat-label">🟡 Pending Approval</div>
        </div>
        <div class="stat-card stat-progress">
            <div class="stat-number"><?php echo $in_progress_count; ?></div>
            <div class="stat-label">🟠 In Progress</div>
        </div>
        <div class="stat-card stat-resolved">
            <div class="stat-number"><?php echo $resolved_count; ?></div>
            <div class="stat-label">✅ Resolved</div>
        </div>
    </div>

    <!-- Tickets List -->
    <div class="card">
        <h2>📋 Support Tickets - Awaiting Admin Action</h2>
        
        <div class="filters">
            <a href="?status=all" class="filter-btn <?php echo $status_filter == 'all' ? 'active' : ''; ?>">All</a>
            <a href="?status=Open" class="filter-btn <?php echo $status_filter == 'Open' ? 'active' : ''; ?>">Pending</a>
            <a href="?status=In Progress" class="filter-btn <?php echo $status_filter == 'In Progress' ? 'active' : ''; ?>">In Progress</a>
            <a href="?status=Resolved" class="filter-btn <?php echo $status_filter == 'Resolved' ? 'active' : ''; ?>">Resolved</a>
        </div>
        
        <form method="POST">
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th class="checkbox-col"><input type="checkbox" id="selectAll" onclick="toggleAll()"></th>
                            <th>ID</th>
                            <th>User NID</th>
                            <th>Issue Type</th>
                            <th>Description</th>
                            <th>Status</th>
                            <th>Admin Response</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($ticket = $tickets->fetch_assoc()): ?>
                        <tr>
                            <td><input type="checkbox" name="selected_tickets[]" value="<?php echo $ticket['Ticket_ID']; ?>" class="ticket-checkbox"></td>
                            <td>#<?php echo $ticket['Ticket_ID']; ?></td>
                            <td><?php echo $ticket['NID']; ?></td>
                            <td><strong><?php echo $ticket['Issue_Type']; ?></strong></td>
                            <td><?php echo substr($ticket['Description'] ?? $ticket['Issue_Type'], 0, 50); ?></td>
                            <td>
                                <span class="status-<?php echo str_replace(' ', '-', $ticket['Status']); ?>">
                                    <?php echo $ticket['Status']; ?>
                                </span>
                            </td>
                            <td>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="ticket_id" value="<?php echo $ticket['Ticket_ID']; ?>">
                                    <input type="text" name="admin_response" placeholder="Add response..." style="width: 150px;">
                                    <select name="status">
                                        <option value="Open" <?php echo $ticket['Status'] == 'Open' ? 'selected' : ''; ?>>Open</option>
                                        <option value="In Progress" <?php echo $ticket['Status'] == 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                                        <option value="Resolved" <?php echo $ticket['Status'] == 'Resolved' ? 'selected' : ''; ?>>Resolved</option>
                                        <option value="Closed" <?php echo $ticket['Status'] == 'Closed' ? 'selected' : ''; ?>>Closed</option>
                                    </select>
                                    <button type="submit" name="update_ticket" class="btn-update">Update</button>
                                </form>
                            </td>
                            <td>
                                <?php if($ticket['Status'] == 'Open'): ?>
                                    <form method="POST">
                                        <input type="hidden" name="ticket_id" value="<?php echo $ticket['Ticket_ID']; ?>">
                                        <input type="hidden" name="status" value="In Progress">
                                        <input type="hidden" name="admin_response" value="Ticket acknowledged. Admin is working on this issue.">
                                        <button type="submit" name="update_ticket" class="btn-approve">✅ Approve & Start</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            
            <div style="margin-top: 20px;">
                <button type="submit" name="bulk_approve" class="btn-approve">✅ Bulk Approve Selected</button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleAll() {
    const selectAll = document.getElementById('selectAll');
    const checkboxes = document.querySelectorAll('.ticket-checkbox');
    checkboxes.forEach(cb => cb.checked = selectAll.checked);
}
</script>
</body>
</html>