<?php
session_start();
include 'db_connect.php';

// Redirect if not logged in
if (!isset($_SESSION['student_name'])) {
    header("Location: index.php");
    exit();
}

$student_name = $_SESSION['student_name'];
$student_id = "";

// 1. Try to get ID from Session
if (isset($_SESSION['student_id'])) {
    $student_id = $_SESSION['student_id'];
} else {
    // 2. If no ID in session, try to find it in DB using the name
    $user_query = "SELECT student_id FROM users WHERE name = ? LIMIT 1"; 
    if ($stmt = $conn->prepare($user_query)) {
        $stmt->bind_param("s", $student_name);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) {
            $student_id = $row['student_id'];
            $_SESSION['student_id'] = $student_id; 
        }
    }
}

// 3. FALLBACK: Generate a dummy ID if none exists (for demo purposes)
if (empty($student_id)) {
     $student_id = '2023-001'; 
}

// --- AUTO-ENROLLMENT LOGIC (Keep existing logic) ---
$check_sql = "SELECT id FROM grades WHERE student_id = ?";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("s", $student_id);
$check_stmt->execute();
$check_result = $check_stmt->get_result();

if ($check_result->num_rows === 0) {
    $default_subjects = [
        ['IT 101: Introduction to Computing', 0.00, 1],
        ['MATH 101: College Algebra', 0.00, 2],
        ['PROG 102: Computer Programming 1', 0.00, 1],
        ['ENG 101: Purposive Communication', 0.00, 3],
        ['PE 2: Rhytmic Activities', 0.00, 4]
    ];

    $insert_stmt = $conn->prepare("INSERT INTO grades (student_id, subject, grade, teacher_id) VALUES (?, ?, ?, ?)");
    foreach ($default_subjects as $subject) {
        $insert_stmt->bind_param("ssdi", $student_id, $subject[0], $subject[1], $subject[2]);
        $insert_stmt->execute();
    }
}

