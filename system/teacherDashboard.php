<?php
session_start();
include 'db_connect.php';

// Redirect if not logged in
if (!isset($_SESSION['teacher_name'])) {
    header("Location: teacherLogin.php");
    exit();
}

$teacher_name = $_SESSION['teacher_name'];

// Optional: You could run queries here to get real counts for the stats widgets
// $student_count = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM students"));
// $quiz_count = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM quizzes"));
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Teacher Dashboard | ZPPSU</title>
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
        background: rgba(255, 255, 255, 0.15); color: #fff;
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

    .header {
        display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;
    }
    .welcome-text h1 { color: #fff; font-size: 1.8em; font-weight: 600; }
    .welcome-text p { color: #ccc; font-size: 0.9em; }

    .date-display {
        background: var(--glass-bg); padding: 10px 20px;
        border-radius: 20px; border: 1px solid var(--glass-border);
        color: #fff; font-size: 0.9em; display: flex; align-items: center; gap: 10px;
    }

    /* Stats Overview Row */
    .stats-overview {
        display: flex; gap: 20px; margin-bottom: 30px;
    }
    .stat-box {
        flex: 1; background: var(--glass-bg); padding: 20px;
        border-radius: 15px; border: 1px solid var(--glass-border);
        display: flex; align-items: center; gap: 15px; transition: 0.3s;
    }
    .stat-box:hover { background: rgba(255,255,255,0.15); transform: translateY(-3px); }
    
    .stat-icon {
        width: 50px; height: 50px; border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.5em; color: #fff;
    }

    /* Grid Navigation */
    .grid-container {
        display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 25px; padding-bottom: 40px;
    }

    .card {
        background: var(--glass-bg); border: 1px solid var(--glass-border);
        border-radius: 16px; padding: 25px; text-decoration: none;
        color: #fff; transition: 0.3s; display: flex;
        flex-direction: column; justify-content: center; backdrop-filter: blur(5px);
    }
    .card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.3);
        border-color: rgba(255,255,255,0.4);
    }
    
    .card-icon-lg {
        width: 50px; height: 50px; background: rgba(255,255,255,0.1);
        border-radius: 12px; display: flex; align-items: center; justify-content: center;
        font-size: 1.5em; margin-bottom: 15px; color: #fff;
    }

    .card h3 { font-size: 1.2em; margin-bottom: 5px; }
    .card p { font-size: 0.85em; color: #ddd; }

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
            <a href="teacherDashboard.php" class="active"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
            <a href="teacherLessons.php"><i class="fa-solid fa-book-open"></i> Lessons</a>
            <a href="teacherQuiz.php"><i class="fa-solid fa-pen-to-square"></i> Create Quiz</a>
            <a href="teacherScores.php"><i class="fa-solid fa-star"></i> Scores</a>
            <a href="teacherStudents.php"><i class="fa-solid fa-users"></i> Students</a>
            <a href="teacherReports.php"><i class="fa-solid fa-clipboard-list"></i> Reports</a>
            <a href="teacherAnnouncements.php"><i class="fa-solid fa-bullhorn"></i> Announcements</a>
            <a href="teacherMessage.php"><i class="fa-solid fa-envelope"></i> Messages</a>
        </div>

        <form action="logout.php" method="POST">
            <button type="submit" class="logout-btn">
                <i class="fa-solid fa-right-from-bracket"></i> Logout
            </button>
        </form>
    </div>

    <div class="main-content">
        
        <div class="header">
            <div class="welcome-text">
                <h1>Welcome, <?php echo htmlspecialchars($teacher_name); ?>!</h1>
                <p>Manage your classes and content efficiently.</p>
            </div>
            <div class="date-display">
                <i class="fa-regular fa-clock"></i>
                <span id="currentTime">Loading...</span>
            </div>
        </div>

        <div class="stats-overview">
            <div class="stat-box">
                <div class="stat-icon" style="background: rgba(33, 150, 243, 0.2);"><i class="fa-solid fa-users"></i></div>
                <div>
                    <h2 style="font-size:1.5em; margin:0;">45</h2>
                    <p style="margin:0; font-size:0.8em; color:#ddd;">Total Students</p>
                </div>
            </div>
            <div class="stat-box">
                <div class="stat-icon" style="background: rgba(255, 193, 7, 0.2);"><i class="fa-solid fa-file-circle-question"></i></div>
                <div>
                    <h2 style="font-size:1.5em; margin:0;">3</h2>
                    <p style="margin:0; font-size:0.8em; color:#ddd;">Pending Quizzes</p>
                </div>
            </div>
            <div class="stat-box">
                <div class="stat-icon" style="background: rgba(76, 175, 80, 0.2);"><i class="fa-solid fa-check-double"></i></div>
                <div>
                    <h2 style="font-size:1.5em; margin:0;">12</h2>
                    <p style="margin:0; font-size:0.8em; color:#ddd;">New Submissions</p>
                </div>
            </div>
        </div>

        <div class="grid-container">
            
            <a href="teacherLessons.php" class="card">
                <div class="card-icon-lg"><i class="fa-solid fa-upload"></i></div>
                <h3>Lessons & Activities</h3>
                <p>Upload modules and PDF materials.</p>
            </a>

            <a href="teacherQuiz.php" class="card">
                <div class="card-icon-lg"><i class="fa-solid fa-pen-to-square"></i></div>
                <h3>Create Quiz</h3>
                <p>Design assessments and tests.</p>
            </a>

            <a href="teacherScores.php" class="card">
                <div class="card-icon-lg"><i class="fa-solid fa-chart-bar"></i></div>
                <h3>Manage Scores</h3>
                <p>View student results and grading.</p>
            </a>

            <a href="teacherStudents.php" class="card">
                <div class="card-icon-lg"><i class="fa-solid fa-user-graduate"></i></div>
                <h3>Manage Students</h3>
                <p>View class lists and profiles.</p>
            </a>

            <a href="teacherReports.php" class="card">
                <div class="card-icon-lg"><i class="fa-solid fa-file-waveform"></i></div>
                <h3>Generate Reports</h3>
                <p>Download class performance summaries.</p>
            </a>

            <a href="teacherAnnouncements.php" class="card">
                <div class="card-icon-lg"><i class="fa-solid fa-bullhorn"></i></div>
                <h3>Announcements</h3>
                <p>Post news to your class feed.</p>
            </a>

            <a href="teacherMessage.php" class="card">
                <div class="card-icon-lg"><i class="fa-solid fa-comments"></i></div>
                <h3>Messages</h3>
                <p>Communicate with students directly.</p>
            </a>

        </div>
    </div>

<script>
    function updateTime() {
        const dateElement = document.getElementById('currentTime');
        const now = new Date();
        dateElement.textContent = now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
    }
    updateTime();
    setInterval(updateTime, 60000); // Update every minute
</script>

</body>
</html>