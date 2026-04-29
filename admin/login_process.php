<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

include '../config/database.php';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login'])) {
    
    $uname = mysqli_real_escape_string($conn, $_POST['uname']);
    $password = $_POST['password'];
    
    $sql = "SELECT * FROM Auth_Security WHERE Uname = '$uname'";
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows == 1) {
        $row = $result->fetch_assoc();
        
        if ($password === $row['Password']) {
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['auth_id'] = $row['Auth_ID'];
            $_SESSION['admin_uname'] = $row['Uname'];
            $_SESSION['user_id'] = $row['User_ID'];
            
            $conn->query("UPDATE Auth_Security SET Last_Login = NOW() WHERE Auth_ID = " . $row['Auth_ID']);
            
            header("Location: dashboard.php");
            exit();
        } else {
            header("Location: index.php?error=Invalid password!");
            exit();
        }
    } else {
        header("Location: index.php?error=Username not found!");
        exit();
    }
} else {
    header("Location: index.php");
    exit();
}
?>