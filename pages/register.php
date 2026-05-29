<?php
include '../includes/koneksi.php';

if (isset($_POST['register'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $nama     = mysqli_real_escape_string($conn, $_POST['nama']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role     = 'user'; // default user

    $cek = mysqli_query($conn, "SELECT * FROM users WHERE username = '$username'");
    
    if (mysqli_num_rows($cek) > 0) {
        $error = "Username sudah digunakan!";
    } else {
        $sql = "INSERT INTO users (username, nama, password, role) VALUES ('$username', '$nama', '$password', '$role')";
        if (mysqli_query($conn, $sql)) {
            echo "<script>alert('Registrasi berhasil! Silakan login.'); window.location='login.php';</script>";
        } else {
            $error = "Gagal registrasi!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AetherForge - Register</title>
    
    <style>
        /* --- DESIGN SYSTEM VARIABLES --- */
        :root {
            --bg-main: #0B0F17;
            --bg-panel: #161B22;
            --text-main: #F0F6FC;
            --text-muted: #8B949E;
            --border-clean: #30363D;
            --accent-green: #10B981;
            --accent-red: #EF4444;
        }

        /* --- GLOBAL RESET & OFFLINE FONT --- */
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
            
            /* Flexbox untuk kotak di tengah */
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

        /* --- REGISTER PANEL (Flat & Sharp) --- */
        .register-container {
            background-color: var(--bg-panel);
            border: 1px solid var(--border-clean);
            border-radius: 0px; /* Sudut kaku */
            width: 100%;
            max-width: 420px;
            padding: 48px 40px; /* Negative space */
        }

        .register-header {
            text-align: center;
            margin-bottom: 32px;
        }

        .register-header h2 {
            font-size: 2rem;
            font-weight: 700;
            letter-spacing: 3px;
            margin-bottom: 8px;
        }

        .register-header h3 {
            font-size: 0.9rem;
            color: var(--text-muted);
            letter-spacing: 1px;
            font-weight: normal;
        }

        /* --- ERROR MESSAGE --- */
        .error-msg {
            background-color: rgba(239, 68, 68, 0.1);
            border: 1px solid var(--accent-red);
            color: var(--accent-red);
            padding: 12px;
            text-align: center;
            font-size: 0.85rem;
            margin-bottom: 24px;
        }

        /* --- FORM ELEMENTS --- */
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

        /* Fix Autofill Chrome agar tidak putih */
        input:-webkit-autofill {
            -webkit-box-shadow: 0 0 0 30px var(--bg-main) inset !important;
            -webkit-text-fill-color: var(--text-main) !important;
        }

        /* --- BUTTON --- */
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

        /* --- FOOTER LINK --- */
        .register-footer {
            text-align: center;
            margin-top: 32px;
            font-size: 0.85rem;
            color: var(--text-muted);
        }

        .register-footer a {
            color: var(--accent-green);
            font-weight: bold;
        }

        .register-footer a:hover {
            color: #F0F6FC;
        }
    </style>
</head>
<body>

<div class="register-container">
    <div class="register-header">
        <h2>AETHERFORGE</h2>
        <h3>SYSTEM REGISTRATION</h3>
    </div>

    <?php if (isset($error)): ?>
        <div class="error-msg"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <input type="text" name="nama" class="input-flat" placeholder="ENTER FULL NAME" required autocomplete="off">
        </div>

        <div class="form-group">
            <input type="text" name="username" class="input-flat" placeholder="ENTER USERNAME" required autocomplete="off">
        </div>
        
        <div class="form-group">
            <input type="password" name="password" class="input-flat" placeholder="ENTER PASSWORD" required>
        </div>
        
        <button type="submit" name="register" class="btn-flat">REGISTER ACCOUNT</button>
    </form>

    <div class="register-footer">
        Sudah punya akun? <br><br>
        <a href="login.php">[ LOGIN DI SINI ]</a>
    </div>
</div>

</body>
</html>