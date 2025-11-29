<?php
session_start();
include '../db_connect.php'; 

// Security Check
if (!isset($_SESSION['admin_id'])) {
    header("Location: adminLogin.php");
    exit;
}

$admin_name = $_SESSION['admin_name'];

// Fetch Logs (Newest First)
$query = "SELECT * FROM logs ORDER BY timestamp DESC";
$result = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>System Logs | ZPPSU Admin</title>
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

    /* Search Bar */
    .search-box {
        background: var(--glass-bg); border: 1px solid var(--glass-border);
        padding: 8px 15px; border-radius: 20px; display: flex; align-items: center; gap: 10px; color: #fff;
    }
    .search-box input { background: transparent; border: none; outline: none; color: #fff; font-family: 'Poppins', sans-serif; }
    .search-box input::placeholder { color: rgba(255,255,255,0.5); }

    /* ===== GLASS TABLE ===== */
    .glass-card {
        background: var(--glass-bg); border: 1px solid var(--glass-border);
        border-radius: 20px; padding: 5px; backdrop-filter: blur(10px);
        overflow-x: auto; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
    }
    
    table { width: 100%; border-collapse: collapse; color: #fff; font-size: 0.9em; }
    thead { background: rgba(0, 0, 0, 0.2); border-bottom: 1px solid rgba(255,255,255,0.1); }
    th { padding: 18px 20px; text-align: left; font-weight: 600; color: #e0e0e0; font-size: 0.85em; text-transform: uppercase; letter-spacing: 1px; }
    td { padding: 15px 20px; border-bottom: 1px solid rgba(255,255,255,0.05); vertical-align: middle; }
    tr:last-child td { border-bottom: none; }
    tr:hover { background: rgba(255,255,255,0.05); }

    /* Log Specific Styles */
    .log-id { font-family: monospace; color: #aaa; }
    .timestamp { font-size: 0.85em; color: #FFD700; display: flex; align-items: center; gap: 6px; }
    .log-msg { line-height: 1.4; }

    .badge-icon {
        width: 30px; height: 30px; background: rgba(255,255,255,0.1); border-radius: 50%;
        display: inline-flex; align-items: center; justify-content: center; margin-right: 10px;
    }

</style>
</head>
<body>

    <div class="sidebar">
        <div class="brand">
            <img src="../logo.jpg" alt="Logo">
            <div>
                <h3>Admin Panel</h3>
                <span>ZPPSU OLS</span>
            </div>
        </div>
        <div class="nav-links">
            <a href="adminDashboard.php"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
            <a href="adminTeachers.php"><i class="fa-solid fa-chalkboard-user"></i> Teachers</a>
            <a href="adminStudents.php"><i class="fa-solid fa-user-graduate"></i> Students</a>
            <a href="adminQuizzes.php"><i class="fa-solid fa-file-circle-question"></i> Quizzes</a>
            <a href="adminAnnouncements.php"><i class="fa-solid fa-bullhorn"></i> Announcements</a>
            <a href="adminLogs.php" class="active"><i class="fa-solid fa-clock-rotate-left"></i> System Logs</a>
        </div>
        <form action="logout.php" method="POST">
            <button type="submit" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> Logout</button>
        </form>
    </div>

    <div class="main-content">
        <div class="header-area">
            <div>
                <h1>Audit Trails & Logs</h1>
                <p>Monitor system activities and events.</p>
            </div>
            
            <div class="search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="searchInput" onkeyup="filterTable()" placeholder="Search logs...">
            </div>
        </div>

        <div class="glass-card">
            <table id="logTable">
                <thead>
                    <tr>
                        <th style="width: 100px;">Log ID</th>
                        <th>Activity / Message</th>
                        <th style="width: 250px;">Timestamp</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && mysqli_num_rows($result) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($result)): 
                            // Determine Icon based on keyword
                            $msg = strtolower($row['log_message']);
                            $icon = "fa-info";
                            if(strpos($msg, 'login') !== false) $icon = "fa-right-to-bracket";
                            if(strpos($msg, 'delete') !== false) $icon = "fa-trash";
                            if(strpos($msg, 'add') !== false || strpos($msg, 'create') !== false) $icon = "fa-plus";
                            if(strpos($msg, 'error') !== false) $icon = "fa-triangle-exclamation";
                        ?>
                        <tr>
                            <td class="log-id">#<?= str_pad($row['id'], 5, '0', STR_PAD_LEFT); ?></td>
                            <td class="log-msg">
                                <div style="display:flex; align-items:center;">
                                    <div class="badge-icon"><i class="fa-solid <?= $icon ?>"></i></div>
                                    <?= htmlspecialchars($row['log_message']); ?>
                                </div>
                            </td>
                            <td>
                                <div class="timestamp">
                                    <i class="fa-regular fa-clock"></i>
                                    <?= date('M d, Y h:i:s A', strtotime($row['timestamp'])); ?>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" style="text-align:center; padding:40px; color:#aaa;">
                                <i class="fa-solid fa-box-open" style="font-size:2em; margin-bottom:10px;"></i>
                                <p>No system logs found.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<script>
    function filterTable() {
        const input = document.getElementById("searchInput");
        const filter = input.value.toUpperCase();
        const table = document.getElementById("logTable");
        const tr = table.getElementsByTagName("tr");

        for (let i = 1; i < tr.length; i++) {
            let tdMsg = tr[i].getElementsByTagName("td")[1];
            if (tdMsg) {
                let txtValue = tdMsg.textContent || tdMsg.innerText;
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