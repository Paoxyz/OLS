<?php
session_start();
include 'db_connect.php';

// Redirect if not logged in
if (!isset($_SESSION['student_id'])) {
    header("Location: index.php");
    exit();
}

$student_id = $_SESSION['student_id'];

// Fetch tasks ordered by nearest due date
$query = "SELECT * FROM tasks WHERE student_id='$student_id' ORDER BY due_date ASC";
$result = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Tasks | ZPPSU</title>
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

    /* ===== TASK GRID ===== */
    .task-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 25px;
    }

    .task-card {
        background: var(--glass-bg);
        border: 1px solid var(--glass-border);
        border-radius: 16px;
        padding: 25px;
        position: relative;
        backdrop-filter: blur(10px);
        transition: 0.3s;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .task-card:hover {
        transform: translateY(-5px);
        background: rgba(255,255,255,0.15);
        box-shadow: 0 10px 25px rgba(0,0,0,0.3);
    }

    .card-header {
        display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;
    }
    
    .icon-wrapper {
        width: 45px; height: 45px; border-radius: 12px;
        background: rgba(255,255,255,0.1);
        display: flex; align-items: center; justify-content: center;
        font-size: 1.2em; color: #fff;
    }

    .status-badge {
        padding: 5px 12px; border-radius: 20px; font-size: 0.7em; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;
    }
    .status-pending { background: rgba(255, 193, 7, 0.2); color: #ffc107; border: 1px solid rgba(255, 193, 7, 0.3); }
    .status-completed { background: rgba(46, 204, 113, 0.2); color: #2ecc71; border: 1px solid rgba(46, 204, 113, 0.3); }
    .status-overdue { background: rgba(231, 76, 60, 0.2); color: #e74c3c; border: 1px solid rgba(231, 76, 60, 0.3); }

    .task-title { font-size: 1.1em; font-weight: 600; color: #fff; margin-bottom: 5px; }
    .task-desc { font-size: 0.85em; color: #ccc; line-height: 1.5; margin-bottom: 20px; flex-grow: 1; }

    .card-footer {
        padding-top: 15px; border-top: 1px solid rgba(255,255,255,0.1);
        display: flex; justify-content: space-between; align-items: center;
    }
    
    .due-date { font-size: 0.8em; color: #ddd; display: flex; align-items: center; gap: 6px; }
    
    .btn-action {
        text-decoration: none; font-size: 0.85em; color: #fff;
        background: var(--primary); padding: 6px 15px; border-radius: 8px;
        transition: 0.3s;
    }
    .btn-action:hover { background: #a00000; }

    .empty-state {
        grid-column: 1 / -1;
        text-align: center; padding: 50px; color: #aaa;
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
            <a href="studentTasks.php" class="active"><i class="fa-solid fa-list-check"></i> Tasks</a>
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
                <h1>Pending Tasks</h1>
                <p>Stay on top of your deadlines.</p>
            </div>
        </div>

        <div class="task-grid">
            <?php if (mysqli_num_rows($result) > 0): ?>
                <?php while ($row = mysqli_fetch_assoc($result)): 
                    // 1. Calculate Days Remaining
                    $due = strtotime($row['due_date']);
                    $now = time();
                    $diff = $due - $now;
                    $daysLeft = floor($diff / (60 * 60 * 24));

                    // 2. Determine Status Logic
                    $status = strtolower($row['status']);
                    $statusClass = 'status-pending';
                    
                    if ($status == 'completed') {
                        $statusClass = 'status-completed';
                        $dateText = "Completed";
                    } elseif ($diff < 0) {
                        $statusClass = 'status-overdue';
                        $dateText = "Overdue";
                    } else {
                        $dateText = ($daysLeft == 0) ? "Due Today" : "$daysLeft days left";
                    }

                    // 3. Determine Icon based on Keyword (Quiz/Project/Homework)
                    $title = htmlspecialchars($row['title']);
                    $icon = "fa-file-lines";
                    if (stripos($title, 'quiz') !== false) $icon = "fa-clock";
                    if (stripos($title, 'project') !== false) $icon = "fa-folder-open";
                ?>
                <div class="task-card">
                    <div class="card-header">
                        <div class="icon-wrapper">
                            <i class="fa-solid <?php echo $icon; ?>"></i>
                        </div>
                        <span class="status-badge <?php echo $statusClass; ?>">
                            <?php echo $row['status']; ?>
                        </span>
                    </div>
                    
                    <div>
                        <div class="task-title"><?php echo $title; ?></div>
                        <div class="task-desc">
                            <?php echo nl2br(htmlspecialchars(substr($row['description'], 0, 100))) . (strlen($row['description']) > 100 ? '...' : ''); ?>
                        </div>
                    </div>

                    <div class="card-footer">
                        <div class="due-date">
                            <i class="fa-regular fa-calendar"></i> 
                            <?php echo date('M d, Y', $due); ?>
                            <small style="margin-left:5px; opacity:0.7;">(<?php echo $dateText; ?>)</small>
                        </div>
                        <?php if($status != 'completed'): ?>
                            <a href="#" class="btn-action">Details</a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fa-solid fa-mug-hot" style="font-size:3em; margin-bottom:15px; opacity:0.5;"></i>
                    <h3>All caught up!</h3>
                    <p>You have no pending tasks at the moment.</p>
                </div>
            <?php endif; ?>
        </div>

    </div>

</body>
</html>