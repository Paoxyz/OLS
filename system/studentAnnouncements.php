<?php
include 'db_connect.php';
session_start();

// Redirect if not logged in
if (!isset($_SESSION['student_id'])) {
    header("Location: index.php");
    exit();
}

$student_id = $_SESSION['student_id'];

// Fetch Announcements
$result = mysqli_query($conn, "SELECT * FROM announcements ORDER BY date_posted DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Announcements | ZPPSU OLS</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    :root {
        --primary: #800000;
        --glass-bg: rgba(255, 255, 255, 0.1);
        --glass-border: rgba(255, 255, 255, 0.2);
        --sidebar-width: 260px;
        --accent: #FFD700; /* Gold */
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

    /* ===== ANNOUNCEMENT FEED ===== */
    .feed-container {
        max-width: 900px;
        margin: 0 auto; /* Center the feed */
        display: flex;
        flex-direction: column;
        gap: 25px;
    }

    .post-card {
        background: var(--glass-bg);
        border: 1px solid var(--glass-border);
        border-radius: 16px;
        padding: 25px 30px;
        position: relative;
        backdrop-filter: blur(10px);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        border-left: 4px solid var(--accent); /* Gold Accent Border */
    }

    .post-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        background: rgba(255,255,255,0.15);
    }

    .post-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 15px;
        padding-bottom: 15px;
        border-bottom: 1px solid rgba(255,255,255,0.1);
    }

    .post-title h3 {
        color: #fff;
        font-size: 1.3em;
        margin-bottom: 5px;
    }

    .post-meta {
        font-size: 0.85em;
        color: #bbb;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .post-body {
        color: #e0e0e0;
        font-size: 0.95em;
        line-height: 1.6;
    }

    /* Badge for New Posts */
    .badge-new {
        background: #ff4757;
        color: #fff;
        padding: 4px 10px;
        border-radius: 4px;
        font-size: 0.7em;
        font-weight: 700;
        text-transform: uppercase;
        animation: pulse 2s infinite;
        box-shadow: 0 0 10px rgba(255, 71, 87, 0.5);
    }

    @keyframes pulse {
        0% { transform: scale(1); opacity: 1; }
        50% { transform: scale(1.05); opacity: 0.8; }
        100% { transform: scale(1); opacity: 1; }
    }

    .empty-state {
        text-align: center;
        padding: 50px;
        color: #aaa;
    }

    @media (max-width: 768px) {
        .main-content { padding: 20px; }
        .post-header { flex-direction: column; gap: 10px; }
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
            <a href="studentAnnouncements.php" class="active"><i class="fa-solid fa-bullhorn"></i> Announcements</a>
            <a href="studentMessages.php"><i class="fa-solid fa-envelope"></i> Messages</a>
        </div>
        <form action="logout.php" method="POST">
            <button type="submit" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> Logout</button>
        </form>
    </div>

    <div class="main-content">
        <div class="header-area">
            <div>
                <h1>Campus News</h1>
                <p>Latest updates from the administration and faculty.</p>
            </div>
            <div style="font-size:2em; color:rgba(255,255,255,0.2);">
                <i class="fa-regular fa-newspaper"></i>
            </div>
        </div>

        <div class="feed-container">
            <?php if (mysqli_num_rows($result) > 0): ?>
                <?php while ($row = mysqli_fetch_assoc($result)): 
                    // Calculate if the post is "New" (posted within 3 days)
                    $postDate = strtotime($row['date_posted']);
                    $isNew = (time() - $postDate) < (3 * 24 * 60 * 60);
                ?>
                    <div class="post-card">
                        <div class="post-header">
                            <div class="post-title">
                                <h3>
                                    <?php echo htmlspecialchars($row['title']); ?>
                                    <?php if($isNew): ?>
                                        <span class="badge-new">NEW</span>
                                    <?php endif; ?>
                                </h3>
                                <div class="post-meta">
                                    <i class="fa-regular fa-calendar-check"></i>
                                    <?php echo date('F j, Y', $postDate); ?>
                                    &nbsp;•&nbsp;
                                    <span>ZPPSU Admin</span>
                                </div>
                            </div>
                            </div>
                        <div class="post-body">
                            <?php 
                                $text = !empty($row['body']) ? $row['body'] : ($row['message'] ?? '');
                                echo nl2br(htmlspecialchars($text)); 
                            ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fa-solid fa-scroll" style="font-size: 3em; margin-bottom: 20px;"></i>
                    <h3>No announcements yet</h3>
                    <p>Check back later for updates from your teachers.</p>
                </div>
            <?php endif; ?>
        </div>

    </div>

</body>
</html>