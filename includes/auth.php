<?php
session_start();
require '../includes/database.php';

// التحقق من تسجيل الدخول وصلاحيات الأدمن
if (!isset($_SESSION['id'])) {
    header("Location: ../logout.php");
    exit;
}

// التحقق من أن صلاحية المستخدم المستخدم 
if ($_SESSION['role'] == 'admin') {
    header("Location: ../admin/dashboard.php");
    exit;
} else if ($_SESSION['role'] == 'student') {
    header("Location: ../student/dashboard.php");
    exit;
} else if ($_SESSION['role'] == 'teacher') {
    header("Location: ../teacher/dashboard.php");
    exit;
}