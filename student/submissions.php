<?php
session_start();
require 'C:\xampp\htdocs\project\includes\database.php';

// ✅ التحقق من تسجيل الدخول وصلاحيات الطالب
if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'student') {
  header("Location: ../logout.php");
  exit;
}

$student_id = $_SESSION['id'];
$now = date("Y-m-d H:i:s");


// ✅ معالجة رفع الملفات (لو تم الضغط على زر الرفع)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['assignment_file'])) {
  $assignment_id = intval($_POST['assignment_id']);

  // جلب بيانات الواجب وتاريخ التسليم
  $stmt = $conn->prepare("SELECT grade, file_path, due_date FROM submissions s 
                            RIGHT JOIN assignments a ON s.assignment_id = a.id AND s.student_id = ?
                            WHERE a.id = ?");
  $stmt->bind_param("ii", $student_id, $assignment_id);
  $stmt->execute();
  $submission = $stmt->get_result()->fetch_assoc();

  // إذا انتهت فترة التسليم
  if ($now > $submission['due_date']) {
    echo "<div class='alert alert-danger text-center'>⚠️ انتهت فترة التسليم. تم تسجيل درجة 0 تلقائيًا.</div>";
  } elseif ($submission['grade'] !== null) {
    echo "<div class='alert alert-danger text-center'>⚠️ لا يمكنك تعديل الواجب بعد التقييم!</div>";
  }
  // إذا لم تنتهِ فترة التسليم
  else {
    $upload_dir = __DIR__ . "/../uploads/";
    if (!is_dir($upload_dir)) {
      mkdir($upload_dir, 0777, true);
    }

    $file_name = time() . "_" . basename($_FILES['assignment_file']['name']);
    $target_path = $upload_dir . $file_name;
    $file_db_path = "uploads/" . $file_name;

    if (move_uploaded_file($_FILES['assignment_file']['tmp_name'], $target_path)) {
      if ($submission && !empty($submission['file_path'])) {
        $old_file = __DIR__ . "/../" . $submission['file_path'];
        if (file_exists($old_file)) {
          unlink($old_file);
        }
        $stmtUpdate = $conn->prepare("UPDATE submissions 
                              SET file_path = ?, submitted_at = NOW() 
                              WHERE assignment_id = ? AND student_id = ?");
        $stmtUpdate->bind_param("sii", $file_db_path, $assignment_id, $student_id);
        $stmtUpdate->execute();
        $stmtUpdate->close();
      } else {

        $stmtInsert = $conn->prepare("INSERT INTO submissions (assignment_id, student_id, file_path, submitted_at) 
                                          VALUES (?, ?, ?, NOW())");
        $stmtInsert->bind_param("iis", $assignment_id, $student_id, $file_db_path);
        $stmtInsert->execute();
        $stmtInsert->close();
      }
    } else {
      echo "<div class='alert alert-danger text-center'>⚠️ فشل رفع الملف!</div>";
    }
  }

  header("Location: " . $_SERVER['PHP_SELF']);
  exit;
}

// ✅ جلب الواجبات الخاصة بالطالب
$sql = "SELECT a.id, a.title, a.description, a.due_date, c.title AS course_title, s.file_path, s.grade
        FROM assignments a
        JOIN courses c ON a.course_id = c.id
        JOIN enrollments e ON e.course_id = c.id
        LEFT JOIN submissions s ON s.assignment_id = a.id AND s.student_id = e.student_id
        WHERE e.student_id = ?
        ORDER BY a.due_date ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
// 2️⃣ حفظ البيانات في مصفوفة لتتمكن من إعادة استخدامها
$assignments = [];
while ($row = $result->fetch_assoc()) {
  $assignments[] = $row;
}
$stmt->close();

foreach ($assignments as &$row) {

  // شرط: الوقت الآن بعد موعد التسليم، ولم يُرفع ملف سابقًا، ولم يُقيّم بعد
  if ($now > $row['due_date'] && empty($row['file_path']) && $row['grade'] === null) {
    // هنا يمكنك استدعاء كود تصفير الدرجة في قاعدة البيانات (يفضّل يكون في مكان المعالجة الرئيسي)
    $stmtInsert = $conn->prepare("INSERT INTO submissions (assignment_id, student_id, grade, submitted_at)
                                VALUES (?, ?, 0, NOW())
                                ON DUPLICATE KEY UPDATE grade = 0");
    $stmtInsert->bind_param("ii", $row['id'], $student_id);
    $stmtInsert->execute();
    $stmtInsert->close();
    $row['grade'] = 0; // تحديث المصفوفة للعرض لاحقًا
  }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>📘 واجباتي</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="../assets/style.css" rel="stylesheet">
  <style>
    body,
    table,
    .form-control,
    .btn {
      font-size: 0.9rem !important;
    }
  </style>
</head>

<body class="bg-light">

  <nav class="navbar navbar-expand-lg shadow-sm sticky-top header-gradient">
    <div class="container-fluid">
      <span class="navbar-brand fw-bold text-white">
        <i class="bi bi-card-checklist me-2"></i> واجباتي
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
        <h3 class="mb-0"><i class="bi bi-list-check me-2"></i> قائمة الواجبات</h3>
      </div>
      <div class="card-body">

        <div class="mb-3">
          <input type="text" id="searchInput" class="form-control search-box" placeholder="🔍 ابحث عن واجب...">
        </div>

        <div class="table-responsive">
          <table class="table table-hover align-middle text-center mb-0">
            <thead class="table-light">
              <tr>
                <th>#</th>
                <th>العنوان</th>
                <th>المادة</th>
                <th>الوصف</th>
                <th>التسليم</th>
                <th>الرفع</th>
                <th>الدرجة</th>
                <th>الحالة</th>
              </tr>
            </thead>
            <tbody id="assignmentsTable">
              <?php $i = 1;
              foreach ($assignments as &$row): ?>
                <?php $now = date("Y-m-d H:i:s"); ?>
                <tr>
                  <td><?= $i++ ?></td>
                  <td class="fw-semibold"><?= htmlspecialchars($row['title']) ?></td>
                  <td><?= htmlspecialchars($row['course_title']) ?></td>
                  <td class="text-muted"><?= htmlspecialchars($row['description']) ?></td>
                  <td><span class="badge bg-secondary"><?= htmlspecialchars($row['due_date']) ?></span></td>
                  <td>
                    <?php if ($now > $row['due_date'] || $row['grade'] !== null): ?>
                      <span class="text-muted">❌ لا يمكن الرفع</span>
                    <?php else: ?>
                      <form method="post" enctype="multipart/form-data" class="d-flex gap-2">
                        <input type="hidden" name="assignment_id" value="<?= $row['id'] ?>">
                        <input type="file" name="assignment_file" class="form-control form-control-sm" required>
                        <button type="submit" class="btn btn-gradient btn-sm">
                          <i class="bi bi-upload"></i>
                        </button>
                      </form>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?= $row['grade'] !== null ? "<span class='fw-bold text-success'>{$row['grade']}</span>" : "<span class='text-muted'>—</span>" ?>
                  </td>
                  <td>
                    <?php if ($now > $row['due_date'] && empty($row['file_path'])): ?>
                      <span class="badge bg-danger">انتهت فترة التسليم</span>
                    <?php elseif ($row['file_path']): ?>
                      <span class="badge bg-success">تم التسليم</span>
                    <?php else: ?>
                      <span class="badge bg-warning text-dark">لم يتم التسليم</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
  <script>
    document.getElementById("searchInput").addEventListener("keyup", function () {
      let value = this.value.toLowerCase();
      document.querySelectorAll("#assignmentsTable tr").forEach(function (row) {
        row.style.display = row.textContent.toLowerCase().includes(value) ? "" : "none";
      });
    });
  </script>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>