// Fetch enrolled subjects
$query = "SELECT subject, grade FROM grades WHERE student_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $student_id);
$stmt->execute();
$result = $stmt->get_result();
$total_subjects = $result->num_rows; // Count subjects for the UI
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Courses | ZPPSU OLS</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    :root {
        --primary: #800000;
        --glass-bg: rgba(255, 255, 255, 0.1);
        --glass-border: rgba(255, 255, 255, 0.2);
        --sidebar-width: 260px;
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: 'Poppins', sans-serif;
    }

    body {
        height: 100vh;
        width: 100%;
        background: #1a1a1a;
        overflow: hidden;
        display: flex;
    }

    /* Background Animation */
    body::before {
        content: "";
        position: absolute;
        inset: 0;
        background: 
            linear-gradient(135deg, rgba(128, 0, 0, 0.9), rgba(0, 0, 0, 0.9)),
            url('trade.jpg');
        background-size: cover;
        background-position: center;
        filter: blur(5px);
        z-index: -1;
        animation: scaleBg 20s infinite alternate;
    }

    @keyframes scaleBg {
        0% { transform: scale(1); }
        100% { transform: scale(1.1); }
    }

    /* ===== SIDEBAR ===== */
    .sidebar {
        width: var(--sidebar-width);
        height: 100vh;
        background: rgba(0, 0, 0, 0.4);
        border-right: 1px solid var(--glass-border);
        backdrop-filter: blur(15px);
        display: flex;
        flex-direction: column;
        padding: 20px;
        z-index: 10;
    }

    .brand {
        display: flex;
        align-items: center;
        gap: 15px;
        margin-bottom: 40px;
        padding-bottom: 20px;
        border-bottom: 1px solid rgba(255,255,255,0.1);
    }

    .brand img { width: 50px; height: 50px; border-radius: 50%; border: 2px solid #fff; }
    .brand h3 { color: #fff; font-size: 1.1em; }
    .brand span { font-size: 0.7em; color: #ddd; }

    .nav-links { flex: 1; display: flex; flex-direction: column; gap: 10px; }
    .nav-links a {
        text-decoration: none; color: #e0e0e0; padding: 12px 15px;
        border-radius: 10px; display: flex; align-items: center; gap: 15px;
        transition: 0.3s; font-size: 0.95em;
    }
    .nav-links a:hover, .nav-links a.active {
        background: rgba(255, 255, 255, 0.15);
        color: #fff;
        border-left: 4px solid #fff;
    }
    .nav-links i { width: 20px; text-align: center; }

    .logout-btn {
        background: rgba(255, 50, 50, 0.2); color: #ffcccc;
        border: 1px solid rgba(255, 50, 50, 0.3); padding: 12px;
        border-radius: 10px; cursor: pointer; display: flex;
        align-items: center; justify-content: center; gap: 10px;
        transition: 0.3s; text-decoration: none; font-weight: 600;
        margin-top: 20px; width: 100%;
    }
    .logout-btn:hover { background: rgba(255, 50, 50, 0.4); color: #fff; }

    /* ===== MAIN CONTENT ===== */
    .main-content {
        flex: 1;
        padding: 30px 40px;
        overflow-y: auto;
    }

    .header-area {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
    }
    .header-area h1 { font-size: 1.8em; color: #fff; font-weight: 600; }
    .header-area p { color: #ccc; font-size: 0.9em; }

    /* Stats Card */
    .stats-row {
        display: flex;
        gap: 20px;
        margin-bottom: 30px;
    }
    .stat-card {
        background: var(--glass-bg);
        border: 1px solid var(--glass-border);
        padding: 20px;
        border-radius: 15px;
        flex: 1;
        display: flex;
        align-items: center;
        gap: 20px;
    }
    .stat-icon {
        width: 50px; height: 50px;
        border-radius: 12px;
        background: rgba(255,255,255,0.2);
        display: flex; align-items: center; justify-content: center;
        font-size: 1.5em; color: #fff;
    }

    /* Table */
    .table-container {
        background: var(--glass-bg);
        border: 1px solid var(--glass-border);
        border-radius: 16px;
        padding: 5px;
        backdrop-filter: blur(10px);
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        overflow-x: auto;
    }

    table { width: 100%; border-collapse: collapse; color: #fff; }
    thead { background: rgba(0, 0, 0, 0.2); border-bottom: 1px solid rgba(255,255,255,0.1); }
    th { padding: 18px 20px; text-align: left; font-weight: 600; color: #e0e0e0; font-size: 0.9em; text-transform: uppercase; }
    td { padding: 18px 20px; border-bottom: 1px solid rgba(255,255,255,0.05); font-size: 0.95em; vertical-align: middle; }
    
    tbody tr:hover { background: rgba(255,255,255,0.05); }

    .course-code { font-weight: 700; color: #fff; display: block; }
    .course-name { font-size: 0.85em; color: #ccc; }

    /* Status Badges */
    .status-badge {
        padding: 6px 12px; border-radius: 20px; font-size: 0.75em; font-weight: 600;
        display: inline-flex; align-items: center; gap: 5px;
    }
    .status-progress { background: rgba(33, 150, 243, 0.2); color: #64b5f6; border: 1px solid rgba(33, 150, 243, 0.3); }
    .status-passed { background: rgba(76, 175, 80, 0.2); color: #81c784; border: 1px solid rgba(76, 175, 80, 0.3); }
    .status-failed { background: rgba(244, 67, 54, 0.2); color: #e57373; border: 1px solid rgba(244, 67, 54, 0.3); }
</style>
</head>
<body>

    <div class="sidebar">
        <div class="brand">
            <img src="logo.jpg" alt="Logo">
            <div>
                <h3>Student Portal</h3>
                <span>ZPPSU OLS</span>
            </div>
        </div>
        <div class="nav-links">
            <a href="studentDashboard.php"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
            <a href="studentLessons.php"><i class="fa-solid fa-book-open"></i> Lessons</a>
            <a href="studentCourses.php" class="active"><i class="fa-solid fa-graduation-cap"></i> My Courses</a>
            <a href="studentProgress.php"><i class="fa-solid fa-chart-line"></i> Progress</a>
            <a href="studentAnnouncements.php"><i class="fa-solid fa-bullhorn"></i> Announcements</a>
            <a href="studentMessages.php"><i class="fa-solid fa-envelope"></i> Messages</a>
        </div>
        <form action="logout.php" method="POST">
            <button type="submit" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> Logout</button>
        </form>
    </div>

    <div class="main-content">
        <div class="header-area">
            <div>
                <h1>Enrolled Courses</h1>
                <p>Student ID: <?php echo htmlspecialchars($student_id); ?></p>
            </div>
        </div>

        <div class="stats-row">
            <div class="stat-card">
                <div class="stat-icon" style="background:rgba(255, 193, 7, 0.2); color:#ffc107;">
                    <i class="fa-solid fa-book-bookmark"></i>
                </div>
                <div>
                    <h2 style="font-size:1.5em; margin:0;"><?php echo $total_subjects; ?></h2>
                    <p style="margin:0; font-size:0.8em; color:#ddd;">Total Subjects Enrolled</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:rgba(40, 167, 69, 0.2); color:#28a745;">
                    <i class="fa-solid fa-award"></i>
                </div>
                <div>
                    <h2 style="font-size:1.5em; margin:0;">Active</h2>
                    <p style="margin:0; font-size:0.8em; color:#ddd;">Academic Status</p>
                </div>
            </div>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Subject Information</th>
                        <th>Grade</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    // Reset pointer for second loop
                    $result->data_seek(0); 
                    
                    if ($result->num_rows > 0): 
                        while ($row = $result->fetch_assoc()): 
                            // Split subject into Code and Description if ":" exists
                            $subject_parts = explode(':', $row['subject'], 2);
                            $code = $subject_parts[0];
                            $desc = isset($subject_parts[1]) ? $subject_parts[1] : '';

                            // Determine Status Logic
                            $grade = $row['grade'];
                            $gradeDisplay = ($grade == 0.00) ? '—' : number_format($grade, 2);
                            
                            if ($grade == 0.00) {
                                $statusClass = 'status-progress';
                                $statusText = 'In Progress';
                                $icon = 'fa-spinner';
                            } elseif ($grade <= 3.0) { // Assuming 3.0 is passing in PH system
                                $statusClass = 'status-passed';
                                $statusText = 'Passed';
                                $icon = 'fa-check';
                            } else {
                                $statusClass = 'status-failed';
                                $statusText = 'Failed';
                                $icon = 'fa-xmark';
                            }
                    ?>
                        <tr>
                            <td>
                                <span class="course-code"><?php echo htmlspecialchars($code); ?></span>
                                <span class="course-name"><?php echo htmlspecialchars($desc); ?></span>
                            </td>
                            <td style="font-weight:600; font-size:1.1em;"><?php echo $gradeDisplay; ?></td>
                            <td>
                                <span class="status-badge <?php echo $statusClass; ?>">
                                    <i class="fa-solid <?php echo $icon; ?>"></i> <?php echo $statusText; ?>
                                </span>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" style="text-align:center; padding: 50px; color:#aaa;">
                                <i class="fa-solid fa-folder-open" style="font-size:2em; margin-bottom:10px;"></i>
                                <p>No courses found for ID: <?php echo htmlspecialchars($student_id); ?></p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>

</body>
</html>