<?php
session_start();
echo "<h2>Session Debug</h2>";
echo "Session data: <pre>";
print_r($_SESSION);
echo "</pre>";

echo "<br>Is admin_logged_in set? " . (isset($_SESSION['admin_logged_in']) ? "YES" : "NO");
echo "<br>Value: " . ($_SESSION['admin_logged_in'] ?? 'not set');

echo "<br><br><a href='dashboard.php'>Go to Dashboard</a>";
echo "<br><a href='logout.php'>Logout first</a>";
?>