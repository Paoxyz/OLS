<?php
session_start();
// Adjust path if necessary
include '../db_connect.php'; 

if (!isset($_SESSION['admin_id'])) {
    header("Location: adminLogin.php");
    exit;
}

$msg = "";

// --- DELETE TEACHER ---
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    if(mysqli_query($conn, "DELETE FROM teachers WHERE id=$id")) {
        $msg = "<div class='alert success'><i class='fa-solid fa-check'></i> Teacher deleted successfully.</div>";
    } else {
        $msg = "<div class='alert error'><i class='fa-solid fa-triangle-exclamation'></i> Error deleting teacher.</div>";
    }
}

// --- ADD TEACHER ---
if (isset($_POST['add'])) {
    $full = mysqli_real_escape_string($conn, $_POST['full_name']);
    $user = mysqli_real_escape_string($conn, $_POST['username']);
    $pass = $_POST['password']; // In real app, use password_hash($pass, PASSWORD_DEFAULT);
    $pin  = mysqli_real_escape_string($conn, $_POST['pin']);
    $dept = mysqli_real_escape_string($conn, $_POST['department']);

    // Check for duplicate username
    $check = mysqli_query($conn, "SELECT id FROM teachers WHERE username='$user'");
    if(mysqli_num_rows($check) > 0) {
        $msg = "<div class='alert error'><i class='fa-solid fa-circle-xmark'></i> Username already exists.</div>";
    } else {
        $sql = "INSERT INTO teachers (full_name, username, password, pin, department)
                VALUES ('$full', '$user', '$pass', '$pin', '$dept')";
        
        if(mysqli_query($conn, $sql)) {
            $msg = "<div class='alert success'><i class='fa-solid fa-user-plus'></i> Teacher added successfully.</div>";
        } else {
            $msg = "<div class='alert error'><i class='fa-solid fa-triangle-exclamation'></i> Error: " . mysqli_error($conn) . "</div>";
        }
    }
}

// --- UPDATE TEACHER ---
if (isset($_POST['update_teacher'])) {
    $id = intval($_POST['teacher_id']);
    $full = mysqli_real_escape_string($conn, $_POST['full_name']);
    $user = mysqli_real_escape_string($conn, $_POST['username']);
    $dept = mysqli_real_escape_string($conn, $_POST['department']);
    
    // Optional: Only update password/pin if provided, for simplicity we'll just update basic info here
    // To update password/pin, you'd check if $_POST['password'] is not empty.

    $sql = "UPDATE teachers SET full_name='$full', username='$user', department='$dept' WHERE id=$id";
    
    if(mysqli_query($conn, $sql)) {
        $msg = "<div class='alert success'><i class='fa-solid fa-pen-to-square'></i> Teacher updated successfully.</div>";
    } else {
        $msg = "<div class='alert error'><i class='fa-solid fa-triangle-exclamation'></i> Update failed: " . mysqli_error($conn) . "</div>";
    }
}

