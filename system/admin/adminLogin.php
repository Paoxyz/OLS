<?php
session_start();
// Adjust path if necessary (e.g., 'db_connect.php' if in root)
include '../db_connect.php'; 

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = md5($_POST['password']); // Note: Consider switching to password_hash() for better security

    $query = mysqli_query($conn, "SELECT * FROM admins WHERE username='$username' AND password='$password'");

    if (mysqli_num_rows($query) === 1) {
        $admin = mysqli_fetch_assoc($query);
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_name'] = $admin['full_name'];

        header("Location: adminDashboard.php");
        exit();
    } else {
        $error = "Invalid username or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login | ZPPSU OLS</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    :root {
        --primary: #800000;
        --glass-bg: rgba(255, 255, 255, 0.1);
        --glass-border: rgba(255, 255, 255, 0.2);
    }

    * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }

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
            url('../trade.jpg'); /* Adjusted path based on include */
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

    h2 {
        color: #fff;
        font-size: 1.8em;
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

    .admin-badge {
        display: inline-block;
        background: rgba(255, 215, 0, 0.2);
        color: #FFD700;
        border: 1px solid rgba(255, 215, 0, 0.4);
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 0.75em;
        font-weight: 700;
        margin-bottom: 15px;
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

    .input-wrapper {
        position: relative;
    }

    .input-wrapper i.icon {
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
        top: 50%;
        transform: translateY(-50%);
        cursor: pointer;
        color: #ddd;
    }

    .input-wrapper input {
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

    .input-wrapper input::placeholder { color: rgba(255,255,255,0.6); }

    .input-wrapper input:focus {
        background: rgba(255, 255, 255, 0.2);
        border-color: #fff;
        box-shadow: 0 0 10px rgba(255, 255, 255, 0.2);
    }

    .input-wrapper input:focus + i.icon { color: #fff; }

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
        margin-top: 10px;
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

    .footer {
        margin-top: 25px;
        font-size: 0.75em;
        color: rgba(255,255,255,0.5);
    }
</style>
</head>
<body>

    <div class="wrapper">
        <div class="login-container">
            <span class="admin-badge"><i class="fa-solid fa-shield-halved"></i> SECURE AREA</span>
            <h2>Administrator</h2>
            <p class="subtitle">System Access</p>

            <?php if(!empty($error)): ?>
                <div class="error-msg">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="input-group">
                    <div class="input-wrapper">
                        <input type="text" name="username" placeholder="Username" required autocomplete="off">
                        <i class="fa-solid fa-user-shield icon"></i>
                    </div>
                </div>

                <div class="input-group">
                    <div class="input-wrapper">
                        <input type="password" id="password" name="password" placeholder="Password" required>
                        <i class="fa-solid fa-lock icon"></i>
                        <i class="fa-solid fa-eye toggle-password" onclick="togglePassword()"></i>
                    </div>
                </div>

                <button type="submit" class="btn">Login</button>
            </form>

            <p class="footer">ZPPSU Online Learning System © 2025</p>
        </div>
    </div>

<script>
    function togglePassword() {
        const input = document.getElementById('password');
        const icon = document.querySelector('.toggle-password');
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