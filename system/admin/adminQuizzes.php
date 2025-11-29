<?php
session_start();
// Adjust path if necessary
include '../db_connect.php'; 

// Security Check
if (!isset($_SESSION['admin_id'])) {
    header("Location: adminLogin.php");
    exit;
}

$msg = "";

// --- DELETE QUIZ ---
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    // Optional: Delete associated questions/scores first if FK constraints exist, 
    // or rely on ON DELETE CASCADE in your DB.
    if(mysqli_query($conn, "DELETE FROM quizzes WHERE id=$id")) {
        $msg = "<div class='alert success'><i class='fa-solid fa-check'></i> Quiz deleted successfully.</div>";
    } else {
        $msg = "<div class='alert error'><i class='fa-solid fa-triangle-exclamation'></i> Error deleting quiz.</div>";
    }
}

// --- UPDATE QUIZ ---
if (isset($_POST['update_quiz'])) {
    $id = intval($_POST['quiz_id']);
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);

    $sql = "UPDATE quizzes SET title='$title', description='$description' WHERE id=$id";
    
    if(mysqli_query($conn, $sql)) {
        $msg = "<div class='alert success'><i class='fa-solid fa-pen-to-square'></i> Quiz updated successfully.</div>";
    } else {
        $msg = "<div class='alert error'><i class='fa-solid fa-triangle-exclamation'></i> Update failed: " . mysqli_error($conn) . "</div>";
    }
}

