<?php
session_start();
include 'db_connect.php';

ob_start();

$error_msg = "";
$success_msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Capture Separated Names
    $first_name = trim(mysqli_real_escape_string($conn, $_POST['first_name']));
    $middle_initial = trim(mysqli_real_escape_string($conn, $_POST['middle_initial']));
    $last_name = trim(mysqli_real_escape_string($conn, $_POST['last_name']));

    // 2. Concatenate for the Database (Format: Last, First M.)
    // We combine them here so your existing 'full_name' column works without changes
    $full_name = $last_name . ", " . $first_name . " " . $middle_initial . ".";

    $username = trim(mysqli_real_escape_string($conn, $_POST['username']));
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $pin = trim(mysqli_real_escape_string($conn, $_POST['pin']));

    // Validations
    if ($password !== $confirm_password) {
        $error_msg = "Passwords do not match!";
    } else {
        // Check username
        $check_query = "SELECT * FROM teachers WHERE username='$username'";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            $error_msg = "Username already taken.";
        } else {
            // Hash and Insert
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $insert_query = "INSERT INTO teachers (full_name, username, password, pin) 
                             VALUES ('$full_name', '$username', '$hashed_password', '$pin')";
            
            if (mysqli_query($conn, $insert_query)) {
                $success_msg = "Account created! Redirecting...";
                header("refresh:2;url=teacherLogin.php"); // Auto redirect after 2s
            } else {
                $error_msg = "Database error: " . mysqli_error($conn);
            }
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
<title>ZPPSU | Teacher Registration</title>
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
        min-height: 100vh; /* changed to min-height for scrolling if needed */
        width: 100%;
        background: #1a1a1a;
        display: flex;
        justify-content: center;
        align-items: center;
        position: relative;
        padding: 20px 0; /* Add padding for vertical spacing */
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
        position: fixed; /* Fix bg during scroll */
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
        max-width: 450px; /* Slightly wider for the names */
        background: var(--glass-bg);
        border: 1px solid var(--glass-border);
        border-top: 1px solid rgba(255,255,255,0.4);
        border-left: 1px solid rgba(255,255,255,0.4);
        border-radius: 16px;
        backdrop-filter: blur(15px);
        -webkit-backdrop-filter: blur(15px);
        padding: 40px 30px;
        text-align: center;
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.5);
        animation: fadeUp 0.8s ease-out;
    }

    @keyframes fadeUp {
        from { opacity: 0; transform: translateY(30px); }
        to { opacity: 1; transform: translateY(0); }
    }

    h2 {
        color: #fff;
        font-size: 1.5em;
        font-weight: 600;
        margin-bottom: 5px;
    }

    .subtitle {
        color: #e0e0e0;
        font-size: 0.85em;
        margin-bottom: 25px;
        opacity: 0.8;
    }

    /* Alerts */
    .alert {
        padding: 10px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-size: 0.85em;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }
    .alert-error {
        background: rgba(220, 53, 69, 0.8);
        border: 1px solid #f5c6cb;
        color: #fff;
    }
    .alert-success {
        background: rgba(40, 167, 69, 0.8);
        border: 1px solid #c3e6cb;
        color: #fff;
    }

    /* Layout for Separated Names */
    .name-row {
        display: flex;
        gap: 10px;
    }
    .col-grow { flex: 2; } /* First name gets more space */
    .col-fixed { flex: 1; } /* MI gets less space */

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

    .input-group input {
        width: 100%;
        padding: 10px 40px 10px 35px; /* Compact padding */
        background: rgba(255, 255, 255, 0.1);
        border: 1px solid rgba(255, 255, 255, 0.2);
        border-radius: 30px;
        color: #fff;
        outline: none;
        transition: 0.3s;
        font-size: 0.9em;
    }

    .input-group input:focus {
        background: rgba(255, 255, 255, 0.2);
        border-color: #fff;
        box-shadow: 0 0 10px rgba(255, 255, 255, 0.2);
    }

    /* Password Match Indicator */
    input.match { border-color: #28a745 !important; }
    input.mismatch { border-color: #dc3545 !important; }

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

    .btn-secondary {
        background: transparent;
        border: 1px solid rgba(255,255,255,0.4);
        color: #fff;
        padding: 10px;
    }
    .btn-secondary:hover {
        background: rgba(255,255,255,0.1);
        border-color: #fff;
    }

    .footer {
        margin-top: 20px;
        font-size: 0.7em;
        color: rgba(255,255,255,0.5);
    }
</style>
</head>
<body>

    <div class="wrapper">
        <div class="register-container">
            <img src="logo.jpg" alt="Logo" class="logo" style="width:80px; height:80px; border-radius:50%;">
            <h2>Join the Faculty</h2>
            <p class="subtitle">Create your teacher account</p>

            <?php if(!empty($error_msg)): ?>
                <div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i> <?php echo $error_msg; ?></div>
            <?php endif; ?>
            
            <?php if(!empty($success_msg)): ?>
                <div class="alert alert-success"><i class="fa-solid fa-check-circle"></i> <?php echo $success_msg; ?></div>
            <?php endif; ?>

            <form action="" method="POST">
                
                <div class="name-row">
                    <div class="input-group col-grow">
                        <label>First Name</label>
                        <div class="input-wrapper">
                            <input type="text" name="first_name" placeholder="Juan" required>
                            <i class="fa-solid fa-user icon"></i>
                        </div>
                    </div>
                    <div class="input-group col-fixed">
                        <label>M.I.</label>
                        <div class="input-wrapper">
                            <input type="text" name="middle_initial" maxlength="2" placeholder="D.">
                            <i class="fa-solid fa-font icon"></i>
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <label>Last Name</label>
                    <div class="input-wrapper">
                        <input type="text" name="last_name" placeholder="Dela Cruz" required>
                        <i class="fa-solid fa-user-tag icon"></i>
                    </div>
                </div>

                <div class="input-group">
                    <label>Username</label>
                    <div class="input-wrapper">
                        <input type="text" name="username" placeholder="Create a username" required>
                        <i class="fa-solid fa-at icon"></i>
                    </div>
                </div>

                <div class="input-group">
                    <label>Password</label>
                    <div class="input-wrapper">
                        <input type="password" id="reg_password" name="password" placeholder="Min. 8 characters" required onkeyup="checkMatch()">
                        <i class="fa-solid fa-lock icon"></i>
                    </div>
                </div>

                <div class="input-group">
                    <label>Confirm Password</label>
                    <div class="input-wrapper">
                        <input type="password" id="reg_confirm" name="confirm_password" placeholder="Repeat password" required onkeyup="checkMatch()">
                        <i class="fa-solid fa-lock icon"></i>
                    </div>
                </div>

                <div class="input-group">
                    <label>Security PIN</label>
                    <div class="input-wrapper">
                        <input type="password" name="pin" placeholder="4-6 digit PIN" maxlength="6" required>
                        <i class="fa-solid fa-key icon"></i>
                    </div>
                </div>

                <button type="submit" class="btn">Create Account</button>
            </form>

            <form action="teacherLogin.php" method="GET">
                <button type="submit" class="btn btn-secondary">
                    <i class="fa-solid fa-arrow-left"></i> Back to Login
                </button>
            </form>

            <p class="footer">© 2025 Zamboanga Peninsula Polytechnic State University</p>
        </div>
    </div>

<script>
    function checkMatch() {
        const pass = document.getElementById('reg_password');
        const conf = document.getElementById('reg_confirm');
        
        if (conf.value === "") {
            conf.classList.remove('match', 'mismatch');
            return;
        }

        if (pass.value === conf.value) {
            conf.classList.add('match');
            conf.classList.remove('mismatch');
        } else {
            conf.classList.add('mismatch');
            conf.classList.remove('match');
        }
    }
</script>

</body>
</html>