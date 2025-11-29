<?php
session_start();
include 'db_connect.php';

// Redirect if not logged in
if (!isset($_SESSION['student_id'])) {
    header("Location: index.php");
    exit();
}

$student_name = $_SESSION['student_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Dashboard | ZPPSU</title>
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
        transition: 0.3s;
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

    .brand img {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        border: 2px solid #fff;
    }

    .brand h3 {
        color: #fff;
        font-size: 1.1em;
        line-height: 1.2;
    }
    .brand span {
        font-size: 0.7em;
        font-weight: 300;
        color: #ddd;
    }

    .nav-links {
        flex: 1;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .nav-links a {
        text-decoration: none;
        color: #e0e0e0;
        padding: 12px 15px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        gap: 15px;
        transition: 0.3s;
        font-size: 0.95em;
    }

    .nav-links a:hover, .nav-links a.active {
        background: rgba(255, 255, 255, 0.15);
        color: #fff;
        border-left: 4px solid #fff;
    }

    .nav-links i {
        width: 20px;
        text-align: center;
    }

    .logout-btn {
        background: rgba(255, 50, 50, 0.2);
        color: #ffcccc;
        border: 1px solid rgba(255, 50, 50, 0.3);
        padding: 12px;
        border-radius: 10px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        transition: 0.3s;
        text-decoration: none;
        font-weight: 600;
        margin-top: 20px;
    }

    .logout-btn:hover {
        background: rgba(255, 50, 50, 0.4);
        color: #fff;
    }

    /* ===== MAIN CONTENT ===== */
    .main-content {
        flex: 1;
        padding: 30px 40px;
        overflow-y: auto;
        position: relative;
    }

    .header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
    }

    .welcome-text h1 {
        color: #fff;
        font-size: 2em;
        font-weight: 600;
    }
    .welcome-text p {
        color: #ccc;
        font-size: 0.9em;
    }

    .date-display {
        background: var(--glass-bg);
        padding: 10px 20px;
        border-radius: 20px;
        border: 1px solid var(--glass-border);
        color: #fff;
        font-size: 0.9em;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    /* ===== DASHBOARD CARDS ===== */
    .grid-container {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 25px;
        padding-bottom: 40px;
    }

    .card {
        background: var(--glass-bg);
        border: 1px solid var(--glass-border);
        border-radius: 16px;
        padding: 25px;
        text-decoration: none;
        color: #fff;
        transition: 0.3s;
        position: relative;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        justify-content: center;
        backdrop-filter: blur(5px);
    }

    .card::before {
        content: "";
        position: absolute;
        top: 0; left: 0; width: 100%; height: 100%;
        background: linear-gradient(135deg, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0) 100%);
        opacity: 0;
        transition: 0.3s;
    }

    .card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.3);
        border-color: rgba(255,255,255,0.4);
    }

    .card:hover::before {
        opacity: 1;
    }

    .card-icon {
        width: 50px;
        height: 50px;
        background: rgba(255,255,255,0.2);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5em;
        margin-bottom: 15px;
        color: #fff;
    }

    .card h3 {
        font-size: 1.2em;
        margin-bottom: 5px;
    }
    .card p {
        font-size: 0.85em;
        color: #ddd;
    }

    /* Specific Colors */
    .card:nth-child(1) .card-icon { background: rgba(255, 193, 7, 0.2); color: #ffc107; }
    .card:nth-child(2) .card-icon { background: rgba(23, 162, 184, 0.2); color: #17a2b8; }
    .card:nth-child(3) .card-icon { background: rgba(40, 167, 69, 0.2); color: #28a745; }

    @media (max-width: 768px) {
        body { flex-direction: column; overflow: auto; }
        .sidebar { width: 100%; height: auto; padding: 15px; }
        .nav-links { flex-direction: row; flex-wrap: wrap; justify-content: center; }
        .main-content { padding: 20px; }
        .header { flex-direction: column; text-align: center; gap: 15px; }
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
            <a href="studentDashboard.php" class="active">
                <i class="fa-solid fa-gauge-high"></i> Dashboard
            </a>
            <a href="studentLessons.php">
                <i class="fa-solid fa-book-open"></i> Lessons
            </a>
            <a href="studentCourses.php">
                <i class="fa-solid fa-graduation-cap"></i> My Courses
            </a>
            <a href="studentProgress.php">
                <i class="fa-solid fa-chart-line"></i> Progress
            </a>
            <a href="studentTasks.php">
                <i class="fa-solid fa-list-check"></i> Tasks
            </a>
            <a href="studentSchedule.php">
                <i class="fa-solid fa-calendar-days"></i> Schedule
            </a>
            <a href="studentAnnouncements.php">
                <i class="fa-solid fa-bullhorn"></i> Announcements
            </a>
            <a href="studentMessages.php">
                <i class="fa-solid fa-envelope"></i> Messages
            </a>
        </div>

        <form action="logout.php" method="POST">
            <button type="submit" class="logout-btn" style="width:100%">
                <i class="fa-solid fa-right-from-bracket"></i> Logout
            </button>
        </form>
    </div>

    <div class="main-content">
        
        <div class="header">
            <div class="welcome-text">
                <h1>Hello, <?php echo htmlspecialchars($student_name); ?>!</h1>
                <p>Ready to continue your learning journey?</p>
            </div>
            <div class="date-display">
                <i class="fa-regular fa-calendar"></i>
                <span id="currentDate">Loading date...</span>
            </div>
        </div>
        
        <div class="grid-container">
            
            <a href="studentLessons.php" class="card">
                <div class="card-icon"><i class="fa-solid fa-book-open"></i></div>
                <h3>Lessons & Activities</h3>
                <p>Download modules and submit activities.</p>
            </a>

            <a href="studentCourses.php" class="card">
                <div class="card-icon"><i class="fa-solid fa-layer-group"></i></div>
                <h3>My Courses</h3>
                <p>View your enrolled subjects and schedules.</p>
            </a>

            <a href="studentProgress.php" class="card">
                <div class="card-icon"><i class="fa-solid fa-chart-pie"></i></div>
                <h3>Academic Progress</h3>
                <p>Track your grades and performance achievements.</p>
            </a>

            <a href="studentTasks.php" class="card">
                <div class="card-icon"><i class="fa-solid fa-list-check"></i></div>
                <h3>Pending Tasks</h3>
                <p>View upcoming deadlines and quizzes.</p>
            </a>

            <a href="studentSchedule.php" class="card">
                <div class="card-icon"><i class="fa-solid fa-calendar-days"></i></div>
                <h3>Class Schedule</h3>
                <p>View your weekly timetable.</p>
            </a>

            <a href="studentAnnouncements.php" class="card">
                <div class="card-icon"><i class="fa-solid fa-scroll"></i></div>
                <h3>Announcements</h3>
                <p>Latest news from the administration.</p>
            </a>

            <a href="studentQuiz.php" class="card">
                <div class="card-icon"><i class="fa-solid fa-pen-to-square"></i></div>
                <h3>Take Quiz</h3>
                <p>Access available online examinations.</p>
            </a>

        </div>

        <p style="text-align: center; color: rgba(255,255,255,0.3); font-size: 0.8em; margin-top: 20px;">
            © 2025 Zamboanga Peninsula Polytechnic State University
        </p>
    </div>

<script>
    // Live Date Script
    function updateDate() {
        const dateElement = document.getElementById('currentDate');
        const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
        const today = new Date();
        dateElement.textContent = today.toLocaleDateString('en-US', options);
    }
    updateDate();
</script>

</body>
</html>