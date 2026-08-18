<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/points_system.php';
require_login(['teacher']);
$user = current_user();

$success = '';
$errors = [];
$selected_student = null;
$student_marks = [];
$student_id = (int)($_GET['student_id'] ?? 0);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = (int)($_POST['student_id'] ?? 0);
    $semester = sanitize_string($_POST['semester'] ?? '');
    $subject = sanitize_string($_POST['subject'] ?? '');
    $marks = (float)($_POST['marks'] ?? 0);
    $max_marks = (float)($_POST['max_marks'] ?? 100);
    $exam_type = sanitize_string($_POST['exam_type'] ?? '');
    
    // Validation
    if (!$student_id) {
        $errors[] = 'Please select a student';
    }
    if (empty($semester)) {
        $errors[] = 'Semester is required';
    }
    if (empty($subject)) {
        $errors[] = 'Subject is required';
    }
    if ($marks < 0 || $marks > $max_marks) {
        $errors[] = 'Marks must be between 0 and ' . $max_marks;
    }
    
    // Verify student belongs to teacher's department
    if ($student_id) {
        $stmt = $mysqli->prepare('SELECT id, name, department FROM users WHERE id = ? AND role = "student" AND department = ?');
        $stmt->bind_param('is', $student_id, $user['department']);
        $stmt->execute();
        $selected_student = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!$selected_student) {
            $errors[] = 'Invalid student or student not in your department';
        }
    }
    
    if (empty($errors)) {
        // Check if marks already exist for this combination
        $stmt = $mysqli->prepare('
            SELECT id FROM student_marks 
            WHERE student_id = ? AND semester = ? AND subject = ? AND exam_type = ? AND teacher_id = ?
        ');
        $stmt->bind_param('isssi', $student_id, $semester, $subject, $exam_type, $user['id']);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if ($existing) {
            // Update existing marks
            $stmt = $mysqli->prepare('
                UPDATE student_marks 
                SET marks = ?, max_marks = ?, updated_at = NOW() 
                WHERE id = ?
            ');
            $stmt->bind_param('ddi', $marks, $max_marks, $existing['id']);
        } else {
            // Insert new marks
            $stmt = $mysqli->prepare('
                INSERT INTO student_marks (student_id, teacher_id, semester, subject, exam_type, marks, max_marks, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ');
            $stmt->bind_param('iisssdd', $student_id, $user['id'], $semester, $subject, $exam_type, $marks, $max_marks);
        }
        
        if ($stmt->execute()) {
            $success = 'Marks updated successfully for ' . $selected_student['name'];
        } else {
            $errors[] = 'Failed to update marks: ' . $mysqli->error;
        }
        $stmt->close();
    }
}

// Get students from teacher's department
$stmt = $mysqli->prepare('SELECT id, name, email, class FROM users WHERE role = "student" AND department = ? ORDER BY class ASC, name ASC');
$stmt->bind_param('s', $user['department']);
$stmt->execute();
$students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// If student_id is provided, get student details and existing marks
if ($student_id) {
    $stmt = $mysqli->prepare('SELECT id, name, email, department, class FROM users WHERE id = ? AND role = "student" AND department = ?');
    $stmt->bind_param('is', $student_id, $user['department']);
    $stmt->execute();
    $selected_student = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if ($selected_student) {
        // Get existing marks for this student
        $stmt = $mysqli->prepare('
            SELECT sm.*, u.name as teacher_name 
            FROM student_marks sm 
            LEFT JOIN users u ON sm.teacher_id = u.id
            WHERE sm.student_id = ? 
            ORDER BY sm.semester DESC, sm.subject ASC, sm.created_at DESC
        ');
        $stmt->bind_param('i', $student_id);
        $stmt->execute();
        $student_marks = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
}

$title = 'Update Student Marks';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $title; ?> - Teacher Portal</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            width: 260px;
            background: white;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            z-index: 1000;
        }
        .sidebar-header {
            padding: 2rem 1.5rem;
            border-bottom: 1px solid #e2e8f0;
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            color: white;
            text-align: center;
        }
        .sidebar-nav {
            padding: 1rem 0;
        }
        .nav-item {
            list-style: none;
        }
        .nav-link {
            display: flex;
            align-items: center;
            padding: 0.75rem 1.5rem;
            color: #64748b;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        .nav-link:hover, .nav-link.active {
            background: #f1f5f9;
            color: #3b82f6;
            border-right: 3px solid #3b82f6;
        }
        .nav-link i {
            margin-right: 0.75rem;
            width: 16px;
        }
        .main-content {
            margin-left: 260px;
            padding: 2rem;
        }
        .marks-form {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            margin-bottom: 2rem;
        }
        .student-info {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            color: white;
            padding: 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
        }
        .marks-table {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        .grade-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .percentage-bar {
            height: 8px;
            background: #e2e8f0;
            border-radius: 4px;
            overflow: hidden;
        }
        .percentage-fill {
            height: 100%;
            transition: width 0.3s ease;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h5 class="mb-0"><i class="fas fa-chalkboard-teacher me-2"></i>Teacher Portal</h5>
        </div>
        <ul class="sidebar-nav">
            <li class="nav-item">
                <a href="/SIH/teacher/dashboard.php" class="nav-link">
                    <i class="fas fa-home"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a href="/SIH/teacher/department_students.php" class="nav-link">
                    <i class="fas fa-users"></i> Department Students
                </a>
            </li>
            <li class="nav-item">
                <a href="/SIH/teacher/marks_update.php" class="nav-link active">
                    <i class="fas fa-edit"></i> Update Marks
                </a>
            </li>
            <li class="nav-item">
                <a href="/SIH/teacher/review_certificates.php" class="nav-link">
                    <i class="fas fa-certificate"></i> Review Certificates
                </a>
            </li>
            <li class="nav-item">
                <a href="/SIH/teacher/portfolio.php" class="nav-link">
                    <i class="fas fa-folder-open"></i> Student Portfolio
                </a>
            </li>
            <li class="nav-item">
                <a href="/SIH/logout.php" class="nav-link">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2><i class="fas fa-edit me-3"></i>Update Student Marks</h2>
                <p class="text-light mb-0">Manage semester marks for your department students</p>
            </div>
        </div>

        <!-- Alert Messages -->
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Marks Entry Form -->
        <div class="marks-form">
            <h4 class="mb-4"><i class="fas fa-plus-circle me-2"></i>Add/Update Marks</h4>
            
            <form method="POST">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="student_id" class="form-label">Select Student *</label>
                            <select class="form-select" id="student_id" name="student_id" required onchange="this.form.submit()">
                                <option value="">Choose a student...</option>
                                <?php foreach ($students as $student): ?>
                                    <option value="<?php echo $student['id']; ?>" 
                                            <?php echo ($student['id'] == $student_id) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($student['name']) . ' (' . ($student['class'] ? $student['class'] . ', ' : '') . $student['email'] . ')'; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <?php if ($selected_student): ?>
                    <div class="student-info">
                        <div class="row align-items-center">
                            <div class="col-md-6">
                                <h5 class="mb-1">
                                    <i class="fas fa-user me-2"></i><?php echo htmlspecialchars($selected_student['name']); ?>
                                </h5>
                                <p class="mb-0">
                                    <i class="fas fa-envelope me-2"></i><?php echo htmlspecialchars($selected_student['email']); ?>
                                    <?php if ($selected_student['class']): ?>
                                    <br><i class="fas fa-graduation-cap me-2"></i><?php echo htmlspecialchars($selected_student['class']); ?>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <div class="col-md-6 text-end">
                                <h6 class="mb-0">Department: <?php echo htmlspecialchars($selected_student['department']); ?></h6>
                                <small>Student ID: <?php echo $selected_student['id']; ?></small>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="semester" class="form-label">Semester *</label>
                                <select class="form-select" id="semester" name="semester" required>
                                    <option value="">Select Semester</option>
                                    <option value="1">Semester 1</option>
                                    <option value="2">Semester 2</option>
                                    <option value="3">Semester 3</option>
                                    <option value="4">Semester 4</option>
                                    <option value="5">Semester 5</option>
                                    <option value="6">Semester 6</option>
                                    <option value="7">Semester 7</option>
                                    <option value="8">Semester 8</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="subject" class="form-label">Subject *</label>
                                <input type="text" class="form-control" id="subject" name="subject" 
                                       placeholder="Enter subject name" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="exam_type" class="form-label">Exam Type *</label>
                                <select class="form-select" id="exam_type" name="exam_type" required>
                                    <option value="">Select Exam Type</option>
                                    <option value="Internal">Internal Exam</option>
                                    <option value="Midterm">Midterm Exam</option>
                                    <option value="Final">Final Exam</option>
                                    <option value="Assignment">Assignment</option>
                                    <option value="Project">Project</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="max_marks" class="form-label">Maximum Marks</label>
                                <input type="number" class="form-control" id="max_marks" name="max_marks" 
                                       value="100" min="1" max="1000" step="0.1">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="marks" class="form-label">Marks Obtained *</label>
                                <input type="number" class="form-control" id="marks" name="marks" 
                                       placeholder="Enter marks" min="0" max="1000" step="0.1" required>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save me-2"></i>Save Marks
                        </button>
                        <a href="marks_update.php" class="btn btn-secondary">
                            <i class="fas fa-times me-2"></i>Clear Selection
                        </a>
                    </div>
                <?php endif; ?>
            </form>
        </div>

        <!-- Existing Marks Table -->
        <?php if ($selected_student && !empty($student_marks)): ?>
            <div class="marks-table">
                <div class="card-header bg-light">
                    <h5 class="mb-0">
                        <i class="fas fa-table me-2"></i>Existing Marks for <?php echo htmlspecialchars($selected_student['name']); ?>
                    </h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Semester</th>
                                    <th>Subject</th>
                                    <th>Exam Type</th>
                                    <th>Marks</th>
                                    <th>Percentage</th>
                                    <th>Grade</th>
                                    <th>Added By</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($student_marks as $mark): ?>
                                <?php 
                                    $percentage = ($mark['marks'] / $mark['max_marks']) * 100;
                                    $grade = '';
                                    $grade_class = '';
                                    
                                    if ($percentage >= 90) {
                                        $grade = 'A+';
                                        $grade_class = 'bg-success';
                                    } elseif ($percentage >= 80) {
                                        $grade = 'A';
                                        $grade_class = 'bg-primary';
                                    } elseif ($percentage >= 70) {
                                        $grade = 'B';
                                        $grade_class = 'bg-info';
                                    } elseif ($percentage >= 60) {
                                        $grade = 'C';
                                        $grade_class = 'bg-warning';
                                    } elseif ($percentage >= 50) {
                                        $grade = 'D';
                                        $grade_class = 'bg-secondary';
                                    } else {
                                        $grade = 'F';
                                        $grade_class = 'bg-danger';
                                    }
                                ?>
                                <tr>
                                    <td><strong>Sem <?php echo $mark['semester']; ?></strong></td>
                                    <td><?php echo htmlspecialchars($mark['subject']); ?></td>
                                    <td>
                                        <span class="badge bg-light text-dark">
                                            <?php echo htmlspecialchars($mark['exam_type']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <strong><?php echo $mark['marks']; ?></strong> / <?php echo $mark['max_marks']; ?>
                                    </td>
                                    <td>
                                        <div class="percentage-bar mb-1">
                                            <div class="percentage-fill <?php echo str_replace('bg-', 'bg-', $grade_class); ?>" 
                                                 style="width: <?php echo min($percentage, 100); ?>%"></div>
                                        </div>
                                        <small><?php echo number_format($percentage, 1); ?>%</small>
                                    </td>
                                    <td>
                                        <span class="grade-badge <?php echo $grade_class; ?> text-white">
                                            <?php echo $grade; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <small><?php echo htmlspecialchars($mark['teacher_name'] ?? 'Unknown'); ?></small>
                                    </td>
                                    <td>
                                        <small><?php echo date('M j, Y', strtotime($mark['created_at'])); ?></small>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-calculate percentage when marks are entered
        document.getElementById('marks')?.addEventListener('input', function() {
            const marks = parseFloat(this.value) || 0;
            const maxMarks = parseFloat(document.getElementById('max_marks').value) || 100;
            const percentage = (marks / maxMarks) * 100;
            
            // Update max attribute
            this.setAttribute('max', maxMarks);
        });
        
        document.getElementById('max_marks')?.addEventListener('input', function() {
            const maxMarks = parseFloat(this.value) || 100;
            const marksInput = document.getElementById('marks');
            marksInput.setAttribute('max', maxMarks);
        });
    </script>
</body>
</html>