// --- FETCH QUIZZES ---
$q = mysqli_query($conn, "
    SELECT quizzes.*, teachers.full_name AS teacher 
    FROM quizzes 
    LEFT JOIN teachers ON quizzes.teacher_id = teachers.id
    ORDER BY quizzes.date_created DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Quizzes | ZPPSU Admin</title>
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

    /* Alerts */
    .alert { padding: 15px; border-radius: 10px; margin-bottom: 20px; color: #fff; display: flex; gap: 10px; align-items: center; animation: fadeIn 0.5s ease; }
    .success { background: rgba(46, 204, 113, 0.2); border: 1px solid rgba(46, 204, 113, 0.4); }
    .error { background: rgba(231, 76, 60, 0.2); border: 1px solid rgba(231, 76, 60, 0.4); }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }

    /* Search Bar */
    .search-box {
        background: var(--glass-bg); border: 1px solid var(--glass-border);
        padding: 8px 15px; border-radius: 20px; display: flex; align-items: center; gap: 10px; color: #fff;
    }
    .search-box input { background: transparent; border: none; outline: none; color: #fff; }
    .search-box input::placeholder { color: rgba(255,255,255,0.5); }

    /* ===== GLASS TABLE ===== */
    .glass-card {
        background: var(--glass-bg); border: 1px solid var(--glass-border);
        border-radius: 20px; padding: 5px; backdrop-filter: blur(10px);
        overflow-x: auto; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
    }
    
    table { width: 100%; border-collapse: collapse; color: #fff; font-size: 0.95em; }
    thead { background: rgba(0, 0, 0, 0.2); border-bottom: 1px solid rgba(255,255,255,0.1); }
    th { padding: 18px 20px; text-align: left; font-weight: 600; color: #e0e0e0; font-size: 0.9em; text-transform: uppercase; }
    td { padding: 15px 20px; border-bottom: 1px solid rgba(255,255,255,0.05); font-size: 0.95em; vertical-align: middle; }
    tr:last-child td { border-bottom: none; }
    tr:hover { background: rgba(255,255,255,0.05); }

    .action-btn {
        width: 32px; height: 32px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center;
        text-decoration: none; transition: 0.3s; margin-right: 5px; cursor: pointer; border: none;
    }
    .btn-edit { background: rgba(33, 150, 243, 0.2); color: #64b5f6; }
    .btn-edit:hover { background: #2196f3; color: #fff; }
    .btn-delete { background: rgba(244, 67, 54, 0.2); color: #e57373; }
    .btn-delete:hover { background: #e74c3c; color: #fff; }

    .quiz-icon {
        width: 35px; height: 35px; background: rgba(255, 193, 7, 0.2); color: #ffc107;
        border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; margin-right: 10px;
    }

    /* ===== MODAL ===== */
    .modal {
        display: none; position: fixed; z-index: 100; left: 0; top: 0; width: 100%; height: 100%;
        background-color: rgba(0,0,0,0.7); backdrop-filter: blur(5px);
        align-items: center; justify-content: center;
    }
    .modal-content {
        background: #1f1f1f; border: 1px solid #333;
        border-radius: 15px; width: 90%; max-width: 450px;
        padding: 25px; color: #fff; box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        animation: zoomIn 0.3s ease;
    }
    @keyframes zoomIn { from { transform: scale(0.8); opacity: 0; } to { transform: scale(1); opacity: 1; } }

    .modal-header h2 { font-size: 1.3em; margin-bottom: 20px; color: #fff; border-bottom: 1px solid #333; padding-bottom: 10px; }
    
    .input-group label { display: block; font-size: 0.85em; color: #ccc; margin-bottom: 5px; }
    .input-group input, .input-group textarea { 
        width: 100%; padding: 10px; margin-bottom: 15px; 
        background: #2b2b2b; border: 1px solid #444; color: #fff; border-radius: 8px; outline: none;
    }
    .input-group input:focus, .input-group textarea:focus { border-color: #888; }

    .modal-footer { display: flex; justify-content: flex-end; gap: 10px; margin-top: 10px; }
    
    .btn-save { background: #fff; color: #800000; padding: 8px 20px; border-radius: 8px; border: none; cursor: pointer; font-weight: 600; }
    .btn-cancel { background: transparent; color: #ccc; padding: 8px 15px; border-radius: 8px; border: 1px solid #444; cursor: pointer; }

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
            <a href="adminQuizzes.php" class="active"><i class="fa-solid fa-file-circle-question"></i> Quizzes</a>
            <a href="adminAnnouncements.php"><i class="fa-solid fa-bullhorn"></i> Announcements</a>
            <a href="adminLogs.php"><i class="fa-solid fa-clock-rotate-left"></i> System Logs</a>
        </div>
        <form action="logout.php" method="POST">
            <button type="submit" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> Logout</button>
        </form>
    </div>

    <div class="main-content">
        <div class="header-area">
            <div>
                <h1>Manage Quizzes</h1>
                <p>Edit details or delete quizzes.</p>
            </div>
            
            <div class="search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="searchInput" onkeyup="filterTable()" placeholder="Search quizzes...">
            </div>
        </div>

        <?php echo $msg; ?>

        <div class="glass-card">
            <table id="quizTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Quiz Details</th>
                        <th>Created By</th>
                        <th>Date Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($q) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($q)): ?>
                        <tr>
                            <td style="color:#aaa;">#<?= $row['id'] ?></td>
                            <td>
                                <div style="display:flex; align-items:center;">
                                    <div class="quiz-icon"><i class="fa-solid fa-file-signature"></i></div>
                                    <div>
                                        <strong><?= htmlspecialchars($row['title']) ?></strong><br>
                                        <small style="color:#ccc; font-size:0.85em;"><?= htmlspecialchars($row['description'] ?? '') ?></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <i class="fa-solid fa-user-tie" style="margin-right:5px; opacity:0.5;"></i>
                                <?= htmlspecialchars($row['teacher'] ?? 'Unknown') ?>
                            </td>
                            <td style="color:#ccc;">
                                <?= date("M d, Y", strtotime($row['date_created'])) ?>
                            </td>
                            <td>
                                <button class="action-btn btn-edit" onclick="openEditModal(
                                    '<?= $row['id'] ?>', 
                                    '<?= htmlspecialchars(addslashes($row['title'])) ?>', 
                                    '<?= htmlspecialchars(addslashes($row['description'] ?? '')) ?>'
                                )">
                                    <i class="fa-solid fa-pen"></i>
                                </button>

                                <a href="?delete=<?= $row['id'] ?>" class="action-btn btn-delete" onclick="return confirm('Are you sure you want to delete this quiz? This will also delete all associated questions and student scores.');">
                                    <i class="fa-solid fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align:center; padding:40px; color:#aaa;">No quizzes found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Edit Quiz Details</h2>
            </div>
            <form method="POST">
                <input type="hidden" name="quiz_id" id="edit_id">
                
                <div class="input-group">
                    <label>Quiz Title</label>
                    <input type="text" name="title" id="edit_title" required>
                </div>

                <div class="input-group">
                    <label>Description</label>
                    <textarea name="description" id="edit_desc" rows="3"></textarea>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeEditModal()">Cancel</button>
                    <button type="submit" name="update_quiz" class="btn-save">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

<script>
    // Search Function
    function filterTable() {
        const input = document.getElementById("searchInput");
        const filter = input.value.toUpperCase();
        const table = document.getElementById("quizTable");
        const tr = table.getElementsByTagName("tr");

        for (let i = 1; i < tr.length; i++) {
            let tdTitle = tr[i].getElementsByTagName("td")[1];
            let tdTeacher = tr[i].getElementsByTagName("td")[2];
            
            if (tdTitle || tdTeacher) {
                let txtValueTitle = tdTitle.textContent || tdTitle.innerText;
                let txtValueTeacher = tdTeacher.textContent || tdTeacher.innerText;
                
                if (txtValueTitle.toUpperCase().indexOf(filter) > -1 || txtValueTeacher.toUpperCase().indexOf(filter) > -1) {
                    tr[i].style.display = "";
                } else {
                    tr[i].style.display = "none";
                }
            }       
        }
    }

    // Modal Logic
    function openEditModal(id, title, desc) {
        document.getElementById('editModal').style.display = 'flex';
        document.getElementById('edit_id').value = id;
        document.getElementById('edit_title').value = title;
        document.getElementById('edit_desc').value = desc;
    }

    function closeEditModal() {
        document.getElementById('editModal').style.display = 'none';
    }

    window.onclick = function(event) {
        const modal = document.getElementById('editModal');
        if (event.target == modal) {
            modal.style.display = "none";
        }
    }
</script>

</body>
</html>