<?php
session_start();
// Adjust path if necessary based on your file structure
include '../db_connect.php'; 

if (!isset($_SESSION['admin_id'])) {
    header("Location: adminLogin.php");
    exit();
}

$admin_name = $_SESSION['admin_name'];

// Optional: Fetch real stats if DB connection is active
// $student_count = $conn->query("SELECT COUNT(*) FROM students")->fetch_row()[0] ?? 0;
// $teacher_count = $conn->query("SELECT COUNT(*) FROM teachers")->fetch_row()[0] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard | ZPPSU OLS</title>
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
        background: linear-gradient(135deg, rgba(128, 0, 0, 0.9), rgba(0, 0, 0, 0.9)), url('../trade.jpg');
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
    .brand span { font-size: 0.7em; color: #ddd; text-transform: uppercase; letter-spacing: 1px; }
    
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
    .welcome-text h1 { color: #fff; font-size: 1.8em; font-weight: 600; }
    .welcome-text p { color: #ccc; font-size: 0.9em; }

    .date-display {
        background: var(--glass-bg); padding: 10px 20px; border-radius: 20px;
        border: 1px solid var(--glass-border); color: #fff; font-size: 0.9em;
        display: flex; align-items: center; gap: 10px;
    }

    /* Stats Overview */
    .stats-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 30px; }
    .stat-card {
        background: var(--glass-bg); padding: 25px; border-radius: 15px; border: 1px solid var(--glass-border);
        display: flex; align-items: center; gap: 20px; transition: 0.3s;
    }
    .stat-card:hover { transform: translateY(-5px); background: rgba(255,255,255,0.15); }
    
    .stat-icon {
        width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center;
        font-size: 1.5em; color: #fff;
    }

    /* Grid Navigation */
    .grid-menu { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 25px; }
    
    .menu-card {
        background: var(--glass-bg); border: 1px solid var(--glass-border); border-radius: 16px;
        padding: 25px; text-decoration: none; color: #fff; transition: 0.3s;
        display: flex; flex-direction: column; justify-content: center;
        backdrop-filter: blur(5px);
    }
    .menu-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.3); border-color: rgba(255,255,255,0.4); }
    
    .menu-icon {
        width: 50px; height: 50px; background: rgba(255,255,255,0.1); border-radius: 12px;
        display: flex; align-items: center; justify-content: center; font-size: 1.5em;
        margin-bottom: 15px; color: #fff;
    }
    .menu-card h3 { font-size: 1.2em; margin-bottom: 5px; }
    .menu-card p { font-size: 0.85em; color: #ddd; }

</style>
</head>
<body>

    <div class="sidebar">
        <div class="brand">
            <img src="../logo.jpg" alt="Logo">
            <div>
                <h3>Admin Panel</h3>
                <span>System Access</span>
            </div>
        </div>
        <div class="nav-links">
            <a href="adminDashboard.php" class="active"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
            <a href="adminTeachers.php"><i class="fa-solid fa-chalkboard-user"></i> Teachers</a>
            <a href="adminStudents.php"><i class="fa-solid fa-user-graduate"></i> Students</a>
            <a href="adminQuizzes.php"><i class="fa-solid fa-file-circle-question"></i> Quizzes</a>
            <a href="adminAnnouncements.php"><i class="fa-solid fa-bullhorn"></i> Announcements</a>
            <a href="adminLogs.php"><i class="fa-solid fa-clock-rotate-left"></i> System Logs</a>
        </div>
      <form action="adminLogout.php" method="POST">
            <button type="submit" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> Logout</button>
        </form>
    </div>

    <div class="main-content">
        <div class="header-area">
            <div class="welcome-text">
                <h1>Welcome, <?php echo htmlspecialchars($admin_name); ?>!</h1>
                <p>System Overview & Management</p>
            </div>
            <div class="date-display">
                <i class="fa-solid fa-calendar-day"></i>
                <span id="currentDate">Loading...</span>
            </div>
        </div>

        <div class="stats-row">
            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(33, 150, 243, 0.2);"><i class="fa-solid fa-users"></i></div>
                <div>
                    <h2 style="font-size:1.5em; margin:0;">120</h2>
                    <p style="margin:0; font-size:0.8em; color:#ddd;">Total Students</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(76, 175, 80, 0.2);"><i class="fa-solid fa-chalkboard-user"></i></div>
                <div>
                    <h2 style="font-size:1.5em; margin:0;">15</h2>
                    <p style="margin:0; font-size:0.8em; color:#ddd;">Faculty Members</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(255, 193, 7, 0.2);"><i class="fa-solid fa-server"></i></div>
                <div>
                    <h2 style="font-size:1.5em; margin:0;">Good</h2>
                    <p style="margin:0; font-size:0.8em; color:#ddd;">System Status</p>
                </div>
            </div>
        </div>

        <h3 style="color:#fff; margin-bottom:20px; border-bottom:1px solid rgba(255,255,255,0.1); padding-bottom:10px;">Quick Access</h3>

        <div class="grid-menu">
            <a href="adminTeachers.php" class="menu-card">
                <div class="menu-icon"><i class="fa-solid fa-user-tie"></i></div>
                <h3>Manage Teachers</h3>
                <p>Add, edit, or remove faculty accounts.</p>
            </a>

            <a href="adminStudents.php" class="menu-card">
                <div class="menu-icon"><i class="fa-solid fa-graduation-cap"></i></div>
                <h3>Manage Students</h3>
                <p>Oversee student enrollment and records.</p>
            </a>

            <a href="adminQuizzes.php" class="menu-card">
                <div class="menu-icon"><i class="fa-solid fa-list-check"></i></div>
                <h3>Quiz Monitoring</h3>
                <p>Review all active quizzes and results.</p>
            </a>

            <a href="adminAnnouncements.php" class="menu-card">
                <div class="menu-icon"><i class="fa-solid fa-bullhorn"></i></div>
                <h3>Global Announcements</h3>
                <p>Broadcast messages to the whole school.</p>
            </a>

            <a href="adminLogs.php" class="menu-card">
                <div class="menu-icon"><i class="fa-solid fa-terminal"></i></div>
                <h3>System Logs</h3>
                <p>Audit login history and system activities.</p>
            </a>
        </div>

    </div>

<script>
    const dateElement = document.getElementById('currentDate');
    const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
    dateElement.textContent = new Date().toLocaleDateString('en-US', options);
</script>

</body>
</html>