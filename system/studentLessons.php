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
<title>Lessons & Activities | ZPPSU</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    :root {
        --primary: #800000;
        --glass-bg: rgba(255, 255, 255, 0.1);
        --glass-border: rgba(255, 255, 255, 0.2);
        --sidebar-width: 260px;
        --text-color: #ffffff;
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

    /* Search Bar (Visual Only) */
    .search-box {
        background: var(--glass-bg);
        border: 1px solid var(--glass-border);
        padding: 8px 15px;
        border-radius: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
        color: #fff;
    }
    .search-box input {
        background: transparent; border: none; outline: none;
        color: #fff; font-size: 0.9em;
    }
    .search-box input::placeholder { color: rgba(255,255,255,0.5); }

    /* ===== GLASS TABLE ===== */
    .table-container {
        background: var(--glass-bg);
        border: 1px solid var(--glass-border);
        border-radius: 16px;
        padding: 5px; /* Minimal padding for edge-to-edge feel inside */
        backdrop-filter: blur(10px);
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        overflow-x: auto; /* Responsive scrolling */
    }

    table {
        width: 100%;
        border-collapse: collapse;
        color: #fff;
    }

    thead {
        background: rgba(0, 0, 0, 0.2);
        border-bottom: 1px solid rgba(255,255,255,0.1);
    }

    th {
        padding: 18px 20px;
        text-align: left;
        font-weight: 600;
        font-size: 0.9em;
        text-transform: uppercase;
        letter-spacing: 1px;
        color: #e0e0e0;
    }

    td {
        padding: 18px 20px;
        border-bottom: 1px solid rgba(255,255,255,0.05);
        font-size: 0.95em;
        vertical-align: middle;
    }

    tr:last-child td { border-bottom: none; }
    
    tbody tr { transition: 0.2s; }
    tbody tr:hover { background: rgba(255,255,255,0.05); }

    /* Badges */
    .badge {
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 0.75em;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border: 1px solid transparent;
    }

    .badge-Lesson {
        background: rgba(33, 150, 243, 0.2);
        color: #64b5f6;
        border-color: rgba(33, 150, 243, 0.3);
    }

    .badge-Activity {
        background: rgba(255, 152, 0, 0.2);
        color: #ffb74d;
        border-color: rgba(255, 152, 0, 0.3);
    }

    /* Download Button */
    .btn-action {
        background: #fff;
        color: var(--primary);
        text-decoration: none;
        padding: 8px 16px;
        border-radius: 8px;
        font-size: 0.85em;
        font-weight: 600;
        transition: 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-action:hover {
        background: #f0f0f0;
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(0,0,0,0.2);
    }

    /* Icon for File Types */
    .file-icon {
        width: 35px; height: 35px;
        background: rgba(255,255,255,0.1);
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-right: 12px;
        color: #fff;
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
            <a href="studentDashboard.php">
                <i class="fa-solid fa-gauge-high"></i> Dashboard
            </a>
            <a href="studentLessons.php" class="active">
                <i class="fa-solid fa-book-open"></i> Lessons
            </a>
            <a href="studentCourses.php">
                <i class="fa-solid fa-graduation-cap"></i> My Courses
            </a>
            <a href="studentProgress.php">
                <i class="fa-solid fa-chart-line"></i> Progress
            </a>
            <a href="studentAnnouncements.php">
                <i class="fa-solid fa-bullhorn"></i> Announcements
            </a>
            <a href="studentMessages.php">
                <i class="fa-solid fa-envelope"></i> Messages
            </a>
        </div>

        <form action="logout.php" method="POST">
            <button type="submit" class="logout-btn">
                <i class="fa-solid fa-right-from-bracket"></i> Logout
            </button>
        </form>
    </div>

    <div class="main-content">
        
        <div class="header-area">
            <div>
                <h1>Learning Materials</h1>
                <p>Access your modules, lessons, and activity sheets.</p>
            </div>
            <div class="search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" placeholder="Search files...">
            </div>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>File Name</th>
                        <th>Type</th>
                        <th>Date Posted</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Fetch data
                    $sql = "SELECT * FROM lessons ORDER BY id DESC";
                    $result = mysqli_query($conn, $sql);

                    if ($result && mysqli_num_rows($result) > 0) {
                        while ($row = mysqli_fetch_assoc($result)) {
                            // Determine Badge Style & Icon
                            $isLesson = ($row['file_type'] == 'Lesson');
                            $badgeClass = $isLesson ? 'badge-Lesson' : 'badge-Activity';
                            $iconClass = $isLesson ? 'fa-book' : 'fa-clipboard-list';
                            $badgeIcon = $isLesson ? 'fa-info-circle' : 'fa-star';

                            echo "<tr>";
                            echo "<td>
                                    <div style='display:flex; align-items:center;'>
                                        <div class='file-icon'><i class='fa-solid $iconClass'></i></div>
                                        <span>" . htmlspecialchars($row['title']) . "</span>
                                    </div>
                                  </td>";
                            
                            echo "<td>
                                    <span class='badge $badgeClass'>
                                        <i class='fa-solid $badgeIcon'></i>
                                        " . htmlspecialchars($row['file_type']) . "
                                    </span>
                                  </td>";
                            
                            // Format Date
                            $datePosted = date('M d, Y', strtotime($row['upload_date']));
                            echo "<td style='color:#ccc;'>" . $datePosted . "</td>";
                            
                            // Download Button
                            echo "<td>
                                    <a href='uploads/" . htmlspecialchars($row['file_path']) . "' class='btn-action' download>
                                        <i class='fa-solid fa-download'></i> Download
                                    </a>
                                  </td>";
                            echo "</tr>";
                        }
                    } else {
                        // Styled Empty State
                        echo "<tr>
                                <td colspan='4' style='text-align:center; padding:50px;'>
                                    <div style='opacity:0.5;'>
                                        <i class='fa-regular fa-folder-open' style='font-size:3em; margin-bottom:10px;'></i>
                                        <p>No learning materials uploaded yet.</p>
                                    </div>
                                </td>
                              </tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>

    </div>

</body>
</html>