<?php
session_start();
// Adjust path if necessary
include '../db_connect.php'; 

if (!isset($_SESSION['admin_id'])) {
    header("Location: adminLogin.php");
    exit;
}

$admin_name = $_SESSION['admin_name'];
$msg = "";
$edit_mode = false;
$edit_data = ['id' => '', 'title' => '', 'body' => ''];

// --- 1. HANDLE DELETE ---
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    if(mysqli_query($conn, "DELETE FROM announcements WHERE id=$id")) {
        $msg = "<div class='alert success'><i class='fa-solid fa-check'></i> Announcement deleted.</div>";
    }
}

// --- 2. HANDLE EDIT FETCH ---
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $result = mysqli_query($conn, "SELECT * FROM announcements WHERE id=$id");
    if($row = mysqli_fetch_assoc($result)) {
        $edit_mode = true;
        $edit_data = $row;
    }
}

// --- 3. HANDLE SAVE (INSERT OR UPDATE) ---
if (isset($_POST['save'])) {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $body = mysqli_real_escape_string($conn, $_POST['body']);
    
    if (!empty($_POST['announcement_id'])) {
        // UPDATE Existing
        $id = intval($_POST['announcement_id']);
        $sql = "UPDATE announcements SET title='$title', body='$body' WHERE id=$id";
        if(mysqli_query($conn, $sql)) {
            $msg = "<div class='alert success'><i class='fa-solid fa-pen-to-square'></i> Announcement updated successfully.</div>";
            // Refresh to clear edit mode
            header("Refresh: 1; url=adminAnnouncements.php");
        }
    } else {
        // INSERT New
        // Note: We use 'Admin' as the teacher_name for system announcements
        $sql = "INSERT INTO announcements (teacher_name, title, body, date_posted) 
                VALUES ('Admin ($admin_name)', '$title', '$body', NOW())";
        if(mysqli_query($conn, $sql)) {
            $msg = "<div class='alert success'><i class='fa-solid fa-bullhorn'></i> Announcement posted successfully.</div>";
        }
    }
}

