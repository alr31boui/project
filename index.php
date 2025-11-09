<?php
session_start();
require 'includes/database.php';

// التحقق من تسجيل الدخول
if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit;
}
else {
  header("Location: includes/auth.php");
  exit;
}  