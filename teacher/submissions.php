<?php
session_start();
require '../includes/database.php';

// التحقق من تسجيل الدخول وصلاحيات الأستاذ
if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../logout.php");
    exit;
}
$teacherId = $_SESSION['id'];

// ✅ فلترة (حسب المادة وحالة التقييم)
$where = "WHERE c.teacher_id = ?";
$params = [$teacherId];
$types = "i";

if (!empty($_GET['course'])) {
    $where .= " AND c.id = ?";
    $params[] = $_GET['course'];
    $types .= "i";
}
if (isset($_GET['graded']) && $_GET['graded'] !== '') {
    if ($_GET['graded'] == "1") {
        $where .= " AND s.grade IS NOT NULL";
    } elseif ($_GET['graded'] == "0") {
        $where .= " AND s.grade IS NULL";
    }
}

// ✅ جلب الواجبات
$query = "
    SELECT s.id as sub_id, u.name as student_name, a.title as assignment_title, c.title as course_title,
           s.file_path, s.submitted_at, s.grade, c.id as course_id
    FROM submissions s
    JOIN users u ON s.student_id = u.id
    JOIN assignments a ON s.assignment_id = a.id
    JOIN courses c ON a.course_id = c.id
    $where
    ORDER BY s.submitted_at DESC
";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
$submissions = $result->fetch_all(MYSQLI_ASSOC);

// ✅ جلب المواد الخاصة بالمعلم للفلاتر
$coursesResult = $conn->prepare("SELECT id, title FROM courses WHERE teacher_id = ?");
$coursesResult->bind_param("i", $teacherId);
$coursesResult->execute();
$courses = $coursesResult->get_result()->fetch_all(MYSQLI_ASSOC);

// ✅ حفظ التقييم (فردي)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submission_id'])) {
    $grade = $_POST['grade'] !== "" ? floatval($_POST['grade']) : null;
    $submission_id = intval($_POST['submission_id']);

    $stmtUpdate = $conn->prepare("UPDATE submissions SET grade = ? WHERE id = ?");
    $stmtUpdate->bind_param("di", $grade, $submission_id);
    $stmtUpdate->execute();
    $stmtUpdate->close();

    header("Location: " . $_SERVER['REQUEST_URI']); // تحديث الصفحة
    exit;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تقييم الواجبات</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/style.css" rel="stylesheet">
</head>

<body class="bg-light">

    <!-- ✅ شريط علوي -->
    <nav class="navbar navbar-expand-lg shadow-sm sticky-top header-gradient">
        <div class="container-fluid">
            <span class="navbar-brand fw-bold text-white">
                <i class="bi bi-journal-check me-2"></i> لوحة تحكم المعلم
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
        <!-- ✅ فلاتر -->
        <form method="get" class="row g-2 mb-3">
            <div class="col-md-4">
                <select name="course" class="form-select">
                    <option value="">📘 كل المواد</option>
                    <?php foreach ($courses as $course): ?>
                        <option value="<?= $course['id'] ?>" <?= (($_GET['course'] ?? '') == $course['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($course['title']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <select name="graded" class="form-select">
                    <option value="">⚖️ الكل</option>
                    <option value="1" <?= (($_GET['graded'] ?? '') === "1") ? 'selected' : '' ?>>✅ مقيم</option>
                    <option value="0" <?= (($_GET['graded'] ?? '') === "0") ? 'selected' : '' ?>>❌ غير مقيم</option>
                </select>
            </div>
            <div class="col-md-4">
                <button class="btn btn-primary w-100"><i class="bi bi-filter"></i> تطبيق الفلاتر</button>
            </div>
        </form>

        <div class="card card-soft shadow-lg">
            <div class="card-header header-gradient fw-semibold d-flex justify-content-between align-items-center">
                <span><i class="bi bi-clipboard-data me-2"></i> جميع الواجبات المقدمة</span>
                <input type="text" id="searchInput" class="form-control form-control-sm w-25" placeholder="🔍 بحث...">
            </div>
            <div class="card-body">
                <?php if (count($submissions) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle text-center mb-0" id="submissionsTable">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>اسم الطالب</th>
                                    <th>عنوان الواجب</th>
                                    <th>المادة</th>
                                    <th>ملف الواجب</th>
                                    <th>تاريخ التسليم</th>
                                    <th>الدرجة</th>
                                    <th>حفظ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($submissions as $index => $sub): ?>
                                    <tr>
                                        <td><?= $index + 1 ?></td>
                                        <td><?= htmlspecialchars($sub['student_name']) ?></td>
                                        <td><?= htmlspecialchars($sub['assignment_title']) ?></td>
                                        <td><?= htmlspecialchars($sub['course_title']) ?></td>
                                        <td>
                                            <?php if ($sub['file_path']): ?>
                                                <?php
                                                $ext = strtolower(pathinfo($sub['file_path'], PATHINFO_EXTENSION));
                                                $inlineExts = ['pdf', 'jpg', 'jpeg', 'png', 'gif'];
                                                $target = in_array($ext, $inlineExts) ? '_blank' : '_self';
                                                ?>
                                                <a href="../<?= htmlspecialchars($sub['file_path']) ?>" target="<?= $target ?>"
                                                    class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-file-earmark-text me-1"></i>
                                                    <?= in_array($ext, $inlineExts) ? "عرض" : "تنزيل" ?>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">لا يوجد ملف</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= date('Y-m-d H:i', strtotime($sub['submitted_at'])) ?></td>
                                        <td>
                                            <form method="post" class="d-flex gap-2">
                                                <input type="hidden" name="submission_id" value="<?= $sub['sub_id'] ?>">
                                                <input type="number" name="grade" class="form-control form-control-sm"
                                                    value="<?= htmlspecialchars($sub['grade']) ?>" min="0" max="100" step="0.1">
                                        </td>
                                        <td>
                                            <button type="submit" class="btn btn-success btn-sm">
                                                <i class="bi bi-save"></i>
                                            </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning text-center mb-0">
                        لا توجد واجبات مطابقة للفلاتر.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // ✅ البحث الحي
        const searchInput = document.getElementById('searchInput');
        searchInput.addEventListener('keyup', function () {
            const filter = this.value.toLowerCase();
            document.querySelectorAll('#submissionsTable tbody tr').forEach(row => {
                row.style.display = row.textContent.toLowerCase().includes(filter) ? '' : 'none';
            });
        });
    </script>
</body>

</html>