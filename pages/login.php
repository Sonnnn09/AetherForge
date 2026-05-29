<?php
include '../includes/koneksi.php';
include '../functions/log_activity.php';
session_start();

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    $query = "SELECT * FROM users WHERE username = '$username'";
    $result = mysqli_query($conn, $query);
    $user = mysqli_fetch_assoc($result);

    if ($user) {
        // Cek password 
        if (password_verify($password, $user['password']) || $password === $user['password']) {
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama']     = $user['nama'];
            $_SESSION['role']     = $user['role'];

            // Catat aktivitas login
            logActivity($user['id'], 'login', 'User berhasil login');

            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Username atau password salah!";
        }
    } else {
        $error = "Username atau password salah!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AetherForge - Login</title>
    
    <style>
        /* --- design system variables --- */
        :root {
            --bg-main: #0B0F17;
            --bg-panel: #161B22;
            --text-main: #F0F6FC;
            --text-muted: #8B949E;
            --border-clean: #30363D;
            --accent-green: #10B981;
            --accent-red: #EF4444;
        }

        /* --- global reset --- */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background-color: var(--bg-main);
            color: var(--text-main);
            font-family: Consolas, 'Courier New', Courier, monospace;
            line-height: 1.6;
            
            /* Flexbox untuk meletakkan kotak persis di tengah layar */
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        a {
            text-decoration: none;
            transition: color 0.2s ease;
        }

        /* --- login container panel--- */
        .login-container {
            background-color: var(--bg-panel);
            border: 1px solid var(--border-clean);
            border-radius: 0px; /* Sudut kaku */
            width: 100%;
            max-width: 420px;
            padding: 48px 40px; /* Negative space yang luas di dalam kotak */
        }

        .login-header {
            text-align: center;
            margin-bottom: 32px;
        }

        .login-header h2 {
            font-size: 2rem;
            font-weight: 700;
            letter-spacing: 3px;
            margin-bottom: 8px;
        }

        .login-header h3 {
            font-size: 0.9rem;
            color: var(--text-muted);
            letter-spacing: 1px;
            font-weight: normal;
        }

        /* --- error message --- */
        .error-msg {
            background-color: rgba(239, 68, 68, 0.1);
            border: 1px solid var(--accent-red);
            color: var(--accent-red);
            padding: 12px;
            text-align: center;
            font-size: 0.85rem;
            margin-bottom: 24px;
        }

        /* --- dari element --- */
        .form-group {
            margin-bottom: 20px;
        }

        .input-flat {
            width: 100%;
            background-color: var(--bg-main);
            border: 1px solid var(--border-clean);
            border-radius: 0px;
            padding: 14px 16px;
            color: var(--text-main);
            font-family: inherit;
            font-size: 0.95rem;
            transition: border-color 0.2s ease;
        }

        .input-flat:focus {
            outline: none;
            border-color: var(--accent-green);
        }

        /* styling outline */
        input:-webkit-autofill {
            -webkit-box-shadow: 0 0 0 30px var(--bg-main) inset !important;
            -webkit-text-fill-color: var(--text-main) !important;
        }

        /* --- button --- */
        .btn-flat {
            width: 100%;
            background-color: var(--accent-green);
            color: #000000;
            border: none;
            border-radius: 0px;
            padding: 14px;
            font-family: inherit;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            letter-spacing: 1px;
            margin-top: 10px;
            transition: background-color 0.2s ease;
        }

        .btn-flat:hover {
            background-color: #0dd694;
        }

        /* --- login footer--- */
        .login-footer {
            text-align: center;
            margin-top: 32px;
            font-size: 0.85rem;
            color: var(--text-muted);
        }

        .login-footer a {
            color: var(--accent-green);
            font-weight: bold;
        }

        .login-footer a:hover {
            color: #F0F6FC;
        }
    </style>
</head>
<body>

<div class="login-container">
    <div class="login-header">
        <h2>AETHERFORGE</h2>
        <h3>TERMINAL LOGIN</h3>
    </div>

    <?php if (isset($error)): ?>
        <div class="error-msg"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <input type="text" name="username" class="input-flat" placeholder="Username" required autocomplete="off">
        </div>
        
        <div class="form-group">
            <input type="password" name="password" class="input-flat" placeholder="Password" required>
        </div>
        
        <button type="submit" name="login" class="btn-flat">LOGIN</button>
    </form>

    <div class="login-footer">
        Belum punya akun? <br><br>
        <a href="register.php">[ REGISTER DI SINI ]</a>
    </div>
</div>

</body>
</html>