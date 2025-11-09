<?php
session_start();
require '../includes/database.php';

// التحقق من تسجيل الدخول وصلاحيات الأستاذ
if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../logout.php");
    exit;
}
$teacherId = $_SESSION['id'];

// جلب جميع الواجبات التي أنشأها هذا المعلم
$stmt = $conn->prepare("
    SELECT a.id, a.title, a.description, a.due_date, c.title AS course_title
    FROM assignments a
    JOIN courses c ON a.course_id = c.id
    WHERE c.teacher_id = ?
    ORDER BY a.created_at DESC
");
$stmt->bind_param("i", $teacherId);
$stmt->execute();
$result = $stmt->get_result();

$assignments = [];
while ($row = $result->fetch_assoc()) {
    $assignments[] = $row;
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الواجبات</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/style.css" rel="stylesheet">
</head>

<body class="bg-light">

    <nav class="navbar navbar-expand-lg shadow-sm sticky-top header-gradient">
        <div class="container-fluid">
            <span class="navbar-brand fw-bold text-white">
                <i class="bi bi-clipboard-data me-2"></i> لوحة تحكم المعلم
            </span>
            <div class="ms-auto d-flex gap-2">
                <a href="dashboard.php" class="btn btn-outline-light btn-sm">
                    <i class="bi bi-house-door"></i> الرئيسية
                </a>
                <a href="../logout.php" class="btn btn-outline-light btn-sm">
                    <i class="bi bi-box-arrow-right"></i> تسجيل الخروج
                </a>
            </div>
        </div>
    </nav>

    <div class="container my-4">

        <div class="card card-soft shadow-lg">
            <div class="card-header header-gradient d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-clipboard-data me-2"></i> الواجبات الخاصة بي</span>
                <a href="create_assignments.php" class="btn btn-gradient btn-sm">
                    <i class="bi bi-plus-circle me-1"></i> إضافة واجب جديد
                </a>
            </div>
            <div class="card-body">
                <!-- مربع البحث -->
                <div class="mb-3">
                    <input type="text" id="searchInput" class="form-control" placeholder="🔍 ابحث في الواجبات...">
                </div>

                <?php if (count($assignments) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle text-center mb-0" id="assignmentsTable">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>عنوان الواجب</th>
                                    <th>الوصف</th>
                                    <th>المادة</th>
                                    <th>تاريخ التسليم</th>
                                    <th>العمليات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($assignments as $index => $a): ?>
                                    <tr>
                                        <td><?= $index + 1 ?></td>
                                        <td><?= htmlspecialchars($a['title']) ?></td>
                                        <td><?= htmlspecialchars($a['description']) ?></td>
                                        <td><?= htmlspecialchars($a['course_title']) ?></td>
                                        <td><?= date('Y-m-d H:i', strtotime($a['due_date'])) ?></td>
                                        <td class="d-flex justify-content-center gap-2">
                                            <a href="edit_assignment.php?id=<?= $a['id'] ?>" class="btn btn-warning btn-sm">
                                                <i class="bi bi-pencil-square me-1"></i> تعديل
                                            </a>
                                            <a href="delete_assignment.php?id=<?= $a['id'] ?>" class="btn btn-danger btn-sm"
                                                onclick="return confirm('هل أنت متأكد من حذف هذا الواجب؟')">
                                                <i class="bi bi-trash me-1"></i> حذف
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning text-center mb-0">
                        لا توجد واجبات مسجلة بعد.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // بحث حي في الجدول
        document.getElementById('searchInput').addEventListener('keyup', function () {
            let filter = this.value.toLowerCase();
            let rows = document.querySelectorAll('#assignmentsTable tbody tr');
            rows.forEach(row => {
                let text = row.textContent.toLowerCase();
                row.style.display = text.includes(filter) ? '' : 'none';
            });
        });
    </script>

</body>

</html>