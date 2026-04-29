<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: index.php");
    exit();
}
include '../config/database.php';

// Handle Allowance Approval
if(isset($_POST['approve_allowance'])) {
    $elig_id = $_POST['elig_id'];
    $admin_id = $_SESSION['admin_id'] ?? 1;
    $amount = $_POST['amount'];
    $payment_date = $_POST['payment_date'];
    $method_type = $_POST['method_type'];
    $provider_name = $_POST['provider_name'];
    $account_number = $_POST['account_number'];
    
    // Update eligibility status to Approved
    $conn->query("UPDATE Eligibility SET Pref_Status = 'Approved', Const_Check = 'Verified by Admin' WHERE Elig_ID = $elig_id");
    
    // Create transaction
    $result = $conn->query("SELECT MAX(Transaction_ID) as max FROM Unemployment_Allowance");
    $next_id = ($result->fetch_assoc()['max'] ?? 0) + 1;
    
    $sql = "INSERT INTO Unemployment_Allowance (Transaction_ID, Elig_ID, Admin_ID, Amount, Payment_Date, Method_Type, Provider_Name, Account_Number) 
            VALUES ($next_id, $elig_id, $admin_id, $amount, '$payment_date', '$method_type', '$provider_name', '$account_number')";
    
    if($conn->query($sql)) {
        $message = "✅ Allowance approved and payment processed!";
    } else {
        $error = "Error: " . $conn->error;
    }
}

// Handle Rejection
if(isset($_POST['reject_allowance'])) {
    $elig_id = $_POST['elig_id'];
    $rejection_reason = $_POST['rejection_reason'];
    $conn->query("UPDATE Eligibility SET Pref_Status = 'Rejected', Const_Check = '$rejection_reason' WHERE Elig_ID = $elig_id");
    $message = "❌ Allowance rejected!";
}

