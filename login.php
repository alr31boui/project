<?php
session_start();
require 'includes/database.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    $stmt = $conn->prepare("SELECT id, name, role, phone, password FROM users WHERE name = ? LIMIT 1");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($user = $res->fetch_assoc()) {
        if ($password === $user['password']) { 
            $_SESSION['id']   = (int)$user['id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $user['role'];         
            header("Location: index.php");
            exit;          
        } 
        else {
            $error = "❌ كلمة المرور غير صحيحة";
        }
    } else {
        $error = "❌ اسم المستخدم غير موجود";
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>تسجيل الدخول</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="assets/style.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center vh-100">

<div class="card card-soft shadow-lg p-4" style="max-width: 400px; width: 100%;">
    <div class="card-header header-gradient text-center fs-4 mb-3">تسجيل الدخول</div>
    <?php if (isset($error)): ?>
        <div class="alert alert-danger text-center"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST">
    <div class="mb-3 position-relative">
        <i class="bi bi-person-fill position-absolute" style="top:50%; left:0.75rem; transform: translateY(-50%); color:#6c757d;"></i>
        <input type="text" name="username" class="form-control form-control-lg ps-5" placeholder="اسم المستخدم" required>
    </div>
    <div class="mb-3 position-relative">
        <i class="bi bi-lock-fill position-absolute" style="top:50%; left:0.75rem; transform: translateY(-50%); color:#6c757d;"></i>
        <input type="password" name="password" class="form-control form-control-lg ps-5" placeholder="كلمة المرور" required>
    </div>
    <button type="submit" class="btn btn-gradient w-100 mt-2 d-flex justify-content-center">دخول</button>
</form>
    <div class="text-center mt-3 text-muted">
        جميع الحقوق محفوظة &copy; <?= date('Y') ?>
    </div>
</div>

</body>
</html>
