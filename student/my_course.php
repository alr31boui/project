<?php
session_start();
require '../includes/database.php';

// التحقق من تسجيل الدخول وصلاحيات الأدمن
if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'student') {
  header("Location: ../logout.php");
  exit;
}

$studentId = $_SESSION['id'] ?? 0;

// جلب المقررات الخاصة بالطالب
$stmt = $conn->prepare("
    SELECT e.id, c.title, u_t.name ,c.description
    FROM enrollments e
    JOIN courses c ON e.course_id = c.id
    JOIN users u_t ON c.teacher_id = u_t.id
    WHERE e.student_id = ?
");
$stmt->bind_param("i", $studentId);
$stmt->execute();
$result = $stmt->get_result();

$courses = [];
while ($row = $result->fetch_assoc()) {
  $courses[] = $row;
}

$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>المقررات المسجلة</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="../assets/style.css" rel="stylesheet">
</head>

<body class="bg-light">

  <!-- شريط علوي -->
  <nav class="navbar navbar-expand-lg shadow-sm sticky-top header-gradient">
    <div class="container-fluid">
      <span class="navbar-brand fw-bold text-white">
        <i class="bi bi-journal-text me-2"></i> المقررات المسجلة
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
    <!-- بطاقة الجدول -->
    <div class="card card-soft shadow-lg">
      <div class="card-header header-gradient d-flex justify-content-between align-items-center">
        <h5 class="mb-0 fw-semibold"><i class="bi bi-journal-text me-2"></i>قائمة المقررات المسجلة</h5>
      </div>
      <div class="card-body p-3">
        <?php if (count($courses) > 0): ?>
          <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle text-center mb-0">
              <thead class="table-light">
                <tr>
                  <th>#</th>
                  <th>اسم المادة</th>
                  <th>الأستاذ</th>
                  <th>وصف المادة</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($courses as $course): ?>
                  <tr>
                    <td><?= htmlspecialchars($course['id']) ?></td>
                    <td class="fw-semibold"><?= htmlspecialchars($course['title']) ?></td>
                    <td><?= htmlspecialchars($course['name']) ?></td>
                    <td><?= htmlspecialchars($course['description']) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="alert alert-warning text-center mb-0">
            لا توجد مقررات مسجلة.
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>