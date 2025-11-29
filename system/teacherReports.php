<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['teacher_name'])) {
    header("Location: teacherLogin.php");
    exit();
}

$teacher_name = $_SESSION['teacher_name'];
$msg = "";

// --- Handle Report Submission ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $report_title = mysqli_real_escape_string($conn, $_POST['report_title']);
    $student_name = mysqli_real_escape_string($conn, $_POST['student_name']);
    $details = mysqli_real_escape_string($conn, $_POST['details']);

    $sql = "INSERT INTO teacher_reports (teacher_name, student_name, report_title, details, date_created)
            VALUES ('$teacher_name', '$student_name', '$report_title', '$details', NOW())";
            
    if($conn->query($sql)){
        $msg = "<div class='alert success'><i class='fa-solid fa-check-circle'></i> Report saved successfully.</div>";
    } else {
        $msg = "<div class='alert error'><i class='fa-solid fa-xmark'></i> Error saving report.</div>";
    }
}

// --- Fetch Reports ---
$report_result = $conn->query("SELECT * FROM teacher_reports ORDER BY date_created DESC");

// --- Fetch quiz analytics ---
$query = "
SELECT q.title, AVG(sc.score) AS avg_score, COUNT(sc.student_id) AS participants
FROM scores sc
JOIN quizzes q ON sc.quiz_id = q.id
GROUP BY q.id
";
$quiz_result = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reports & Analytics | ZPPSU</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    :root {
        --primary: #800000;
        --glass-bg: rgba(255, 255, 255, 0.1);
        --glass-border: rgba(255, 255, 255, 0.2);
        --sidebar-width: 260px;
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
    .main-content {
        flex: 1; padding: 30px 40px; overflow-y: auto;
    }

    .header-area {
        display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;
    }
    .header-area h1 { font-size: 1.8em; color: #fff; font-weight: 600; }
    .header-area p { color: #ccc; font-size: 0.9em; }

    .btn-print {
        background: #fff; color: var(--primary); padding: 8px 20px; border-radius: 20px;
        text-decoration: none; font-size: 0.9em; font-weight: 600; display: flex; align-items: center; gap: 8px; cursor: pointer; border: none;
    }
    .btn-print:hover { background: #f0f0f0; }

    /* Alerts */
    .alert { padding: 15px; border-radius: 10px; margin-bottom: 20px; color: #fff; display: flex; gap: 10px; align-items: center; }
    .success { background: rgba(46, 204, 113, 0.2); border: 1px solid rgba(46, 204, 113, 0.4); }
    .error { background: rgba(231, 76, 60, 0.2); border: 1px solid rgba(231, 76, 60, 0.4); }

    /* Cards */
    .glass-card {
        background: var(--glass-bg); border: 1px solid var(--glass-border);
        border-radius: 20px; padding: 25px; margin-bottom: 30px;
        backdrop-filter: blur(10px);
    }
    .card-header {
        display: flex; justify-content: space-between; align-items: center;
        border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 15px; margin-bottom: 20px;
    }
    .card-header h2 { font-size: 1.2em; color: #fff; display: flex; align-items: center; gap: 10px; }

    /* Form */
    .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 15px; }
    .input-wrapper { position: relative; }
    .input-wrapper i { position: absolute; left: 15px; top: 14px; color: #ccc; }
    
    input, textarea {
        width: 100%; padding: 12px 15px 12px 40px; 
        background: rgba(0,0,0,0.2); border: 1px solid rgba(255,255,255,0.2);
        border-radius: 10px; color: #fff; outline: none; transition: 0.3s;
    }
    textarea { padding-left: 15px; resize: vertical; }
    input:focus, textarea:focus { border-color: #fff; background: rgba(0,0,0,0.3); }

    .btn-submit {
        background: #fff; color: var(--primary); padding: 10px 25px; border: none;
        border-radius: 10px; font-weight: 700; cursor: pointer; transition: 0.3s;
    }
    .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.3); }

    /* Tables */
    .table-responsive { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; color: #fff; font-size: 0.95em; }
    th { text-align: left; padding: 15px; background: rgba(255,255,255,0.1); font-weight: 600; color: #ddd; }
    td { padding: 15px; border-bottom: 1px solid rgba(255,255,255,0.05); vertical-align: top; }
    tr:last-child td { border-bottom: none; }
    
    /* Analytics Badges */
    .score-badge { padding: 5px 10px; border-radius: 15px; font-weight: 700; font-size: 0.85em; }
    .high { background: rgba(46, 204, 113, 0.2); color: #2ecc71; }
    .mid { background: rgba(255, 152, 0, 0.2); color: #ffb74d; }
    .low { background: rgba(231, 76, 60, 0.2); color: #e74c3c; }

    /* Print Styles */
    @media print {
        .sidebar, .btn-submit, .btn-print, .input-wrapper, form { display: none !important; }
        body { background: #fff; color: #000; height: auto; overflow: visible; }
        .main-content { padding: 0; }
        .glass-card { border: 1px solid #ccc; background: none; color: #000; box-shadow: none; margin-bottom: 20px; page-break-inside: avoid; }
        h1, h2, th, td { color: #000 !important; }
        table { border: 1px solid #ccc; }
        th { background: #eee !important; }
        td { border-bottom: 1px solid #ccc; }
    }
</style>
</head>
<body>

    <div class="sidebar">
        <div class="brand">
            <img src="logo.jpg" alt="Logo">
            <div>
                <h3>Faculty Portal</h3>
                <span>ZPPSU OLS</span>
            </div>
        </div>
        <div class="nav-links">
            <a href="teacherDashboard.php"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
            <a href="teacherLessons.php"><i class="fa-solid fa-book-open"></i> Lessons</a>
            <a href="teacherQuiz.php"><i class="fa-solid fa-pen-to-square"></i> Create Quiz</a>
            <a href="teacherScores.php"><i class="fa-solid fa-star"></i> Scores</a>
            <a href="teacherStudents.php"><i class="fa-solid fa-users"></i> Students</a>
            <a href="teacherReports.php" class="active"><i class="fa-solid fa-clipboard-list"></i> Reports</a>
            <a href="teacherAnnouncements.php"><i class="fa-solid fa-bullhorn"></i> Announcements</a>
            <a href="teacherMessage.php"><i class="fa-solid fa-envelope"></i> Messages</a>
        </div>
        <form action="logout.php" method="POST">
            <button type="submit" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> Logout</button>
        </form>
    </div>

    <div class="main-content">
        <div class="header-area">
            <div>
                <h1>Reports & Analytics</h1>
                <p>Generate incident reports and view class performance.</p>
            </div>
            <button class="btn-print" onclick="window.print()">
                <i class="fa-solid fa-print"></i> Print Summary
            </button>
        </div>

        <?php echo $msg; ?>

        <div class="glass-card">
            <div class="card-header">
                <h2><i class="fa-solid fa-pen-nib"></i> Create Incident Report</h2>
            </div>
            <form method="POST">
                <div class="form-grid">
                    <div class="input-wrapper">
                        <i class="fa-solid fa-heading"></i>
                        <input type="text" name="report_title" placeholder="Title (e.g. Academic Warning)" required>
                    </div>
                    <div class="input-wrapper">
                        <i class="fa-solid fa-user-graduate"></i>
                        <input type="text" name="student_name" placeholder="Student Name" required>
                    </div>
                </div>
                <div style="margin-bottom:15px;">
                    <textarea name="details" rows="3" placeholder="Describe the incident or report details..." required></textarea>
                </div>
                <div style="text-align:right;">
                    <button type="submit" class="btn-submit">Save Report</button>
                </div>
            </form>
        </div>

        <div class="glass-card">
            <div class="card-header">
                <h2><i class="fa-solid fa-chart-pie"></i> Quiz Performance Analytics</h2>
            </div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Quiz Title</th>
                            <th>Participants</th>
                            <th>Average Score</th>
                            <th>Rating</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($quiz_result && $quiz_result->num_rows > 0): ?>
                            <?php while($row = $quiz_result->fetch_assoc()): 
                                $avg = $row['avg_score'];
                                $badgeClass = 'mid';
                                $rating = 'Average';
                                
                                if($avg >= 85) { $badgeClass = 'high'; $rating = 'Excellent'; }
                                elseif($avg < 50) { $badgeClass = 'low'; $rating = 'Needs Improvement'; }
                            ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($row['title']); ?></strong></td>
                                <td><i class="fa-solid fa-users" style="margin-right:5px;opacity:0.6;"></i> <?= $row['participants']; ?> Students</td>
                                <td style="font-weight:bold;"><?= number_format($avg, 2); ?></td>
                                <td><span class="score-badge <?= $badgeClass ?>"><?= $rating ?></span></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="4" style="text-align:center; padding:20px; color:#aaa;">No quiz data available yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="glass-card">
            <div class="card-header">
                <h2><i class="fa-solid fa-file-invoice"></i> Report Logs</h2>
            </div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Student</th>
                            <th>Report Title</th>
                            <th>Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($report_result && $report_result->num_rows > 0): ?>
                            <?php while($r = $report_result->fetch_assoc()): ?>
                            <tr>
                                <td style="width:150px; color:#ccc; font-size:0.9em;">
                                    <?= date('M d, Y', strtotime($r['date_created'])); ?><br>
                                    <small><?= date('h:i A', strtotime($r['date_created'])); ?></small>
                                </td>
                                <td style="font-weight:600;"><?= htmlspecialchars($r['student_name']); ?></td>
                                <td><?= htmlspecialchars($r['report_title']); ?></td>
                                <td style="color:#ddd; font-style:italic;"><?= nl2br(htmlspecialchars($r['details'])); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="4" style="text-align:center; padding:20px; color:#aaa;">No reports filed yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</body>
</html>