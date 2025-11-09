<?php
session_start();
require '../includes/database.php';

// التحقق من تسجيل الدخول وصلاحيات الأستاذ
if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'teacher') {
  header("Location: ../logout.php");
  exit;
}

$teacherId = $_SESSION['id'];
$teacherName = $_SESSION['name'];
$role = "استاذ";


// عدد المواد التي يدرسها
$totalCourses = $conn->query("SELECT COUNT(*) FROM courses WHERE teacher_id = $teacherId")->fetch_row()[0];

// عدد الواجبات المرتبطة بالمواد التي يدرسها
$totalAssignments = $conn->query("
    SELECT COUNT(a.id)
    FROM assignments a
    JOIN courses c ON a.course_id = c.id
    WHERE c.teacher_id = $teacherId
")->fetch_row()[0];

// المهام لهذا الأسبوع
$startOfWeek = date('Y-m-d', strtotime('monday this week'));
$endOfWeek = date('Y-m-d', strtotime('sunday this week'));
$weeklyTasks = $conn->query("
    SELECT a.title, c.title AS course_title, a.due_date
    FROM assignments a
    JOIN courses c ON a.course_id = c.id
    WHERE c.teacher_id = $teacherId
      AND a.due_date BETWEEN '$startOfWeek' AND '$endOfWeek'
    ORDER BY a.due_date ASC
");

// آخر الواجبات التي تم تقديمها
$recentSubmissions = $conn->query("
    SELECT s.id AS submission_id, a.title AS assignment_title, c.title AS course_title, s.submitted_at AS date
    FROM submissions s
    JOIN assignments a ON s.assignment_id = a.id
    JOIN courses c ON a.course_id = c.id
    WHERE c.teacher_id = $teacherId
    ORDER BY s.submitted_at DESC
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>لوحة الأستاذ</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="../assets/style.css" rel="stylesheet">
</head>

<body>

  <!-- Navbar -->
  <nav class="navbar navbar-expand-lg navbar-dark header-gradient shadow-sm sticky-top">
    <div class="container-fluid">
      <a class="navbar-brand fw-bold text-white" href="#"><i class="bi bi-speedometer2 me-2"></i>لوحة الأستاذ</a>
      <div class="ms-auto">
        <a href="../logout.php" class="btn btn-outline-light d-flex align-items-center gap-2">
          <i class="bi bi-box-arrow-right"></i> تسجيل الخروج
        </a>
      </div>
    </div>
  </nav>

  <div class="container-fluid d-flex p-0">

    <!-- Sidebar -->
    <aside class="sidebar border-end min-vh-100 p-3">
      <div class="d-flex align-items-center gap-2 mb-4">
        <i class="bi bi-person-badge fs-4 text-dark"></i>
        <div>
          <div class="fw-bold text-dark"><?= htmlspecialchars($teacherName); ?></div>
          <div class="text-muted small"><?= htmlspecialchars($role); ?></div>
        </div>
      </div>
      <nav class="nav flex-column gap-2">
        <a class="nav-link active" href="#"><i class="bi bi-speedometer2 me-2"></i>لوحة التحكم</a>
        <a class="nav-link" href="my_course.php"><i class="bi bi-journal-text me-2"></i>المقررات</a>
        <a class="nav-link" href="assignments.php"><i class="bi bi-card-checklist me-2"></i>ادارة الواجبات</a>
        <a class="nav-link" href="submissions.php"><i class="bi bi-clipboard-check me-2"></i>تقييم الواجبات</a>
      </nav>
    </aside>

    <!-- Main -->
    <main class="flex-grow-1 p-3 p-lg-4">

      <!-- إحصائيات -->
      <div class="row g-3 mb-3">
        <div class="col-md-6 col-12 col-lg-3">
          <div class="card card-soft text-center stat-card header-gradient">
            <i class="bi bi-journal-text stat-icon text-white"></i>
            <div class="card-stat"><?= $totalCourses; ?></div>
            <div class="card-stat-label">عدد المواد التي أدرسها</div>
          </div>
        </div>
        <div class="col-md-6 col-12 col-lg-3">
          <div class="card card-soft text-center stat-card header-gradient-alt">
            <i class="bi bi-card-checklist stat-icon text-white"></i>
            <div class="card-stat"><?= $totalAssignments; ?></div>
            <div class="card-stat-label">عدد الواجبات</div>
          </div>
        </div>
      </div>

      <!-- آخر الواجبات المقدمة -->
      <div class="card card-soft mb-3">
        <div class="card-header header-gradient">آخر الواجبات المقدمة</div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle text-center">
              <thead class="table-light">
                <tr>
                  <th>المادة</th>
                  <th>المهمة</th>
                  <th>تاريخ التسليم</th>
                </tr>
              </thead>
              <tbody>
                <?php while ($submission = $recentSubmissions->fetch_assoc()): ?>
                  <tr>
                    <td><?= htmlspecialchars($submission['course_title']); ?></td>
                    <td><?= htmlspecialchars($submission['assignment_title']); ?></td>
                    <td><?= htmlspecialchars($submission['date']); ?></td>
                  </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- مهام هذا الأسبوع -->
      <div class="card card-soft">
        <div class="card-header header-gradient-alt">مهام هذا الأسبوع</div>
        <div class="card-body p-0">
          <?php if ($weeklyTasks->num_rows > 0): ?>
            <div class="table-responsive">
              <table class="table table-hover mb-0 align-middle text-center">
                <thead class="table-light">
                  <tr>
                    <th>المادة</th>
                    <th>المهمة</th>
                    <th>تاريخ الاستحقاق</th>
                  </tr>
                </thead>
                <tbody>
                  <?php while ($task = $weeklyTasks->fetch_assoc()): ?>
                    <tr>
                      <td><?= htmlspecialchars($task['course_title']); ?></td>
                      <td><?= htmlspecialchars($task['title']); ?></td>
                      <td><?= htmlspecialchars($task['due_date']); ?></td>
                    </tr>
                  <?php endwhile; ?>
                </tbody>
              </table>
            </div>
          <?php else: ?>
            <div class="p-3 text-center text-muted">لا توجد مهام لهذا الأسبوع</div>
          <?php endif; ?>
        </div>
      </div>

    </main>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>