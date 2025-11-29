<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['student_id'])) {
    header("Location: index.php");
    exit();
}

$student_name = $_SESSION['student_name'];

// --- MOCK DATA FOR DEMONSTRATION ---
// In a real app, you would fetch this from a 'schedules' table JOINed with 'subjects'
$schedule = [
    'Monday' => [
        ['subject' => 'IT 101: Intro to Computing', 'time' => '08:00 AM - 10:00 AM', 'room' => 'Lab 1', 'instructor' => 'Mr. Anderson'],
        ['subject' => 'MATH 101: Algebra', 'time' => '01:00 PM - 02:30 PM', 'room' => 'Room 304', 'instructor' => 'Mrs. Smith'],
    ],
    'Tuesday' => [
        ['subject' => 'PE 2: Rhythmic Activities', 'time' => '09:00 AM - 11:00 AM', 'room' => 'Gymnasium', 'instructor' => 'Coach Carter'],
    ],
    'Wednesday' => [
        ['subject' => 'IT 101: Intro to Computing', 'time' => '08:00 AM - 10:00 AM', 'room' => 'Lab 1', 'instructor' => 'Mr. Anderson'],
        ['subject' => 'ENG 101: Purposive Comm', 'time' => '03:00 PM - 04:30 PM', 'room' => 'Room 201', 'instructor' => 'Ms. Lee'],
    ],
    'Thursday' => [
        ['subject' => 'PROG 102: Programming 1', 'time' => '10:00 AM - 12:00 PM', 'room' => 'ComLab 3', 'instructor' => 'Engr. Davis'],
    ],
    'Friday' => [
        ['subject' => 'NSTP 1: Civic Welfare', 'time' => '08:00 AM - 11:00 AM', 'room' => 'Field', 'instructor' => 'Mr. Wilson'],
    ]
];

$today = date('l'); // Gets current day (e.g., "Monday")
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Class Schedule | ZPPSU</title>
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

    .print-btn {
        background: #fff; color: var(--primary); padding: 8px 20px;
        border-radius: 20px; text-decoration: none; font-size: 0.9em; font-weight: 600;
        cursor: pointer; border: none; display: flex; align-items: center; gap: 8px;
    }
    .print-btn:hover { background: #f0f0f0; }

    /* ===== SCHEDULE GRID ===== */
    .schedule-grid {
        display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 25px;
    }

    .day-card {
        background: var(--glass-bg); border: 1px solid var(--glass-border);
        border-radius: 20px; overflow: hidden; backdrop-filter: blur(10px);
        transition: 0.3s;
    }
    .day-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.3); }

    /* Highlight Today */
    .day-card.today {
        border: 2px solid #FFD700;
        box-shadow: 0 0 20px rgba(255, 215, 0, 0.2);
    }

    .day-header {
        background: rgba(255,255,255,0.1); padding: 15px 20px;
        font-weight: 600; color: #fff; font-size: 1.1em;
        display: flex; justify-content: space-between; align-items: center;
    }
    .today-badge {
        background: #FFD700; color: #800000; font-size: 0.6em; padding: 3px 8px;
        border-radius: 10px; text-transform: uppercase;
    }

    .class-list { padding: 20px; display: flex; flex-direction: column; gap: 15px; }

    .class-item {
        display: flex; gap: 15px; align-items: flex-start;
        padding-bottom: 15px; border-bottom: 1px solid rgba(255,255,255,0.1);
    }
    .class-item:last-child { border-bottom: none; padding-bottom: 0; }

    .time-slot {
        background: rgba(255,255,255,0.05); padding: 8px; border-radius: 8px;
        text-align: center; min-width: 90px;
    }
    .time-slot span { display: block; font-size: 0.75em; color: #ccc; }
    .time-slot strong { display: block; font-size: 0.9em; color: #fff; margin-bottom: 2px; }

    .class-info h4 { font-size: 0.95em; color: #fff; margin-bottom: 3px; }
    .class-info p { font-size: 0.8em; color: #bbb; display: flex; align-items: center; gap: 5px; }

    @media print {
        .sidebar, .print-btn, .header-area p { display: none; }
        .main-content { padding: 0; overflow: visible; }
        .schedule-grid { display: block; }
        .day-card { margin-bottom: 20px; border: 1px solid #ccc; page-break-inside: avoid; }
        .day-card.today { border: 1px solid #ccc; box-shadow: none; }
        .day-header { background: #eee; color: #000; }
        .class-info h4, .time-slot strong { color: #000; }
        body { background: #fff; color: #000; height: auto; }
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
            <a href="studentProgress.php"><i class="fa-solid fa-chart-line"></i> Progress</a>
            <a href="studentSchedule.php" class="active"><i class="fa-solid fa-calendar-days"></i> Schedule</a> <a href="studentTasks.php"><i class="fa-solid fa-list-check"></i> Tasks</a>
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
                <h1>Class Schedule</h1>
                <p>Weekly timetable and room assignments.</p>
            </div>
            <button class="print-btn" onclick="window.print()">
                <i class="fa-solid fa-print"></i> Print Schedule
            </button>
        </div>

        <div class="schedule-grid">
            
            <?php foreach ($schedule as $day => $classes): 
                $isToday = ($day === $today) ? 'today' : '';
            ?>
                <div class="day-card <?php echo $isToday; ?>">
                    <div class="day-header">
                        <?php echo $day; ?>
                        <?php if($isToday): ?>
                            <span class="today-badge">Today</span>
                        <?php endif; ?>
                    </div>
                    <div class="class-list">
                        <?php foreach ($classes as $class): ?>
                            <div class="class-item">
                                <div class="time-slot">
                                    <i class="fa-regular fa-clock" style="font-size:0.8em; margin-bottom:5px; color:#FFD700;"></i>
                                    <strong><?php echo substr($class['time'], 0, 8); ?></strong>
                                    <span>to</span>
                                    <strong><?php echo substr($class['time'], 11, 8); ?></strong>
                                </div>
                                <div class="class-info">
                                    <h4><?php echo $class['subject']; ?></h4>
                                    <p><i class="fa-solid fa-location-dot"></i> <?php echo $class['room']; ?></p>
                                    <p><i class="fa-solid fa-user-tie"></i> <?php echo $class['instructor']; ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>

        </div>
    </div>

</body>
</html>