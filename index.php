<?php
require_once 'includes/auth.php';
requireLogin();

$role = $_SESSION['role'];

switch ($role) {
    case 'admin':
        header("Location: pages/admin/dashboard.php");
        break;
    case 'professor':
        header("Location: pages/professor/dashboard.php");
        break;
    case 'student':
        header("Location: pages/student/dashboard.php");
        break;
    default:
        header("Location: logout.php");
}
exit();
?>