// FETCH TEACHERS
$q = mysqli_query($conn, "SELECT * FROM teachers ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Teachers | ZPPSU Admin</title>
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

    /* ===== FORMS & CARDS ===== */
    .glass-card {
        background: var(--glass-bg); border: 1px solid var(--glass-border);
        border-radius: 20px; padding: 25px; margin-bottom: 30px;
        backdrop-filter: blur(10px);
    }
    .card-header {
        border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 15px; margin-bottom: 20px;
    }
    .card-header h3 { color: #fff; font-size: 1.2em; display: flex; align-items: center; gap: 10px; }

    .form-grid {
        display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;
    }

    .input-wrapper { position: relative; margin-bottom: 15px; }
    .input-wrapper i { position: absolute; left: 15px; top: 14px; color: #aaa; }
    
    input, select {
        width: 100%; padding: 12px 15px 12px 40px; 
        background: rgba(0,0,0,0.2); border: 1px solid rgba(255,255,255,0.2);
        border-radius: 10px; color: #fff; outline: none; transition: 0.3s;
    }
    input:focus { border-color: #fff; background: rgba(0,0,0,0.3); }

    .btn-add {
        background: #fff; color: var(--primary); padding: 12px 25px; border: none;
        border-radius: 10px; font-weight: 700; cursor: pointer; transition: 0.3s;
        margin-top: 10px; width: 100%;
    }
    .btn-add:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.3); }

    /* ===== TABLE ===== */
    .table-responsive { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; color: #fff; font-size: 0.95em; }
    th { text-align: left; padding: 15px; background: rgba(255,255,255,0.1); font-weight: 600; color: #ddd; }
    td { padding: 15px; border-bottom: 1px solid rgba(255,255,255,0.05); vertical-align: middle; }
    tr:last-child td { border-bottom: none; }
    tr:hover { background: rgba(255,255,255,0.05); }

    .avatar-icon {
        width: 35px; height: 35px; background: rgba(255,255,255,0.1); border-radius: 50%;
        display: inline-flex; align-items: center; justify-content: center; margin-right: 10px;
    }

    /* Action Buttons */
    .btn-action {
        width: 32px; height: 32px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center;
        text-decoration: none; transition: 0.3s; margin-right: 5px; cursor: pointer; border: none;
    }
    .btn-edit { background: rgba(33, 150, 243, 0.2); color: #64b5f6; }
    .btn-edit:hover { background: #2196f3; color: #fff; }
    .btn-delete { background: rgba(244, 67, 54, 0.2); color: #e74c3c; }
    .btn-delete:hover { background: #e74c3c; color: #fff; }

    .search-box {
        display: flex; align-items: center; background: rgba(255,255,255,0.1);
        padding: 0 15px; border-radius: 20px; border: 1px solid rgba(255,255,255,0.2);
        width: 250px;
    }
    .search-box input { border: none; background: transparent; padding: 10px; padding-left: 5px; }
    .search-box i { position: static; color: #fff; }

    /* ===== MODAL ===== */
    .modal {
        display: none; position: fixed; z-index: 100; left: 0; top: 0; width: 100%; height: 100%;
        background-color: rgba(0,0,0,0.7); backdrop-filter: blur(5px);
        align-items: center; justify-content: center;
    }
    .modal-content {
        background: #1f1f1f; border: 1px solid #333;
        border-radius: 15px; width: 90%; max-width: 400px;
        padding: 25px; color: #fff; box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        animation: zoomIn 0.3s ease;
    }
    @keyframes zoomIn { from { transform: scale(0.8); opacity: 0; } to { transform: scale(1); opacity: 1; } }

    .modal-header h2 { font-size: 1.3em; margin-bottom: 20px; color: #fff; border-bottom: 1px solid #333; padding-bottom: 10px; }
    
    .input-group label { display: block; font-size: 0.85em; color: #ccc; margin-bottom: 5px; }
    .input-group input { width: 100%; padding: 10px; margin-bottom: 15px; background: #2b2b2b; border: 1px solid #444; color: #fff; border-radius: 8px; outline: none; }
    .input-group input:focus { border-color: #888; }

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
            <a href="adminTeachers.php" class="active"><i class="fa-solid fa-chalkboard-user"></i> Teachers</a>
            <a href="adminStudents.php"><i class="fa-solid fa-user-graduate"></i> Students</a>
            <a href="adminQuizzes.php"><i class="fa-solid fa-file-circle-question"></i> Quizzes</a>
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
                <h1>Manage Teachers</h1>
                <p>Add and manage faculty accounts.</p>
            </div>
            
            <div class="search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="searchInput" onkeyup="filterTable()" placeholder="Search teachers...">
            </div>
        </div>

        <?php echo $msg; ?>

        <div class="glass-card">
            <div class="card-header">
                <h3><i class="fa-solid fa-user-plus"></i> Add New Faculty</h3>
            </div>
            <form method="POST">
                <div class="form-grid">
                    <div class="input-wrapper">
                        <i class="fa-solid fa-user"></i>
                        <input type="text" name="full_name" placeholder="Full Name" required>
                    </div>
                    <div class="input-wrapper">
                        <i class="fa-solid fa-id-badge"></i>
                        <input type="text" name="username" placeholder="Username" required>
                    </div>
                    <div class="input-wrapper">
                        <i class="fa-solid fa-lock"></i>
                        <input type="password" name="password" placeholder="Password" required>
                    </div>
                    <div class="input-wrapper">
                        <i class="fa-solid fa-key"></i>
                        <input type="text" name="pin" placeholder="Security PIN" required>
                    </div>
                    <div class="input-wrapper">
                        <i class="fa-solid fa-building"></i>
                        <input type="text" name="department" placeholder="Department (e.g. CCS)" required>
                    </div>
                    <div>
                        <button type="submit" name="add" class="btn-add">Create Account</button>
                    </div>
                </div>
            </form>
        </div>

        <div class="glass-card">
            <div class="card-header">
                <h3><i class="fa-solid fa-list"></i> Faculty List</h3>
            </div>
            <div class="table-responsive">
                <table id="teacherTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Teacher Name</th>
                            <th>Username</th>
                            <th>Department</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($t = mysqli_fetch_assoc($q)): ?>
                        <tr>
                            <td style="color:#aaa;">#<?= $t['id'] ?></td>
                            <td>
                                <div style="display:flex; align-items:center;">
                                    <div class="avatar-icon">
                                        <?= strtoupper(substr($t['full_name'], 0, 2)) ?>
                                    </div>
                                    <?= htmlspecialchars($t['full_name']) ?>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($t['username']) ?></td>
                            <td><span style="background:rgba(255,255,255,0.1); padding:4px 8px; border-radius:5px; font-size:0.8em;"><?= htmlspecialchars($t['department']) ?></span></td>
                            <td>
                                <button class="btn-action btn-edit" onclick="openEditModal(
                                    '<?= $t['id'] ?>', 
                                    '<?= htmlspecialchars(addslashes($t['full_name'])) ?>', 
                                    '<?= htmlspecialchars(addslashes($t['username'])) ?>', 
                                    '<?= htmlspecialchars(addslashes($t['department'])) ?>'
                                )">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                
                                <a href="?delete=<?= $t['id'] ?>" class="btn-action btn-delete" onclick="return confirm('Are you sure you want to delete this teacher? This action cannot be undone.');">
                                    <i class="fa-solid fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Edit Teacher Details</h2>
            </div>
            <form method="POST">
                <input type="hidden" name="teacher_id" id="edit_id">
                
                <div class="input-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" id="edit_name" required>
                </div>

                <div class="input-group">
                    <label>Username</label>
                    <input type="text" name="username" id="edit_user" required>
                </div>

                <div class="input-group">
                    <label>Department</label>
                    <input type="text" name="department" id="edit_dept" required>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeEditModal()">Cancel</button>
                    <button type="submit" name="update_teacher" class="btn-save">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

<script>
    // Search Function
    function filterTable() {
        const input = document.getElementById("searchInput");
        const filter = input.value.toUpperCase();
        const table = document.getElementById("teacherTable");
        const tr = table.getElementsByTagName("tr");

        for (let i = 1; i < tr.length; i++) {
            let tdName = tr[i].getElementsByTagName("td")[1];
            let tdDept = tr[i].getElementsByTagName("td")[3];
            
            if (tdName || tdDept) {
                let txtValueName = tdName.textContent || tdName.innerText;
                let txtValueDept = tdDept.textContent || tdDept.innerText;
                
                if (txtValueName.toUpperCase().indexOf(filter) > -1 || txtValueDept.toUpperCase().indexOf(filter) > -1) {
                    tr[i].style.display = "";
                } else {
                    tr[i].style.display = "none";
                }
            }       
        }
    }

    // Modal Logic
    function openEditModal(id, name, user, dept) {
        document.getElementById('editModal').style.display = 'flex';
        document.getElementById('edit_id').value = id;
        document.getElementById('edit_name').value = name;
        document.getElementById('edit_user').value = user;
        document.getElementById('edit_dept').value = dept;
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