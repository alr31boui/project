<?php
session_start();
require '../includes/database.php';

// التحقق من تسجيل الدخول وصلاحيات الأستاذ
if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'teacher') {
  header("Location: ../logout.php");
  exit;
}

// جلب المواد التي يدرسها الأستاذ فقط
$teacherId = $_SESSION['id']; // افتراضي لتجربة
$courses = $conn->query("SELECT id, title FROM courses WHERE teacher_id=$teacherId");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
  $title = $_POST['title'];
  $description = $_POST['description'];
  $course_id = $_POST['course_id'];
  $due_date = $_POST['due_date'];

  $stmt = $conn->prepare("INSERT INTO assignments (title, description, course_id, due_date) VALUES (?, ?, ?, ?)");
  $stmt->bind_param("ssis", $title, $description, $course_id, $due_date);

  if ($stmt->execute()) {
    echo "<script>
                alert('✅ تم إضافة الواجب بنجاح!');
                window.location.href='assignments.php';
              </script>";
    exit;
  } else {
    $alert = "<div class='alert alert-danger text-center mt-2'>❌ خطأ: " . $conn->error . "</div>";
  }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
  <meta charset="UTF-8">
  <title>إضافة واجب</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="../assets/style.css" rel="stylesheet">
</head>

<body class="bg-light">

  <div class="container d-flex justify-content-center align-items-center vh-100">
    <div class="col-md-6">
      <div class="card shadow-lg card-soft">
        <div class="card-header header-gradient text-white text-center">
          <h3 class="mb-0"><i class="bi bi-journal-plus me-2"></i> إضافة واجب جديد</h3>
        </div>
        <div class="card-body p-4">
          <?= $alert ?? '' ?>

          <form method="post">
            <div class="mb-3">
              <label class="form-label fw-bold">عنوان الواجب</label>
              <div class="input-group">
                <span class="input-group-text header-gradient text-white"><i class="bi bi-card-text"></i></span>
                <input type="text" name="title" class="form-control" placeholder="أدخل عنوان الواجب" required>
              </div>
            </div>

            <div class="mb-3">
              <label class="form-label fw-bold">وصف الواجب</label>
              <div class="input-group">
                <span class="input-group-text header-gradient text-white"><i class="bi bi-journal-text"></i></span>
                <input type="text" name="description" class="form-control" placeholder="أدخل وصف الواجب" required>
              </div>
            </div>

            <div class="mb-3">
              <label class="form-label fw-bold">المادة</label>
              <div class="input-group">
                <span class="input-group-text header-gradient text-white"><i class="bi bi-book"></i></span>
                <select name="course_id" class="form-select" required>
                  <option value="">اختر المادة</option>
                  <?php while ($cou = $courses->fetch_assoc()): ?>
                    <option value="<?= $cou['id'] ?>"><?= htmlspecialchars($cou['title']) ?></option>
                  <?php endwhile; ?>
                </select>
              </div>
            </div>

            <div class="mb-3">
              <label class="form-label fw-bold">تاريخ التسليم</label>
              <div class="input-group">
                <span class="input-group-text header-gradient text-white"><i class="bi bi-calendar-date"></i></span>
                <input type="date" name="due_date" class="form-control" required>
              </div>
            </div>

            <div class="d-flex justify-content-between mt-4">
              <button type="submit" class="btn btn-gradient"><i class="bi bi-save me-1"></i> حفظ</button>
              <a href="assignments.php" class="btn btn-secondary"><i class="bi bi-arrow-return-left me-1"></i> رجوع</a>
            </div>
          </form>

        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>