// --- 4. FETCH ALL ---
$q = mysqli_query($conn, "SELECT * FROM announcements ORDER BY date_posted DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Announcements | ZPPSU Admin</title>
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
    .main-content { flex: 1; padding: 30px 40px; overflow-y: auto; }
    
    .header-area { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
    .header-area h1 { font-size: 1.8em; color: #fff; font-weight: 600; }
    .header-area p { color: #ccc; font-size: 0.9em; }

    /* Alerts */
    .alert { padding: 15px; border-radius: 10px; margin-bottom: 20px; color: #fff; display: flex; gap: 10px; align-items: center; animation: fadeIn 0.5s ease; }
    .success { background: rgba(46, 204, 113, 0.2); border: 1px solid rgba(46, 204, 113, 0.4); }
    .error { background: rgba(231, 76, 60, 0.2); border: 1px solid rgba(231, 76, 60, 0.4); }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }

    /* Forms */
    .glass-card { background: var(--glass-bg); border: 1px solid var(--glass-border); border-radius: 20px; padding: 25px; margin-bottom: 30px; backdrop-filter: blur(10px); }
    .card-header { border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 15px; margin-bottom: 20px; }
    .card-header h3 { color: #fff; font-size: 1.2em; display: flex; align-items: center; gap: 10px; }

    .input-group { margin-bottom: 15px; }
    input, textarea { width: 100%; padding: 12px 15px; background: rgba(0,0,0,0.2); border: 1px solid rgba(255,255,255,0.2); border-radius: 10px; color: #fff; outline: none; transition: 0.3s; font-family: 'Poppins', sans-serif; }
    input:focus, textarea:focus { border-color: #fff; background: rgba(0,0,0,0.3); }

    .btn-save { background: #fff; color: var(--primary); padding: 10px 25px; border: none; border-radius: 10px; font-weight: 700; cursor: pointer; transition: 0.3s; }
    .btn-save:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.3); }
    
    .btn-cancel { background: transparent; color: #ccc; padding: 10px 20px; border: 1px solid #666; border-radius: 10px; text-decoration: none; font-size: 0.9em; margin-right: 10px; }
    .btn-cancel:hover { background: rgba(255,255,255,0.1); color: #fff; }

    /* Table */
    .table-responsive { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; color: #fff; font-size: 0.9em; }
    th { text-align: left; padding: 15px; background: rgba(255,255,255,0.1); font-weight: 600; color: #ddd; }
    td { padding: 15px; border-bottom: 1px solid rgba(255,255,255,0.05); vertical-align: top; }
    tr:last-child td { border-bottom: none; }
    tr:hover { background: rgba(255,255,255,0.05); }

    .action-btn { width: 32px; height: 32px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; text-decoration: none; transition: 0.3s; margin-right: 5px; }
    .btn-edit { background: rgba(33, 150, 243, 0.2); color: #64b5f6; }
    .btn-edit:hover { background: #2196f3; color: #fff; }
    .btn-delete { background: rgba(244, 67, 54, 0.2); color: #e57373; }
    .btn-delete:hover { background: #e74c3c; color: #fff; }

    .search-box { display: flex; align-items: center; background: rgba(255,255,255,0.1); padding: 0 15px; border-radius: 20px; border: 1px solid rgba(255,255,255,0.2); width: 250px; }
    .search-box input { border: none; background: transparent; padding: 10px; padding-left: 5px; }
    .search-box i { position: static; color: #fff; }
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
            <a href="adminAnnouncements.php" class="active"><i class="fa-solid fa-bullhorn"></i> Announcements</a>
            <a href="adminLogs.php"><i class="fa-solid fa-clock-rotate-left"></i> System Logs</a>
        </div>
        <form action="logout.php" method="POST">
            <button type="submit" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> Logout</button>
        </form>
    </div>

    <div class="main-content">
        <div class="header-area">
            <div>
                <h1>Manage Announcements</h1>
                <p>Broadcast system-wide news and updates.</p>
            </div>
            <div class="search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="searchInput" onkeyup="filterTable()" placeholder="Search posts...">
            </div>
        </div>

        <?php echo $msg; ?>

        <div class="glass-card">
            <div class="card-header">
                <h3>
                    <?php if($edit_mode): ?>
                        <i class="fa-solid fa-pen-to-square"></i> Edit Announcement
                    <?php else: ?>
                        <i class="fa-solid fa-plus-circle"></i> Create Announcement
                    <?php endif; ?>
                </h3>
            </div>
            <form method="POST">
                <input type="hidden" name="announcement_id" value="<?= htmlspecialchars($edit_data['id']) ?>">
                
                <div class="input-group">
                    <input type="text" name="title" placeholder="Title (e.g. System Maintenance)" value="<?= htmlspecialchars($edit_data['title']) ?>" required>
                </div>
                
                <div class="input-group">
                    <textarea name="body" rows="3" placeholder="Enter announcement content here..." required><?= htmlspecialchars($edit_data['body']) ?></textarea>
                </div>

                <div style="text-align: right;">
                    <?php if($edit_mode): ?>
                        <a href="adminAnnouncements.php" class="btn-cancel">Cancel</a>
                        <button type="submit" name="save" class="btn-save">Update Post</button>
                    <?php else: ?>
                        <button type="submit" name="save" class="btn-save">Post Announcement</button>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="glass-card">
            <div class="card-header">
                <h3><i class="fa-solid fa-list"></i> Posted Announcements</h3>
            </div>
            <div class="table-responsive">
                <table id="announcementTable">
                    <thead>
                        <tr>
                            <th style="width: 25%;">Title</th>
                            <th>Content Preview</th>
                            <th>Posted By</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($q) > 0): ?>
                            <?php while ($a = mysqli_fetch_assoc($q)): ?>
                            <tr>
                                <td style="font-weight:bold; color:#FFD700;"><?= htmlspecialchars($a['title']) ?></td>
                                <td style="color:#ddd;">
                                    <?php 
                                        $body = htmlspecialchars($a['body'] ?? $a['message'] ?? ''); 
                                        echo (strlen($body) > 60) ? substr($body, 0, 60) . '...' : $body;
                                    ?>
                                </td>
                                <td><i class="fa-solid fa-shield-cat" style="font-size:0.8em; margin-right:5px;"></i> <?= htmlspecialchars($a['teacher_name']) ?></td>
                                <td style="color:#ccc; font-size:0.85em;"><?= date('M d, Y', strtotime($a['date_posted'])) ?></td>
                                <td>
                                    <a href="?edit=<?= $a['id'] ?>" class="action-btn btn-edit"><i class="fa-solid fa-pen"></i></a>
                                    <a href="?delete=<?= $a['id'] ?>" class="action-btn btn-delete" onclick="return confirm('Delete this announcement?')"><i class="fa-solid fa-trash"></i></a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" style="text-align:center; padding:30px; color:#aaa;">No announcements found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

<script>
    function filterTable() {
        const input = document.getElementById("searchInput");
        const filter = input.value.toUpperCase();
        const table = document.getElementById("announcementTable");
        const tr = table.getElementsByTagName("tr");

        for (let i = 1; i < tr.length; i++) {
            let tdTitle = tr[i].getElementsByTagName("td")[0];
            let tdBody = tr[i].getElementsByTagName("td")[1];
            
            if (tdTitle || tdBody) {
                let txtValueTitle = tdTitle.textContent || tdTitle.innerText;
                let txtValueBody = tdBody.textContent || tdBody.innerText;
                
                if (txtValueTitle.toUpperCase().indexOf(filter) > -1 || txtValueBody.toUpperCase().indexOf(filter) > -1) {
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