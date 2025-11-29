<?php
include 'db_connect.php';
session_start();

// Redirect if not logged in
if (!isset($_SESSION['student_name'])) {
    header("Location: index.php");
    exit();
}

$student_name = $_SESSION['student_name'];
$student_id = $_SESSION['student_id'] ?? '2023-001'; // Fallback ID

// 1. Get Average Grade
$avg_query = "SELECT AVG(grade) as average, COUNT(*) as total_subjects, MAX(grade) as highest, MIN(grade) as lowest FROM grades WHERE student_id='$student_id' AND grade > 0";
$result = mysqli_query($conn, $avg_query);
$data = mysqli_fetch_assoc($result);

$average = $data['average'] ?? 0;
$total_subjects = $data['total_subjects'] ?? 0;
$highest = $data['highest'] ?? 0;
$lowest = $data['lowest'] ?? 0;

// Calculate percentage for circular bar (Assuming 100 is max, if 1.0 is max, logic needs changing)
// Based on your previous snippet, we assume 0-100 scale.
$progress_percent = min(100, max(0, $average));
$degrees = ($progress_percent / 100) * 360;

// Determine Performance Text
if ($average >= 90) { $status = "Excellent"; $status_icon = "fa-trophy"; $color="#FFD700"; }
elseif ($average >= 80) { $status = "Good"; $status_icon = "fa-thumbs-up"; $color="#4CAF50"; }
elseif ($average >= 75) { $status = "Fair"; $status_icon = "fa-book"; $color="#2196F3"; }
else { $status = "Needs Improvement"; $status_icon = "fa-triangle-exclamation"; $color="#FF5722"; }

