<?php
session_start();
include 'db_connect.php';

// Prevent unwanted output
ob_start();

$error_msg = "";
$success_msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Capture Separated Names
    $first_name = trim(mysqli_real_escape_string($conn, $_POST['first_name']));
    $middle_initial = trim(mysqli_real_escape_string($conn, $_POST['middle_initial']));
    $last_name = trim(mysqli_real_escape_string($conn, $_POST['last_name']));

    // 2. Concatenate (Format: Last, First M.)
    // This ensures sorting by Last Name is easy in your database
    $full_name = $last_name . ", " . $first_name . " " . $middle_initial . ".";

    $student_id = trim(mysqli_real_escape_string($conn, $_POST['student_id']));
    $password = mysqli_real_escape_string($conn, $_POST['password']);
    $pin = trim(mysqli_real_escape_string($conn, $_POST['pin']));
    $course = mysqli_real_escape_string($conn, $_POST['course']);
    $year_level = mysqli_real_escape_string($conn, $_POST['year_level']);

    // Check if Student ID already exists
    $check_query = "SELECT * FROM students WHERE student_id='$student_id'";
    $check_result = mysqli_query($conn, $check_query);

    if (mysqli_num_rows($check_result) > 0) {
        $error_msg = "Student ID $student_id is already registered.";
    } else {
        // Insert new student
        // Note: Password is NOT hashed in your original code. 
        // If you want security, change '$password' to password_hash($password, PASSWORD_DEFAULT)
        $insert_query = "INSERT INTO students (student_id, full_name, password, pin, course, year_level)
                         VALUES ('$student_id', '$full_name', '$password', '$pin', '$course', '$year_level')";

        if (mysqli_query($conn, $insert_query)) {
            $success_msg = "Registration Successful! Redirecting...";
            header("refresh:2;url=index.php"); // Auto-redirect after 2 seconds
        } else {
            $error_msg = "Database Error: " . mysqli_error($conn);
        }
    }
}
ob_end_flush();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ZPPSU | Student Registration</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    :root {
        --primary: #800000;
        --glass-bg: rgba(255, 255, 255, 0.1);
        --glass-border: rgba(255, 255, 255, 0.2);
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: 'Poppins', sans-serif;
    }

    body {
        min-height: 100vh;
        width: 100%;
        background: #1a1a1a;
        display: flex;
        justify-content: center;
        align-items: center;
        position: relative;
        padding: 40px 0; /* Vertical breathing room */
    }

    /* Background Animation */
    body::before {
        content: "";
        position: absolute;
        inset: 0;
        background: 
            linear-gradient(135deg, rgba(128, 0, 0, 0.85), rgba(0, 0, 0, 0.9)),
            url('trade.jpg');
        background-size: cover;
        background-position: center;
        filter: blur(4px);
        z-index: 0;
        position: fixed;
    }

    .wrapper {
        position: relative;
        z-index: 2;
        width: 100%;
        display: flex;
        justify-content: center;
    }

    .register-container {
        width: 100%;
        max-width: 500px; /* Wider for better layout */
        background: var(--glass-bg);
        border: 1px solid var(--glass-border);
        border-top: 1px solid rgba(255,255,255,0.4);
        border-left: 1px solid rgba(255,255,255,0.4);
        border-radius: 16px;
        backdrop-filter: blur(15px);
        -webkit-backdrop-filter: blur(15px);
        padding: 40px 35px;
        text-align: center;
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.5);
        animation: fadeUp 0.8s ease-out;
    }

    @keyframes fadeUp {
        from { opacity: 0; transform: translateY(30px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .logo {
        width: 90px;
        height: 90px;
        border-radius: 50%;
        object-fit: cover;
        margin-bottom: 15px;
        border: 3px solid rgba(255,255,255,0.8);
        background-color: #fff;
    }

    h2 {
        color: #fff;
        font-size: 1.5em;
        margin-bottom: 5px;
        font-weight: 600;
    }

    .subtitle {
        color: #e0e0e0;
        font-size: 0.85em;
        margin-bottom: 25px;
        opacity: 0.9;
    }

    /* Alerts */
    .alert {
        padding: 12px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-size: 0.85em;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }
    .alert-error {
        background: rgba(220, 53, 69, 0.85);
        border: 1px solid #f5c6cb;
        color: #fff;
    }
    .alert-success {
        background: rgba(40, 167, 69, 0.85);
        border: 1px solid #c3e6cb;
        color: #fff;
    }

    /* Layout Utilities */
    .row { display: flex; gap: 10px; }
    .col-grow { flex: 2; }
    .col-fixed { flex: 1; }
    .col-half { flex: 1; }

    .input-group {
        margin-bottom: 15px;
        text-align: left;
    }

    .input-group label {
        display: block;
        margin-bottom: 5px;
        font-size: 0.8em;
        color: #ddd;
        font-weight: 500;
        margin-left: 5px;
    }

    .input-wrapper {
        position: relative;
    }

    .input-wrapper i.icon {
        position: absolute;
        left: 15px;
        top: 50%;
        transform: translateY(-50%);
        color: #ddd;
        font-size: 0.9em;
    }

    .toggle-password {
        position: absolute;
        right: 15px;
        top: 50%;
        transform: translateY(-50%);
        cursor: pointer;
        color: #ddd;
        font-size: 0.9em;
    }

    /* Inputs & Selects */
    .input-group input, .input-group select {
        width: 100%;
        padding: 11px 40px 11px 35px;
        background: rgba(255, 255, 255, 0.1);
        border: 1px solid rgba(255, 255, 255, 0.2);
        border-radius: 30px;
        color: #fff;
        outline: none;
        transition: 0.3s;
        font-size: 0.9em;
        appearance: none; /* Remove default arrow for select */
    }

    /* Specific padding for select since we add a custom arrow later if needed, 
       but here we rely on standard look modified slightly */
    .input-group select {
        cursor: pointer;
    }
    
    /* Dropdown options - must be dark to be readable */
    .input-group select option {
        background-color: #333;
        color: #fff;
    }

    .input-group input:focus, .input-group select:focus {
        background: rgba(255, 255, 255, 0.2);
        border-color: #fff;
        box-shadow: 0 0 10px rgba(255, 255, 255, 0.2);
    }

    .btn {
        width: 100%;
        background: #fff;
        color: var(--primary);
        font-weight: 600;
        border: none;
        padding: 12px;
        border-radius: 30px;
        cursor: pointer;
        transition: all 0.3s ease;
        margin-top: 10px;
        margin-bottom: 10px;
        text-transform: uppercase;
        font-size: 0.85em;
        letter-spacing: 1px;
    }

    .btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.3);
    }

    .link {
        color: #fff;
        font-size: 0.85em;
        text-decoration: none;
        opacity: 0.8;
        display: inline-block;
        margin-top: 10px;
    }
    .link:hover {
        opacity: 1;
        text-decoration: underline;
    }

    .footer {
        margin-top: 25px;
        font-size: 0.7em;
        color: rgba(255,255,255,0.5);
    }
</style>
</head>
<body>

    <div class="wrapper">
        <div class="register-container">
            <img src="logo.jpg" alt="ZPPSU Logo" class="logo">
            <h2>Student Portal</h2>
            <p class="subtitle">Create your account</p>

            <?php if(!empty($error_msg)): ?>
                <div class="alert alert-error">
                    <i class="fa-solid fa-circle-exclamation"></i> <?php echo $error_msg; ?>
                </div>
            <?php endif; ?>
            
            <?php if(!empty($success_msg)): ?>
                <div class="alert alert-success">
                    <i class="fa-solid fa-check-circle"></i> <?php echo $success_msg; ?>
                </div>
            <?php endif; ?>

            <form action="studentRegister.php" method="POST">
                
                <div class="input-group">
                    <label>Student ID</label>
                    <div class="input-wrapper">
                        <input type="text" name="student_id" placeholder="e.g. 2023-0001" required>
                        <i class="fa-solid fa-id-card icon"></i>
                    </div>
                </div>

                <div class="row">
                    <div class="input-group col-grow">
                        <label>First Name</label>
                        <div class="input-wrapper">
                            <input type="text" name="first_name" placeholder="First Name" required>
                            <i class="fa-solid fa-user icon"></i>
                        </div>
                    </div>
                    <div class="input-group col-fixed">
                        <label>M.I.</label>
                        <div class="input-wrapper">
                            <input type="text" name="middle_initial" maxlength="2" placeholder="M.">
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <label>Last Name</label>
                    <div class="input-wrapper">
                        <input type="text" name="last_name" placeholder="Last Name" required>
                        <i class="fa-solid fa-user-tag icon"></i>
                    </div>
                </div>

                <div class="row">
                    <div class="input-group col-grow">
                        <label>Course</label>
                        <div class="input-wrapper">
                            <select name="course" required>
                                <option value="" disabled selected>Select Course</option>
                                <option value="BSIT">BSIT</option>
                                <option value="BSCpE">BSCpE</option>
                                <option value="BEEd">BEEd</option>
                                <option value="BSEd">BSEd</option>
                                <option value="BSBA">BSBA</option>
                            </select>
                            <i class="fa-solid fa-graduation-cap icon"></i>
                        </div>
                    </div>
                    <div class="input-group col-fixed">
                        <label>Year</label>
                        <div class="input-wrapper">
                            <select name="year_level" required>
                                <option value="" disabled selected>Year</option>
                                <option value="1st Year">1st</option>
                                <option value="2nd Year">2nd</option>
                                <option value="3rd Year">3rd</option>
                                <option value="4th Year">4th</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <label>Password</label>
                    <div class="input-wrapper">
                        <input type="password" id="reg_pass" name="password" required>
                        <i class="fa-solid fa-lock icon"></i>
                        <i class="fa-solid fa-eye toggle-password" onclick="togglePassword('reg_pass', this)"></i>
                    </div>
                </div>

                <div class="input-group">
                    <label>Security PIN</label>
                    <div class="input-wrapper">
                        <input type="password" name="pin" placeholder="4-6 digit PIN" maxlength="6" required>
                        <i class="fa-solid fa-key icon"></i>
                    </div>
                </div>

                <button type="submit" class="btn">Register</button>
            </form>

            <a href="index.php" class="link">
                <i class="fa-solid fa-arrow-left"></i> Back to Student Login
            </a>
            
            <p class="footer">© 2025 Zamboanga Peninsula Polytechnic State University</p>
        </div>
    </div>

<script>
    function togglePassword(inputId, icon) {
        const input = document.getElementById(inputId);
        if (input.type === "password") {
            input.type = "text";
            icon.classList.remove("fa-eye");
            icon.classList.add("fa-eye-slash");
        } else {
            input.type = "password";
            icon.classList.remove("fa-eye-slash");
            icon.classList.add("fa-eye");
        }
    }
</script>

</body>
</html>