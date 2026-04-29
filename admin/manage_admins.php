<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: index.php");
    exit();
}
include '../config/database.php';

$message = "";
$error = "";

// Check if current user is MASTER ADMIN (username 'admin')
$current_admin = $_SESSION['admin_uname'];
$is_master_admin = ($current_admin == 'admin'); // MASTER ADMIN = username 'admin'

// Get current user's role
$role_check = $conn->query("
    SELECT a.Role 
    FROM Admin a 
    JOIN Auth_Security au ON a.Admin_ID = au.User_ID 
    WHERE au.Uname = '$current_admin'
");
$current_role = $role_check->fetch_assoc()['Role'] ?? 'Staff';
$is_super_admin = ($current_role == 'Super Admin' || $current_admin == 'admin');

// Add new admin
if(isset($_POST['add_admin'])) {
    $fullname = $_POST['fullname'];
    $username = $_POST['username'];
    $password = $_POST['password'];
    $role = $_POST['role'];
    
    // Security: Only MASTER ADMIN can assign Super Admin role
    if($role == 'Super Admin' && !$is_master_admin) {
        $error = "❌ Only the MASTER ADMIN (username: admin) can assign the 'Super Admin' role!";
    } else {
        // Check if username exists
        $check = $conn->query("SELECT * FROM Auth_Security WHERE Uname = '$username'");
        if($check->num_rows > 0) {
            $error = "Username '$username' already exists! Please choose a different username.";
        } else {
            // Get next ID for Admin table
            $id_result = $conn->query("SELECT MAX(Admin_ID) as max_id FROM Admin");
            $max_id = $id_result->fetch_assoc()['max_id'];
            $next_id = ($max_id ?? 0) + 1;
            
            // Insert into Auth_Security
            $sql1 = "INSERT INTO Auth_Security (Uname, Password, User_ID) VALUES ('$username', '$password', $next_id)";
            
            if($conn->query($sql1)) {
                // Insert into Admin
                $sql2 = "INSERT INTO Admin (Admin_ID, Name, Role) VALUES ($next_id, '$fullname', '$role')";
                if($conn->query($sql2)) {
                    $message = "✅ Admin added! Username: $username | Name: $fullname | Role: $role";
                } else {
                    $error = "Error: " . $conn->error;
                }
            } else {
                $error = "Error: " . $conn->error;
            }
        }
    }
}

// Update role (for Super Admin to change roles)
if(isset($_POST['update_role']) && $is_super_admin) {
    $auth_id = $_POST['auth_id'];
    $new_role = $_POST['new_role'];
    
    // Get the user info
    $get_user = $conn->query("SELECT au.Uname, au.User_ID FROM Auth_Security au WHERE Auth_ID = $auth_id");
    $user_data = $get_user->fetch_assoc();
    
    // Don't allow changing MASTER ADMIN's role
    if($user_data['Uname'] == 'admin') {
        $error = "❌ Cannot change MASTER ADMIN's role!";
    } else if($new_role == 'Super Admin' && !$is_master_admin) {
        $error = "❌ Only MASTER ADMIN can assign Super Admin role!";
    } else if($user_data['User_ID']) {
        $conn->query("UPDATE Admin SET Role = '$new_role' WHERE Admin_ID = " . $user_data['User_ID']);
        $message = "✅ Role updated successfully for " . $user_data['Uname'];
    }
}

// Delete admin
if(isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $get_user = $conn->query("SELECT Uname FROM Auth_Security WHERE Auth_ID = $id");
    $user = $get_user->fetch_assoc();
    
    if($user['Uname'] == 'admin') {
        $error = "❌ Cannot delete MASTER ADMIN account!";
    } elseif($user['Uname'] == $_SESSION['admin_uname']) {
        $error = "❌ Cannot delete your own account!";
    } else {
        $conn->query("DELETE FROM Auth_Security WHERE Auth_ID = $id");
        $message = "✅ Admin deleted successfully!";
    }
}

// Get all admins
$admins = $conn->query("
    SELECT au.Auth_ID, au.Uname, au.Password, au.Last_Login, a.Name, a.Role 
    FROM Auth_Security au 
    LEFT JOIN Admin a ON au.User_ID = a.Admin_ID 
    WHERE au.User_ID IS NOT NULL OR au.Uname IN ('admin', 'superadmin')
    ORDER BY 
        CASE WHEN au.Uname = 'admin' THEN 0 ELSE 1 END,
        au.Auth_ID DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Admins - VibecCare</title>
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
        .sidebar h3 {
            text-align: center;
            color: white;
            padding: 20px;
            font-size: 24px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar a {
            color: #ecf0f1;
            padding: 14px 30px;
            display: block;
            text-decoration: none;
            transition: 0.3s;
        }
        .sidebar a:hover, .sidebar a.active {
            background: #0f3460;
            border-left: 4px solid #00b894;
        }
        
        .header {
            background: white;
            padding: 20px 30px;
            position: fixed;
            top: 0;
            right: 0;
            left: 280px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .header h2 { color: #1a1a2e; }
        
        .content {
            margin-left: 300px;
            padding: 100px 40px 40px;
        }
        
        .card {
            background: white;
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .card h2 {
            color: #1a1a2e;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f2f5;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        .form-group {
            display: flex;
            flex-direction: column;
        }
        .form-group label {
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
        }
        .form-group input, .form-group select {
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 10px;
            font-size: 14px;
        }
        
        .note {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
            padding: 5px;
            background: #f8f9fa;
            border-radius: 5px;
        }
        
        .btn-submit {
            background: linear-gradient(135deg, #00b894 0%, #009432 100%);
            color: white;
            padding: 14px 30px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        th {
            background: #f8f9fa;
            font-weight: 600;
        }
        
        .badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-Super-Admin { background: #e74c3c; color: white; }
        .badge-Job-Monitor { background: #2980b9; color: white; }
        .badge-Support-Ticket-Manager { background: #9b59b6; color: white; }
        .badge-Skill-Bridge-Manager { background: #1abc9c; color: white; }
        .badge-Allowance-Manager { background: #f39c12; color: white; }
        .badge-User-Manager { background: #2ecc71; color: white; }
        .badge-Manager { background: #3498db; color: white; }
        .badge-Staff { background: #27ae60; color: white; }
        .badge-Support { background: #e67e22; color: white; }
        .badge-Viewer { background: #95a5a6; color: white; }
        
        .master-badge {
            background: #c0392b;
            color: white;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: bold;
            margin-left: 8px;
            display: inline-block;
        }
        
        .super-badge {
            background: #e74c3c;
            color: white;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: bold;
            margin-left: 8px;
            display: inline-block;
        }
        
        .you-badge {
            background: #e8f5e9;
            color: #2e7d32;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: bold;
            margin-left: 8px;
            display: inline-block;
        }
        
        .btn-delete {
            background: #e74c3c;
            color: white;
            padding: 6px 15px;
            text-decoration: none;
            border-radius: 8px;
            font-size: 12px;
        }
        .btn-delete:hover {
            background: #c0392b;
        }
        
        .btn-edit {
            background: #3498db;
            color: white;
            padding: 6px 12px;
            border: none;
            border-radius: 8px;
            font-size: 12px;
            cursor: pointer;
        }
        .btn-edit:hover {
            background: #2980b9;
        }
        
        .protected { color: #f39c12; font-weight: 600; }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
            border-left: 4px solid #28a745;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
            border-left: 4px solid #dc3545;
        }
        
        .password-dots {
            font-family: monospace;
            font-size: 16px;
        }
        .show-btn {
            background: #ecf0f1;
            border: none;
            padding: 3px 8px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 11px;
            margin-left: 5px;
        }
        .show-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
        }
        .stat-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 12px;
            text-align: center;
        }
        .stat-number {
            font-size: 28px;
            font-weight: bold;
            color: #1a1a2e;
        }
        .stat-label {
            font-size: 12px;
            color: #666;
        }
        
        .security-note {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 12px 15px;
            border-radius: 8px;
            margin-top: 15px;
            font-size: 13px;
        }
        
        .master-row {
            background: #fef2f2;
        }
        
        select.role-select {
            padding: 4px 8px;
            border-radius: 5px;
            font-size: 12px;
        }
    </style>
</head>
<body>

<div class="sidebar">
    <h3>🏢 VibecCare</h3>
    <a href="dashboard.php">📊 Dashboard</a>
    <a href="manage_users.php">👥 Manage Users</a>
    <a href="manage_admins.php" class="active">👑 Manage Admins</a>
    <a href="support_tickets.php">🎫 Support Tickets</a>
    <a href="job_monitoring.php">💼 Job Monitoring</a>
    <a href="skill_bridge.php">📚 Skill Bridge</a>
    <a href="allowances.php">💰 Allowances</a>
    <a href="logout.php">🚪 Logout</a>
</div>

<div class="header">
    <h2>👑 Admin Management</h2>
    <div>
        Welcome, <strong><?php echo $_SESSION['admin_uname']; ?></strong>
        <?php if($is_master_admin): ?>
            <span style="background:#c0392b; padding:4px 12px; border-radius:20px; font-size:12px; margin-left:10px; color:white;">👑 MASTER ADMIN</span>
        <?php elseif($is_super_admin): ?>
            <span style="background:#e74c3c; padding:4px 12px; border-radius:20px; font-size:12px; margin-left:10px; color:white;">🔒 SUPER ADMIN</span>
        <?php endif; ?>
    </div>
</div>

<div class="content">
    <?php if($message): ?>
        <div class="alert-success">✅ <?php echo $message; ?></div>
    <?php endif; ?>
    
    <?php if($error): ?>
        <div class="alert-error">❌ <?php echo $error; ?></div>
    <?php endif; ?>

    <!-- Add Admin Form -->
    <div class="card">
        <h2>➕ Add New Administrator</h2>
        <form method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label>📛 Full Name</label>
                    <input type="text" name="fullname" placeholder="Enter full name" required>
                </div>
                <div class="form-group">
                    <label>🔑 Username</label>
                    <input type="text" name="username" placeholder="Enter username" required>
                    <div class="note">💡 Must be UNIQUE for each person</div>
                </div>
                <div class="form-group">
                    <label>🔒 Password</label>
                    <input type="text" name="password" placeholder="Enter password" required>
                </div>
                <div class="form-group">
                    <label>⭐ Role</label>
                    <select name="role" required>
                        <option value="">-- Select Role --</option>
                        <option value="Super Admin" <?php echo !$is_master_admin ? 'disabled' : ''; ?>>
                            👑 Super Admin <?php echo !$is_master_admin ? '(Only MASTER ADMIN can assign)' : ''; ?>
                        </option>
                        <option value="Admin">⚙️ Admin</option>
                        <option value="Manager">📋 Manager</option>
                        <option value="Job Monitor">💼 Job Monitor</option>
                        <option value="Support Ticket Manager">🎫 Support Ticket Manager</option>
                        <option value="Skill Bridge Manager">📚 Skill Bridge Manager</option>
                        <option value="Allowance Manager">💰 Allowance Manager</option>
                        <option value="User Manager">👥 User Manager</option>
                        <option value="Staff">👔 Staff</option>
                        <option value="Support">🛟 Support</option>
                        <option value="Viewer">👀 Viewer</option>
                    </select>
                </div>
            </div>
            <button type="submit" name="add_admin" class="btn-submit">➕ Create Admin Account</button>
        </form>
        
        <?php if(!$is_master_admin): ?>
            <div class="security-note" style="background:#fde2e2; border-left-color:#e74c3c;">
                ⚠️ <strong>Only MASTER ADMIN (username: admin)</strong> can assign the "Super Admin" role.
            </div>
        <?php endif; ?>
    </div>

    <!-- Statistics -->
    <div class="card">
        <h2>📊 Admin Statistics</h2>
        <div class="stats-grid">
            <?php
            $total = $conn->query("SELECT COUNT(*) as count FROM Auth_Security WHERE User_ID IS NOT NULL OR Uname IN ('admin', 'superadmin')")->fetch_assoc();
            $super_count = $conn->query("SELECT COUNT(*) as count FROM Admin WHERE Role = 'Super Admin'")->fetch_assoc();
            ?>
            <div class="stat-item">
                <div class="stat-number"><?php echo $total['count']; ?></div>
                <div class="stat-label">Total Admins</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?php echo $super_count['count']; ?></div>
                <div class="stat-label">Super Admins</div>
            </div>
            <div class="stat-item">
                <div class="stat-number">1</div>
                <div class="stat-label">MASTER ADMIN</div>
            </div>
        </div>
    </div>

    <!-- Admins List -->
    <div class="card">
        <h2>👑 All Administrators</h2>
        <div style="overflow-x: auto;">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Full Name</th>
                        <th>Username</th>
                        <th>Password</th>
                        <th>Role</th>
                        <th>Last Login</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $position = 1;
                    while($row = $admins->fetch_assoc()): 
                        $role = $row['Role'] ?? 'Staff';
                        $role_class = str_replace(' ', '-', $role);
                        $is_master = ($row['Uname'] == 'admin');
                        $is_current_user = ($row['Uname'] == $_SESSION['admin_uname']);
                        $can_see_password = ($is_super_admin || $is_current_user);
                        $can_edit_role = ($is_super_admin && !$is_master); // Super Admin can edit others except Master
                        $can_delete = (!$is_master && !$is_current_user);
                    ?>
                    <tr <?php echo $is_master ? 'class="master-row"' : ''; ?>>
                        <td><?php echo $position++; ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars($row['Name'] ?? $row['Uname']); ?></strong>
                            <?php if($is_master): ?>
                                <span class="master-badge">👑 MASTER ADMIN</span>
                            <?php elseif($row['Role'] == 'Super Admin'): ?>
                                <span class="super-badge">🔒 SUPER ADMIN</span>
                            <?php endif; ?>
                            <?php if($is_current_user && !$is_master): ?>
                                <span class="you-badge">YOU</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($row['Uname']); ?></td>
                        <td class="password-dots">
                            <?php if($can_see_password): ?>
                                <span id="pass-<?php echo $row['Auth_ID']; ?>">••••••••</span>
                                <button class="show-btn" onclick="togglePassword(<?php echo $row['Auth_ID']; ?>, '<?php echo htmlspecialchars($row['Password']); ?>')">Show</button>
                            <?php else: ?>
                                <span style="color:#999;">••••••••</span>
                                <button class="show-btn" disabled style="opacity:0.5;" title="Only you or Super Admin can view this password">🔒 Locked</button>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($can_edit_role): ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="auth_id" value="<?php echo $row['Auth_ID']; ?>">
                                    <select name="new_role" class="role-select" onchange="this.form.submit()">
                                        <option value="Super Admin" <?php echo $role == 'Super Admin' ? 'selected' : ''; ?>>👑 Super Admin</option>
                                        <option value="Admin" <?php echo $role == 'Admin' ? 'selected' : ''; ?>>⚙️ Admin</option>
                                        <option value="Manager" <?php echo $role == 'Manager' ? 'selected' : ''; ?>>📋 Manager</option>
                                        <option value="Job Monitor" <?php echo $role == 'Job Monitor' ? 'selected' : ''; ?>>💼 Job Monitor</option>
                                        <option value="Support Ticket Manager" <?php echo $role == 'Support Ticket Manager' ? 'selected' : ''; ?>>🎫 Support Manager</option>
                                        <option value="Skill Bridge Manager" <?php echo $role == 'Skill Bridge Manager' ? 'selected' : ''; ?>>📚 Skill Bridge</option>
                                        <option value="Allowance Manager" <?php echo $role == 'Allowance Manager' ? 'selected' : ''; ?>>💰 Allowance</option>
                                        <option value="User Manager" <?php echo $role == 'User Manager' ? 'selected' : ''; ?>>👥 User Manager</option>
                                        <option value="Staff" <?php echo $role == 'Staff' ? 'selected' : ''; ?>>👔 Staff</option>
                                        <option value="Support" <?php echo $role == 'Support' ? 'selected' : ''; ?>>🛟 Support</option>
                                        <option value="Viewer" <?php echo $role == 'Viewer' ? 'selected' : ''; ?>>👀 Viewer</option>
                                    </select>
                                    <button type="submit" name="update_role" style="display:none;">Update</button>
                                </form>
                            <?php else: ?>
                                <span class="badge badge-<?php echo $role_class; ?>">
                                    <?php echo htmlspecialchars($role); ?>
                                    <?php if($is_master): ?> (Master)<?php endif; ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $row['Last_Login'] ?? 'Never'; ?></td>
                        <td>
                            <?php if($can_delete): ?>
                                <a href="?delete=<?php echo $row['Auth_ID']; ?>" class="btn-delete" onclick="return confirm('Delete this admin?')">🗑️ Delete</a>
                            <?php elseif($is_master): ?>
                                <span class="protected">🔒 Master Admin</span>
                            <?php elseif($is_current_user): ?>
                                <span class="protected">Cannot delete self</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <div class="security-note">
            🔐 <strong>Admin Hierarchy:</strong><br>
            • <strong style="color:#c0392b;">👑 MASTER ADMIN</strong> = Username "admin" - Has ALL powers, can assign Super Admins<br>
            • <strong style="color:#e74c3c;">🔒 SUPER ADMIN</strong> = Can edit roles of other admins (except Master)<br>
            • <strong>Regular Admins</strong> = Limited access, cannot see others' passwords<br>
            • Only the MASTER ADMIN can create new Super Admins
        </div>
    </div>
</div>

<script>
function togglePassword(id, password) {
    let span = document.getElementById('pass-' + id);
    if(span.innerHTML === '••••••••') {
        span.innerHTML = password;
    } else {
        span.innerHTML = '••••••••';
    }
}
</script>

</body>
</html>