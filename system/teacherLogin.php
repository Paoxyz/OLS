<?php
session_start();
include 'db_connect.php';

// Prevent unwanted output
ob_start();

$error_msg = ""; // Initialize error variable

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim(mysqli_real_escape_string($conn, $_POST['username']));
    $password = trim($_POST['password']); 
    $pin = trim(mysqli_real_escape_string($conn, $_POST['pin']));

    // Check if username exists
    $query = "SELECT * FROM teachers WHERE username = '$username'";
    $result = mysqli_query($conn, $query);

    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);

        // Logic to handle both Plaintext (Legacy) and Hashed passwords
        $isPasswordMatch = ($password === $row['password']);
        $isPinMatch = ($pin === $row['pin']);

        if (password_get_info($row['password'])['algo'] !== 0) {
            $isPasswordMatch = password_verify($password, $row['password']);
        }

        if ($isPasswordMatch && $isPinMatch) {
            $_SESSION['teacher_username'] = $row['username'];
            $_SESSION['teacher_name'] = $row['full_name'];
            header("Location: teacherDashboard.php");
            exit();
        } else {
            $error_msg = "Invalid Password or PIN.";
        }
    } else {
        $error_msg = "Username not found.";
    }
}
ob_end_flush();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ZPPSU | Teacher Login</title>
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
        height: 100vh;
        width: 100%;
        background: #1a1a1a;
        display: flex;
        justify-content: center;
        align-items: center;
        overflow: hidden;
        position: relative;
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
        animation: scaleBg 20s infinite alternate;
    }

    @keyframes scaleBg {
        0% { transform: scale(1); }
        100% { transform: scale(1.1); }
    }

    .wrapper {
        position: relative;
        z-index: 2;
        width: 100%;
        padding: 20px;
        display: flex;
        justify-content: center;
    }

    .login-container {
        width: 100%;
        max-width: 400px;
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

    .logo {
        width: 100px;
        height: 100px;
        border-radius: 50%;
        object-fit: cover;
        margin-bottom: 15px;
        border: 3px solid rgba(255,255,255,0.8);
        background-color: #fff;
        box-shadow: 0 5px 15px rgba(0,0,0,0.3);
    }

    h2 {
        color: #fff;
        font-size: 1.6em;
        font-weight: 600;
        margin-bottom: 5px;
        letter-spacing: 1px;
    }

    .subtitle {
        color: #e0e0e0;
        font-size: 0.9em;
        margin-bottom: 30px;
        font-weight: 300;
        text-transform: uppercase;
        letter-spacing: 2px;
    }

    /* Error Message */
    .error-msg {
        background: rgba(220, 53, 69, 0.8);
        color: #fff;
        font-size: 0.85em;
        padding: 10px;
        border-radius: 8px;
        margin-bottom: 20px;
        border: 1px solid #f5c6cb;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }

    .input-group {
        margin-bottom: 20px;
        text-align: left;
    }

    .input-group label {
        display: block;
        margin-bottom: 5px;
        font-size: 0.85em;
        color: #ddd;
        font-weight: 500;
        margin-left: 5px;
    }

    .input-wrapper {
        position: relative;
    }

    .input-wrapper i {
        position: absolute;
        left: 15px;
        top: 50%;
        transform: translateY(-50%);
        color: #ddd;
        transition: 0.3s;
    }

    .toggle-password {
        position: absolute;
        right: 15px;
        left: auto !important; /* Override left positioning */
        cursor: pointer;
    }

    .input-group input {
        width: 100%;
        padding: 12px 45px 12px 40px;
        background: rgba(255, 255, 255, 0.1);
        border: 1px solid rgba(255, 255, 255, 0.2);
        border-radius: 30px;
        color: #fff;
        outline: none;
        transition: 0.3s;
        font-size: 0.95em;
    }

    .input-group input:focus {
        background: rgba(255, 255, 255, 0.2);
        border-color: #fff;
        box-shadow: 0 0 10px rgba(255, 255, 255, 0.2);
    }

    .input-group input:focus + i {
        color: #fff;
    }

    .btn {
        width: 100%;
        background: #fff;
        color: var(--primary);
        font-weight: 600;
        border: none;
        padding: 14px;
        border-radius: 30px;
        cursor: pointer;
        transition: all 0.3s ease;
        margin-bottom: 15px;
        text-transform: uppercase;
        letter-spacing: 1px;
        font-size: 0.9em;
        box-shadow: 0 4px 15px rgba(0,0,0,0.2);
    }

    .btn:hover {
        background: #f0f0f0;
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(0,0,0,0.3);
    }

    .btn-secondary {
        background: transparent;
        border: 2px solid rgba(255,255,255,0.5);
        color: #fff;
    }

    .btn-secondary:hover {
        background: rgba(255,255,255,0.1);
        border-color: #fff;
        color: #fff;
        transform: translateY(-2px);
    }

    .links-area {
        margin-top: 20px;
        display: flex;
        flex-direction: column;
        gap: 15px;
    }

    .link {
        color: #fff;
        text-decoration: none;
        font-size: 0.9em;
        opacity: 0.8;
        transition: 0.3s;
    }

    .link:hover {
        opacity: 1;
        text-decoration: underline;
    }

    .footer {
        margin-top: 25px;
        font-size: 0.75em;
        color: rgba(255,255,255,0.6);
        border-top: 1px solid rgba(255,255,255,0.1);
        padding-top: 15px;
    }
</style>
</head>
<body>

    <div class="wrapper">
        <div class="login-container">
            <img src="logo.jpg" alt="ZPPSU Logo" class="logo">
            <h2>Faculty Portal</h2>
            

            <p class="subtitle">Teacher Access</p>

            <?php if(!empty($error_msg)): ?>
                <div class="error-msg">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <?php echo $error_msg; ?>
                </div>
            <?php endif; ?>

            <form action="teacherLogin.php" method="POST">
                <div class="input-group">
                    <label for="username">Username</label>
                    <div class="input-wrapper">
                        <input type="text" id="username" name="username" placeholder="Enter username" required>
                        <i class="fa-solid fa-user-tie"></i>
                    </div>
                </div>

                <div class="input-group">
                    <label for="password">Password</label>
                    <div class="input-wrapper">
                        <input type="password" id="password" name="password" placeholder="Enter password" required>
                        <i class="fa-solid fa-lock"></i>
                        <i class="fa-solid fa-eye toggle-password" onclick="togglePassword('password', this)"></i>
                    </div>
                </div>

                <div class="input-group">
                    <label for="pin">Security PIN</label>
                    <div class="input-wrapper">
                        <input type="password" id="pin" name="pin" placeholder="Enter PIN" required>
                        <i class="fa-solid fa-key"></i>
                    </div>
                </div>

                <button type="submit" class="btn">Login</button>
            </form>

            <div class="links-area">
                <a href="teacherRegister.php" class="link">Create Faculty Account</a>
                
                <form action="index.php" method="GET">
                    <button type="submit" class="btn btn-secondary">
                        <i class="fa-solid fa-graduation-cap"></i> Back to Student Login
                    </button>
                </form>
            </div>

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