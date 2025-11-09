<?php
session_start();
require '../includes/database.php';

// التحقق من تسجيل الدخول وصلاحيات الطالب
if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'student') {
  header("Location: ../logout.php");
  exit;
}

$studentName = $_SESSION['name'];
$role = "طالب";

// إحصائيات
$totalCourses = $conn->query("SELECT COUNT(*) FROM enrollments WHERE student_id = {$_SESSION['id']}")->fetch_row()[0];
$totalAssignments = $conn->query("
    SELECT COUNT(a.id) 
    FROM assignments a
    JOIN enrollments e ON e.course_id = a.course_id
    WHERE e.student_id = {$_SESSION['id']}
")->fetch_row()[0];

// آخر النشاطات للطالب
$recentActivities = $conn->query("
    SELECT c.title AS course_title, a.title AS assignment_title, a.due_date,
           CASE WHEN s.id IS NOT NULL THEN 'تقديم واجب'
                WHEN a.id IS NOT NULL THEN 'واجب جديد'
                ELSE 'نشاط عام'
           END AS action_type,
           COALESCE(s.submitted_at, a.created_at) AS date
    FROM enrollments e
    JOIN courses c ON e.course_id = c.id
    LEFT JOIN assignments a ON a.course_id = c.id
    LEFT JOIN submissions s ON s.assignment_id = a.id AND s.student_id = e.student_id
    WHERE e.student_id = {$_SESSION['id']}
    ORDER BY date DESC
    LIMIT 5
");

// المهام لهذا الأسبوع
$startOfWeek = date('Y-m-d', strtotime('monday this week'));
$endOfWeek = date('Y-m-d', strtotime('sunday this week'));
$weeklyTasks = $conn->query("
    SELECT a.title, c.title AS course_title, a.due_date
    FROM assignments a
    JOIN enrollments e ON e.course_id = a.course_id
    JOIN courses c ON c.id = a.course_id
    WHERE e.student_id = {$_SESSION['id']}
      AND a.due_date BETWEEN '{$startOfWeek}' AND '{$endOfWeek}'
    ORDER BY a.due_date ASC
");
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>لوحة الطالب</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="../assets/style.css" rel="stylesheet">
</head>

<body>

  <!-- Navbar -->
  <nav class="navbar navbar-expand-lg navbar-dark header-gradient shadow-sm sticky-top">
    <div class="container-fluid">
      <a class="navbar-brand fw-bold text-white" href="#"><i class="bi bi-speedometer2 me-2"></i>لوحة الطالب</a>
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
        <i class="bi bi-mortarboard fs-4 text-dark"></i>
        <div>
          <div class="fw-bold text-dark"><?= htmlspecialchars($studentName); ?></div>
          <div class="text-muted small"><?= htmlspecialchars($role); ?></div>
        </div>
      </div>
      <nav class="nav flex-column gap-2">
        <a class="nav-link active" href="#"><i class="bi bi-speedometer2 me-2"></i>لوحة التحكم</a>
        <a class="nav-link" href="my_course.php"><i class="bi bi-journal-text me-2"></i>مقرراتي</a>
        <a class="nav-link" href="submissions.php"><i class="bi bi-card-checklist me-2"></i>مهامي والواجبات</a>
        <a class="nav-link" href="#"><i class="bi bi-gear me-2"></i>الإعدادات</a>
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
            <div class="card-stat-label">عدد المواد المسجلة</div>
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

      <!-- آخر النشاطات -->
      <div class="card card-soft mb-3">
        <div class="card-header header-gradient">آخر النشاطات</div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle text-center">
              <thead class="table-light">
                <tr>
                  <th>نوع النشاط</th>
                  <th>المادة/الواجب</th>
                  <th>التاريخ</th>
                </tr>
              </thead>
              <tbody>
                <?php while ($activity = $recentActivities->fetch_assoc()): ?>
                  <tr>
                    <td><?= htmlspecialchars($activity['action_type']); ?></td>
                    <td><?= htmlspecialchars($activity['assignment_title'] ?: $activity['course_title']); ?></td>
                    <td><?= htmlspecialchars($activity['date']); ?></td>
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