// Get pending allowances (awaiting admin approval)
$pending_allowances = $conn->query("
    SELECT e.Elig_ID, e.User_ID, e.Pref_Status, u.NID, u.Contact, u.Employment_Status
    FROM Eligibility e
    JOIN User u ON e.User_ID = u.User_ID
    WHERE e.Pref_Status = 'Pending'
    ORDER BY e.Elig_ID DESC
");

// Get approved allowances
$approved_allowances = $conn->query("
    SELECT ua.*, u.NID, e.Pref_Status, a.Name as Admin_Name
    FROM Unemployment_Allowance ua
    JOIN Eligibility e ON ua.Elig_ID = e.Elig_ID
    JOIN User u ON e.User_ID = u.User_ID
    LEFT JOIN Admin a ON ua.Admin_ID = a.Admin_ID
    ORDER BY ua.Payment_Date DESC
");

$pending_count = $conn->query("SELECT COUNT(*) as count FROM Eligibility WHERE Pref_Status = 'Pending'")->fetch_assoc()['count'];
$approved_count = $conn->query("SELECT COUNT(*) as count FROM Eligibility WHERE Pref_Status = 'Approved'")->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Allowance Approval - VibecCare</title>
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
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 16px;
            text-align: center;
        }
        .stat-number {
            font-size: 36px;
            font-weight: bold;
        }
        .stat-pending .stat-number { color: #e74c3c; }
        .stat-approved .stat-number { color: #27ae60; }
        
        .card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 25px;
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
            gap: 20px;
            margin-top: 20px;
        }
        .form-group {
            display: flex;
            flex-direction: column;
        }
        .form-group label {
            font-weight: 600;
            margin-bottom: 5px;
        }
        .form-group input, .form-group select, .form-group textarea {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
        }
        
        .btn-approve {
            background: #27ae60;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
        }
        .btn-reject {
            background: #e74c3c;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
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
        
        .status-Pending { color: #e74c3c; font-weight: bold; }
        .status-Approved { color: #27ae60; font-weight: bold; }
        .status-Rejected { color: #95a5a6; }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
        }
        
        .application-box {
            border: 1px solid #e0e0e0;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            background: #fafafa;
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
    <a href="skill_bridge.php">📚 Skill Bridge</a>
    <a href="allowances.php" class="active">💰 Allowances</a>
    <a href="logout.php">🚪 Logout</a>
</div>

<div class="header">
    <h2>💰 Allowance Approval System</h2>
    <div>Admin: <strong><?php echo $_SESSION['admin_uname']; ?></strong></div>
</div>

<div class="content">
    <?php if(isset($message)): ?>
        <div class="alert-success">✅ <?php echo $message; ?></div>
    <?php endif; ?>
    <?php if(isset($error)): ?>
        <div class="alert-error">❌ <?php echo $error; ?></div>
    <?php endif; ?>

    <!-- Statistics -->
    <div class="stats-grid">
        <div class="stat-card stat-pending">
            <div class="stat-number"><?php echo $pending_count; ?></div>
            <div class="stat-label">⏳ Pending Approval</div>
        </div>
        <div class="stat-card stat-approved">
            <div class="stat-number"><?php echo $approved_count; ?></div>
            <div class="stat-label">✅ Approved & Paid</div>
        </div>
    </div>

    <!-- Pending Applications - Awaiting Admin Approval -->
    <div class="card">
        <h2>⏳ Pending Allowance Applications</h2>
        <?php if($pending_allowances->num_rows > 0): ?>
            <?php while($app = $pending_allowances->fetch_assoc()): ?>
            <div class="application-box">
                <div style="display: flex; justify-content: space-between; align-items: start;">
                    <div>
                        <h3>Applicant: <?php echo $app['NID']; ?></h3>
                        <p>📞 Contact: <?php echo $app['Contact']; ?></p>
                        <p>💼 Employment Status: <?php echo $app['Employment_Status']; ?></p>
                        <p>📅 Applied on: <?php echo $app['Elig_ID'] ? 'Pending Review' : ''; ?></p>
                    </div>
                    <div>
                        <form method="POST" style="display: inline-block; margin-right: 10px;">
                            <input type="hidden" name="elig_id" value="<?php echo $app['Elig_ID']; ?>">
                            <div class="form-row" style="margin-top: 0;">
                                <div class="form-group">
                                    <label>Amount (BDT)</label>
                                    <input type="number" name="amount" value="5000" required>
                                </div>
                                <div class="form-group">
                                    <label>Payment Date</label>
                                    <input type="date" name="payment_date" value="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Payment Method</label>
                                    <select name="method_type" required>
                                        <option value="Bank Transfer">Bank Transfer</option>
                                        <option value="bKash">bKash</option>
                                        <option value="Nagad">Nagad</option>
                                        <option value="Rocket">Rocket</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Provider Name</label>
                                    <input type="text" name="provider_name" placeholder="Bank/Mobile Wallet" required>
                                </div>
                                <div class="form-group">
                                    <label>Account Number</label>
                                    <input type="text" name="account_number" placeholder="Account / Mobile number" required>
                                </div>
                            </div>
                            <button type="submit" name="approve_allowance" class="btn-approve">✅ Approve & Process Payment</button>
                        </form>
                        <form method="POST" style="display: inline-block;">
                            <input type="hidden" name="elig_id" value="<?php echo $app['Elig_ID']; ?>">
                            <input type="hidden" name="rejection_reason" value="Does not meet eligibility criteria">
                            <button type="submit" name="reject_allowance" class="btn-reject" onclick="return confirm('Reject this application?')">❌ Reject</button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p>✅ No pending applications. All allowances have been processed.</p>
        <?php endif; ?>
    </div>

    <!-- Approved Payments -->
    <div class="card">
        <h2>✅ Approved & Processed Payments</h2>
        <?php if($approved_allowances->num_rows > 0): ?>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Transaction ID</th>
                            <th>User NID</th>
                            <th>Amount</th>
                            <th>Payment Date</th>
                            <th>Method</th>
                            <th>Provider</th>
                            <th>Approved By</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($allowance = $approved_allowances->fetch_assoc()): ?>
                        <tr>
                            <td>#<?php echo $allowance['Transaction_ID']; ?></td>
                            <td><?php echo $allowance['NID']; ?></td>
                            <td style="color: #27ae60; font-weight: bold;"><?php echo number_format($allowance['Amount'], 2); ?> BDT</td>
                            <td><?php echo $allowance['Payment_Date']; ?></td>
                            <td><?php echo $allowance['Method_Type']; ?></td>
                            <td><?php echo $allowance['Provider_Name']; ?></td>
                            <td><?php echo $allowance['Admin_Name'] ?? 'Admin'; ?></td>
                            <td class="status-Approved">✅ Approved</td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p>No approved payments yet.</p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>