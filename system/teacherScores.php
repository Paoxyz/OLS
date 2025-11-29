<?php
session_start();
include 'db_connect.php';

// Redirect if not logged in
if (!isset($_SESSION['teacher_name'])) {
    header("Location: teacherLogin.php");
    exit();
}

$teacher_name = $_SESSION['teacher_name'];

// Fetch quiz scores
$query = "
    SELECT s.full_name AS student_name, q.title AS quiz_title, sc.score, sc.total_score, sc.date_taken
    FROM scores sc
    JOIN students s ON sc.student_id = s.id
    JOIN quizzes q ON sc.quiz_id = q.id
    ORDER BY sc.date_taken DESC
";
$result = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Scores | ZPPSU</title>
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

    /* Toolbar */
    .toolbar {
        display: flex; gap: 15px;
    }
    .search-box {
        background: var(--glass-bg); border: 1px solid var(--glass-border);
        padding: 8px 15px; border-radius: 20px; display: flex; align-items: center; gap: 10px; color: #fff;
    }
    .search-box input { background: transparent; border: none; outline: none; color: #fff; }
    .search-box input::placeholder { color: rgba(255,255,255,0.5); }
    
    .btn-print {
        background: #fff; color: var(--primary); padding: 8px 15px; border-radius: 20px; text-decoration: none; font-size: 0.85em; font-weight: 600; display: flex; align-items: center; gap: 5px;
    }

    /* ===== TABLE ===== */
    .table-container {
        background: var(--glass-bg); border: 1px solid var(--glass-border);
        border-radius: 16px; padding: 5px; backdrop-filter: blur(10px);
        overflow-x: auto; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
    }
    table { width: 100%; border-collapse: collapse; color: #fff; }
    thead { background: rgba(0, 0, 0, 0.2); border-bottom: 1px solid rgba(255,255,255,0.1); }
    th { padding: 18px 20px; text-align: left; font-weight: 600; color: #e0e0e0; font-size: 0.9em; text-transform: uppercase; }
    td { padding: 15px 20px; border-bottom: 1px solid rgba(255,255,255,0.05); font-size: 0.95em; vertical-align: middle; }
    tr:last-child td { border-bottom: none; }
    tr:hover { background: rgba(255,255,255,0.05); }

    /* Performance Badges */
    .grade-badge {
        padding: 5px 12px; border-radius: 20px; font-size: 0.8em; font-weight: 700; display: inline-block; width: 80px; text-align: center;
    }
    .pass { background: rgba(46, 204, 113, 0.2); color: #2ecc71; border: 1px solid rgba(46, 204, 113, 0.3); }
    .fail { background: rgba(231, 76, 60, 0.2); color: #e74c3c; border: 1px solid rgba(231, 76, 60, 0.3); }
    
    .score-text { font-weight: 600; font-size: 1.1em; letter-spacing: 1px; }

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
            <a href="teacherScores.php" class="active"><i class="fa-solid fa-star"></i> Scores</a>
            <a href="teacherStudents.php"><i class="fa-solid fa-users"></i> Students</a>
            <a href="teacherReports.php"><i class="fa-solid fa-clipboard-list"></i> Reports</a>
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
                <h1>Quiz Results</h1>
                <p>Monitor student performance and quiz outcomes.</p>
            </div>
            
            <div class="toolbar">
                <div class="search-box">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" id="searchInput" onkeyup="filterTable()" placeholder="Search student...">
                </div>
                <button class="btn-print" onclick="window.print()">
                    <i class="fa-solid fa-print"></i> Print
                </button>
            </div>
        </div>

        <div class="table-container">
            <table id="scoresTable">
                <thead>
                    <tr>
                        <th>Student Name</th>
                        <th>Quiz Title</th>
                        <th>Score</th>
                        <th>Percentage</th>
                        <th>Status</th>
                        <th>Date Taken</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while($row = $result->fetch_assoc()): 
                            // Calculate Logic
                            $score = $row['score'];
                            $total = $row['total_score'];
                            // Avoid division by zero
                            $percentage = ($total > 0) ? ($score / $total) * 100 : 0;
                            
                            // Determine Pass/Fail (Assuming 50% cutoff)
                            $isPass = $percentage >= 50;
                            $statusClass = $isPass ? 'pass' : 'fail';
                            $statusText = $isPass ? 'PASSED' : 'FAILED';
                            
                            // Format Date
                            $date = date('M d, Y', strtotime($row['date_taken']));
                            $time = date('h:i A', strtotime($row['date_taken']));
                        ?>
                        <tr>
                            <td style="font-weight:600;">
                                <i class="fa-regular fa-user" style="margin-right:8px; opacity:0.7;"></i> 
                                <?= htmlspecialchars($row['student_name']); ?>
                            </td>
                            <td><?= htmlspecialchars($row['quiz_title']); ?></td>
                            <td>
                                <span class="score-text"><?= $score ?></span> 
                                <span style="font-size:0.8em; opacity:0.6;">/ <?= $total ?></span>
                            </td>
                            <td><?= number_format($percentage, 0); ?>%</td>
                            <td>
                                <span class="grade-badge <?= $statusClass ?>">
                                    <?= $statusText ?>
                                </span>
                            </td>
                            <td style="font-size:0.85em; color:#ccc;">
                                <?= $date ?><br><small><?= $time ?></small>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align:center; padding: 40px; color:#aaa;">
                                <i class="fa-solid fa-clipboard-question" style="font-size:2em; margin-bottom:10px;"></i>
                                <p>No quiz records found.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<script>
function filterTable() {
    var input, filter, table, tr, td, i, txtValue;
    input = document.getElementById("searchInput");
    filter = input.value.toUpperCase();
    table = document.getElementById("scoresTable");
    tr = table.getElementsByTagName("tr");

    for (i = 0; i < tr.length; i++) {
        // Look at the first column (Student Name)
        td = tr[i].getElementsByTagName("td")[0];
        if (td) {
            txtValue = td.textContent || td.innerText;
            if (txtValue.toUpperCase().indexOf(filter) > -1) {
                tr[i].style.display = "";
            } else {
                tr[i].style.display = "none";
            }
        }       
    }
}
</script>

</body>
</html>