// 2. Get Recent Grades for Table
$history_query = "SELECT subject, grade FROM grades WHERE student_id='$student_id' AND grade > 0 ORDER BY id DESC LIMIT 5";
$history_result = mysqli_query($conn, $history_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Progress Tracker | ZPPSU</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    :root {
        --primary: #800000;
        --glass-bg: rgba(255, 255, 255, 0.1);
        --glass-border: rgba(255, 255, 255, 0.2);
        --sidebar-width: 260px;
        --gauge-color: <?php echo $color; ?>;
    }

    * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }

    body {
        height: 100vh; width: 100%;
        background: #1a1a1a; overflow: hidden; display: flex;
    }

    /* Background Animation */
    body::before {
        content: ""; position: absolute; inset: 0;
        background: linear-gradient(135deg, rgba(128, 0, 0, 0.9), rgba(0, 0, 0, 0.9)), url('trade.jpg');
        background-size: cover; background-position: center;
        filter: blur(5px); z-index: -1;
        animation: scaleBg 20s infinite alternate;
    }
    @keyframes scaleBg { 0% { transform: scale(1); } 100% { transform: scale(1.1); } }

    /* ===== SIDEBAR ===== */
    .sidebar {
        width: var(--sidebar-width); height: 100vh;
        background: rgba(0, 0, 0, 0.4); border-right: 1px solid var(--glass-border);
        backdrop-filter: blur(15px); display: flex; flex-direction: column; padding: 20px; z-index: 10;
    }
    .brand { display: flex; align-items: center; gap: 15px; margin-bottom: 40px; padding-bottom: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
    .brand img { width: 50px; height: 50px; border-radius: 50%; border: 2px solid #fff; }
    .brand h3 { color: #fff; font-size: 1.1em; }
    .brand span { font-size: 0.7em; color: #ddd; }
    
    .nav-links { flex: 1; display: flex; flex-direction: column; gap: 10px; }
    .nav-links a { text-decoration: none; color: #e0e0e0; padding: 12px 15px; border-radius: 10px; display: flex; align-items: center; gap: 15px; transition: 0.3s; font-size: 0.95em; }
    .nav-links a:hover, .nav-links a.active { background: rgba(255, 255, 255, 0.15); color: #fff; border-left: 4px solid #fff; }
    .nav-links i { width: 20px; text-align: center; }
    
    .logout-btn { background: rgba(255, 50, 50, 0.2); color: #ffcccc; border: 1px solid rgba(255, 50, 50, 0.3); padding: 12px; border-radius: 10px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 10px; transition: 0.3s; text-decoration: none; font-weight: 600; margin-top: 20px; width: 100%; }
    .logout-btn:hover { background: rgba(255, 50, 50, 0.4); color: #fff; }

    /* ===== MAIN CONTENT ===== */
    .main-content { flex: 1; padding: 30px 40px; overflow-y: auto; }
    .header-area { margin-bottom: 30px; }
    .header-area h1 { font-size: 1.8em; color: #fff; font-weight: 600; }
    .header-area p { color: #ccc; font-size: 0.9em; }

    /* ===== GRID LAYOUT ===== */
    .stats-grid {
        display: grid;
        grid-template-columns: 300px 1fr;
        gap: 25px;
        margin-bottom: 30px;
    }

    /* Circular Progress Card */
    .progress-card {
        background: var(--glass-bg);
        border: 1px solid var(--glass-border);
        border-radius: 20px;
        padding: 30px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        backdrop-filter: blur(10px);
        text-align: center;
    }

    .circular-progress {
        position: relative;
        height: 180px;
        width: 180px;
        border-radius: 50%;
        background: conic-gradient(var(--gauge-color) <?php echo $degrees; ?>deg, rgba(255,255,255,0.1) 0deg);
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 20px;
        box-shadow: 0 0 20px rgba(0,0,0,0.3);
    }

    .circular-progress::before {
        content: "";
        position: absolute;
        height: 150px;
        width: 150px;
        border-radius: 50%;
        background: #1a1a1a; /* Matches body bg to create 'donut' */
        background: radial-gradient(circle, rgba(60,20,20,1) 0%, rgba(30,10,10,1) 100%);
    }

    .progress-value {
        position: relative;
        font-size: 2.5em;
        font-weight: 600;
        color: #fff;
    }
    .progress-label { color: #ccc; font-size: 0.9em; margin-top: -5px; display: block; }

    .status-text {
        font-size: 1.2em;
        font-weight: 600;
        color: var(--gauge-color);
        margin-top: 10px;
    }

    /* Small Stats Cards */
    .details-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
    }

    .detail-card {
        background: var(--glass-bg);
        border: 1px solid var(--glass-border);
        border-radius: 15px;
        padding: 20px;
        display: flex;
        align-items: center;
        gap: 15px;
        transition: 0.3s;
    }
    .detail-card:hover { transform: translateY(-5px); background: rgba(255,255,255,0.15); }
    
    .icon-box {
        width: 50px; height: 50px; border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.5em; color: #fff;
    }

    .detail-info h3 { font-size: 1.5em; margin: 0; color: #fff; }
    .detail-info p { font-size: 0.85em; margin: 0; color: #ccc; }

    /* Recent Table */
    .table-section { margin-top: 30px; }
    .table-section h3 { color: #fff; margin-bottom: 15px; font-size: 1.2em; }
    
    .glass-table {
        width: 100%; border-collapse: collapse;
        background: var(--glass-bg); border-radius: 15px; overflow: hidden;
        border: 1px solid var(--glass-border);
    }
    .glass-table th, .glass-table td { padding: 15px; text-align: left; color: #fff; border-bottom: 1px solid rgba(255,255,255,0.1); }
    .glass-table th { background: rgba(255,255,255,0.1); font-weight: 600; }
    .glass-table tr:hover { background: rgba(255,255,255,0.05); }

    @media (max-width: 900px) {
        .stats-grid { grid-template-columns: 1fr; }
    }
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
            <a href="studentCourses.php"><i class="fa-solid fa-graduation-cap"></i> My Courses</a>
            <a href="studentProgress.php" class="active"><i class="fa-solid fa-chart-line"></i> Progress</a>
            <a href="studentAnnouncements.php"><i class="fa-solid fa-bullhorn"></i> Announcements</a>
            <a href="studentMessages.php"><i class="fa-solid fa-envelope"></i> Messages</a>
        </div>
        <form action="logout.php" method="POST">
            <button type="submit" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> Logout</button>
        </form>
    </div>

    <div class="main-content">
        <div class="header-area">
            <h1>Academic Performance</h1>
            <p>Track your grades and analytics.</p>
        </div>

        <div class="stats-grid">
            <div class="progress-card">
                <div class="circular-progress">
                    <div class="progress-value">
                        <?php echo number_format($average, 1); ?>
                        <span style="font-size:0.4em; display:block; color:#aaa;">GPA / AVG</span>
                    </div>
                </div>
                <div class="status-text">
                    <i class="fa-solid <?php echo $status_icon; ?>"></i> <?php echo $status; ?>
                </div>
            </div>

            <div class="details-grid">
                <div class="detail-card">
                    <div class="icon-box" style="background: rgba(33, 150, 243, 0.2);">
                        <i class="fa-solid fa-book"></i>
                    </div>
                    <div class="detail-info">
                        <h3><?php echo $total_subjects; ?></h3>
                        <p>Total Subjects</p>
                    </div>
                </div>

                <div class="detail-card">
                    <div class="icon-box" style="background: rgba(76, 175, 80, 0.2);">
                        <i class="fa-solid fa-arrow-trend-up"></i>
                    </div>
                    <div class="detail-info">
                        <h3><?php echo number_format($highest, 1); ?></h3>
                        <p>Highest Grade</p>
                    </div>
                </div>

                <div class="detail-card">
                    <div class="icon-box" style="background: rgba(244, 67, 54, 0.2);">
                        <i class="fa-solid fa-arrow-trend-down"></i>
                    </div>
                    <div class="detail-info">
                        <h3><?php echo number_format($lowest, 1); ?></h3>
                        <p>Lowest Grade</p>
                    </div>
                </div>
                
                <div class="detail-card">
                     <div class="icon-box" style="background: rgba(255, 193, 7, 0.2);">
                        <i class="fa-solid fa-calendar-check"></i>
                    </div>
                    <div class="detail-info">
                        <h3>Active</h3>
                        <p>Semester Status</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="table-section">
            <h3>Recent Grades Posted</h3>
            <table class="glass-table">
                <thead>
                    <tr>
                        <th>Subject</th>
                        <th>Grade</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($history_result) > 0): ?>
                        <?php while($row = mysqli_fetch_assoc($history_result)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['subject']); ?></td>
                                <td style="font-weight:bold;"><?php echo number_format($row['grade'], 2); ?></td>
                                <td>
                                    <?php 
                                        if($row['grade'] >= 75) echo "<span style='color:#81c784'>Passed</span>";
                                        else echo "<span style='color:#e57373'>Failed</span>";
                                    ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="3" style="text-align:center; color:#888;">No grades recorded yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>

</body>
</html>